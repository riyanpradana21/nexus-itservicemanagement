<?php

namespace App\Services;

use App\Models\SlaCalendar;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketSlaRecord;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class SlaService
{
    public function resolvePolicy(Ticket $ticket): ?SlaPolicy
    {
        return SlaPolicy::query()
            ->where('is_active', true)
            ->where('priority', $ticket->priority)
            ->where(function ($q) use ($ticket) {
                $q->where('organization_id', $ticket->organization_id)
                    ->orWhereNull('organization_id');
            })
            ->where(function ($q) use ($ticket) {
                $q->where('ticket_category_id', $ticket->ticket_category_id)
                    ->orWhereNull('ticket_category_id');
            })
            ->where(function ($q) use ($ticket) {
                $q->where('ticket_type', $ticket->type)
                    ->orWhereNull('ticket_type');
            })
            ->orderByRaw('CASE WHEN organization_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByRaw('CASE WHEN ticket_category_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByRaw('CASE WHEN ticket_type IS NOT NULL THEN 0 ELSE 1 END')
            ->first();
    }

    public function initializeForTicket(Ticket $ticket): TicketSlaRecord
    {
        $policy = $this->resolvePolicy($ticket);
        $calendar = $policy?->calendar
            ?? SlaCalendar::where('organization_id', $ticket->organization_id)->first()
            ?? SlaCalendar::where('is_default', true)->first();

        $defaults = match ($ticket->priority) {
            'CRITICAL' => ['response' => 15, 'resolution' => 120],
            'HIGH' => ['response' => 30, 'resolution' => 240],
            'MEDIUM' => ['response' => 60, 'resolution' => 480],
            'LOW' => ['response' => 120, 'resolution' => 1440],
            default => ['response' => 60, 'resolution' => 480],
        };

        $responseMinutes = $policy?->response_target_minutes ?? $defaults['response'];
        $resolutionMinutes = $policy?->resolution_target_minutes ?? $defaults['resolution'];
        $useBusiness = $policy?->use_business_hours ?? false;
        $start = $ticket->created_at ?? now();

        $responseDueAt = $useBusiness && $calendar
            ? $this->addBusinessMinutes($start, $responseMinutes, $calendar)
            : $start->copy()->addMinutes($responseMinutes);

        $resolutionDueAt = $useBusiness && $calendar
            ? $this->addBusinessMinutes($start, $resolutionMinutes, $calendar)
            : $start->copy()->addMinutes($resolutionMinutes);

        $ticket->updateQuietly(['due_at' => $resolutionDueAt]);

        return TicketSlaRecord::updateOrCreate(
            ['ticket_id' => $ticket->id],
            [
                'sla_policy_id' => $policy?->id,
                'sla_calendar_id' => $calendar?->id,
                'response_target_minutes' => $responseMinutes,
                'resolution_target_minutes' => $resolutionMinutes,
                'response_due_at' => $responseDueAt,
                'resolution_due_at' => $resolutionDueAt,
                'sla_status' => 'ON_TRACK',
                'evaluated_at' => now(),
            ]
        );
    }

    public function evaluate(Ticket $ticket): TicketSlaRecord
    {
        $record = $ticket->slaRecord ?: $this->initializeForTicket($ticket);
        $calendar = $record->calendar;
        $start = $ticket->created_at ?? now();

        $firstResponseElapsed = $ticket->first_response_at
            ? max(0, (int) $start->diffInMinutes($ticket->first_response_at))
            : null;
        $firstResponseBusiness = ($ticket->first_response_at && $calendar)
            ? $this->calculateBusinessMinutes($start, $ticket->first_response_at, $calendar)
            : $firstResponseElapsed;

        $resolutionElapsed = $ticket->completed_at
            ? max(0, (int) $start->diffInMinutes($ticket->completed_at))
            : null;
        $resolutionBusiness = ($ticket->completed_at && $calendar)
            ? $this->calculateBusinessMinutes($start, $ticket->completed_at, $calendar)
            : $resolutionElapsed;

        $responseMet = null;
        if ($ticket->first_response_at && $record->response_due_at) {
            $responseMet = $ticket->first_response_at->lte($record->response_due_at);
        } elseif ($record->response_due_at && $record->response_due_at->isPast()) {
            $responseMet = false;
        }

        $resolutionMet = null;
        $slaStatus = 'ON_TRACK';

        if ($ticket->status === Ticket::STATUS_DONE && $ticket->completed_at) {
            $resolutionMet = $record->resolution_due_at
                ? $ticket->completed_at->lte($record->resolution_due_at)
                : true;
            $slaStatus = $resolutionMet ? 'MET' : 'BREACHED';
        } elseif ($record->resolution_due_at && $record->resolution_due_at->isPast()) {
            $resolutionMet = false;
            $slaStatus = 'BREACHED';
        } elseif ($record->resolution_due_at) {
            $remaining = max(0, (int) now()->diffInMinutes($record->resolution_due_at, false));
            $threshold = max(30, (int) ($record->resolution_target_minutes * 0.25));
            $slaStatus = $remaining <= $threshold ? 'AT_RISK' : 'ON_TRACK';
        }

        $record->update([
            'first_response_elapsed_minutes' => $firstResponseElapsed,
            'resolution_elapsed_minutes' => $resolutionElapsed,
            'first_response_business_minutes' => $firstResponseBusiness,
            'resolution_business_minutes' => $resolutionBusiness,
            'response_met' => $responseMet,
            'resolution_met' => $resolutionMet,
            'sla_status' => $slaStatus,
            'evaluated_at' => now(),
        ]);

        return $record->fresh();
    }

    public function addBusinessMinutes(CarbonInterface $start, int $minutes, SlaCalendar $calendar): Carbon
    {
        $tz = $calendar->timezone ?: 'Asia/Makassar';
        $current = Carbon::instance($start)->copy()->setTimezone($tz);
        $workDays = $calendar->work_days ?: [1, 2, 3, 4, 5];
        $holidays = $calendar->holidays ?: [];
        [$startH, $startM] = array_map('intval', explode(':', $calendar->work_start_time ?: '08:00'));
        [$endH, $endM] = array_map('intval', explode(':', $calendar->work_end_time ?: '17:00'));

        $remaining = max(0, $minutes);
        $safety = 0;

        while ($remaining > 0 && $safety < 3650) {
            $safety++;
            $dateStr = $current->toDateString();

            if (! in_array($current->dayOfWeekIso, $workDays, true) || in_array($dateStr, $holidays, true)) {
                $current->addDay()->setTime($startH, $startM, 0);
                continue;
            }

            $dayStart = $current->copy()->setTime($startH, $startM, 0);
            $dayEnd = $current->copy()->setTime($endH, $endM, 0);

            if ($current->lt($dayStart)) {
                $current = $dayStart;
            }
            if ($current->gte($dayEnd)) {
                $current->addDay()->setTime($startH, $startM, 0);
                continue;
            }

            $available = (int) $current->diffInMinutes($dayEnd);
            if ($remaining <= $available) {
                $current->addMinutes($remaining);
                $remaining = 0;
            } else {
                $remaining -= $available;
                $current->addDay()->setTime($startH, $startM, 0);
            }
        }

        return $current->setTimezone(config('app.timezone', 'UTC'));
    }

    public function calculateBusinessMinutes(CarbonInterface $start, CarbonInterface $end, SlaCalendar $calendar): int
    {
        if ($end->lte($start)) {
            return 0;
        }

        $tz = $calendar->timezone ?: 'Asia/Makassar';
        $cursor = Carbon::instance($start)->copy()->setTimezone($tz);
        $finish = Carbon::instance($end)->copy()->setTimezone($tz);
        $workDays = $calendar->work_days ?: [1, 2, 3, 4, 5];
        $holidays = $calendar->holidays ?: [];
        [$startH, $startM] = array_map('intval', explode(':', $calendar->work_start_time ?: '08:00'));
        [$endH, $endM] = array_map('intval', explode(':', $calendar->work_end_time ?: '17:00'));

        $total = 0;
        $safety = 0;

        while ($cursor->lt($finish) && $safety < 3650) {
            $safety++;
            $dateStr = $cursor->toDateString();

            if (! in_array($cursor->dayOfWeekIso, $workDays, true) || in_array($dateStr, $holidays, true)) {
                $cursor->addDay()->setTime($startH, $startM, 0);
                continue;
            }

            $dayStart = $cursor->copy()->setTime($startH, $startM, 0);
            $dayEnd = $cursor->copy()->setTime($endH, $endM, 0);

            $windowStart = $cursor->gt($dayStart) ? $cursor : $dayStart;
            $windowEnd = $finish->lt($dayEnd) ? $finish : $dayEnd;

            if ($windowEnd->gt($windowStart)) {
                $total += (int) $windowStart->diffInMinutes($windowEnd);
            }

            $cursor->addDay()->setTime($startH, $startM, 0);
        }

        return $total;
    }
}
