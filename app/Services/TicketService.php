<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\TicketReview;
use App\Models\TicketServiceType;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Notifications\NexusNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TicketService
{
    public function __construct(
        private readonly SlaService $slaService,
        private readonly AuditService $auditService,
    ) {}

    public function generateTicketNumber(Organization $organization, string $type): string
    {
        $prefix = $type === 'INCIDENT' ? 'INC' : 'SRV';
        $orgCode = Str::upper(substr(preg_replace('/[^A-Za-z0-9]/', '', $organization->code), 0, 5));
        $date = now('Asia/Makassar')->format('ymd');

        do {
            $suffix = Str::upper(Str::random(4));
            $number = "{$prefix}-{$orgCode}-{$date}-{$suffix}";
        } while (Ticket::withTrashed()->where('ticket_number', $number)->exists());

        return $number;
    }

    public function generateTrackingToken(): string
    {
        // 48 cryptographically random characters (~285 bits of entropy)
        return rtrim(strtr(base64_encode(random_bytes(36)), '+/', '-_'), '=');
    }

    /**
     * @return array{ticket: Ticket, tracking_token: string}
     */
    public function submitPublicTicket(array $data, ?UploadedFile $attachment = null): array
    {
        return DB::transaction(function () use ($data, $attachment) {
            $organization = Organization::findOrFail($data['organization_id']);
            $serviceType = TicketServiceType::where('code', $data['type'])->firstOrFail();
            $plainToken = $this->generateTrackingToken();

            $ticket = Ticket::create([
                'ticket_number' => $this->generateTicketNumber($organization, $data['type']),
                'tracking_token_hash' => Ticket::hashToken($plainToken),
                'organization_id' => $organization->id,
                'organization_unit_id' => $data['organization_unit_id'] ?? null,
                'ticket_service_type_id' => $serviceType->id,
                'ticket_category_id' => $data['ticket_category_id'] ?? null,
                'type' => $data['type'],
                'priority' => $data['priority'] ?? 'MEDIUM',
                'status' => Ticket::STATUS_OPEN,
                'reporter_name' => $data['reporter_name'],
                'reporter_phone' => $data['reporter_phone'],
                'reporter_email' => $data['reporter_email'] ?? null,
                'reporter_user_id' => auth()->id(),
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ]);

            $this->recordHistory($ticket, null, Ticket::STATUS_OPEN, 'REPORTER', $data['reporter_name'], null, 'SUBMISSION', 'Tiket berhasil dikirim oleh pelapor.');

            if ($attachment) {
                $this->storeAttachment($ticket, $attachment, 'INITIAL', 'PUBLIC', null, $data['reporter_name']);
            }

            $this->slaService->initializeForTicket($ticket);
            $this->auditService->log('TICKET_CREATED', $ticket, null, ['ticket_number' => $ticket->ticket_number, 'status' => 'OPEN'], null, 'REPORTER', $organization->id);

            $this->notifyOrgOperators($organization, 'NEW_TICKET', "Tiket Baru: {$ticket->ticket_number}", "{$ticket->title} dari {$ticket->reporter_name}.", route('admin.tickets.show', $ticket));

            return ['ticket' => $ticket->fresh(), 'tracking_token' => $plainToken];
        });
    }

    public function verify(Ticket $ticket, User $actor, ?string $priority = null, ?int $categoryId = null, ?string $notes = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $priority, $categoryId, $notes) {
            $old = $ticket->only(['priority', 'ticket_category_id', 'verified_at']);
            $ticket->update([
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'rejected_at' => null,
                'rejection_reason' => null,
                'priority' => $priority ?: $ticket->priority,
                'ticket_category_id' => $categoryId ?: $ticket->ticket_category_id,
                'first_response_at' => $ticket->first_response_at ?? now(),
            ]);

            if ($priority && $priority !== $old['priority']) {
                $this->slaService->initializeForTicket($ticket);
            }
            $this->slaService->evaluate($ticket);

            $this->recordHistory($ticket, $ticket->status, $ticket->status, 'USER', $actor->name, $actor->id, 'VERIFICATION', $notes ?: 'Tiket diverifikasi oleh admin/operator.');
            $this->auditService->log('TICKET_VERIFIED', $ticket, $old, $ticket->only(['priority', 'ticket_category_id', 'verified_at']), $actor);

            return $ticket->fresh();
        });
    }

    public function reject(Ticket $ticket, User $actor, string $reason): Ticket
    {
        if (blank($reason)) {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($ticket, $actor, $reason) {
            $fromStatus = $ticket->status;
            $ticket->update([
                'rejected_at' => now(),
                'rejection_reason' => $reason,
                'first_response_at' => $ticket->first_response_at ?? now(),
                'status' => Ticket::STATUS_DONE,
                'completed_at' => now(),
                'completion_source' => 'MANUAL_ADMIN',
            ]);

            $this->recordHistory($ticket, $fromStatus, Ticket::STATUS_DONE, 'USER', $actor->name, $actor->id, 'REJECTION', "Laporan ditolak: {$reason}");
            $this->auditService->log('TICKET_REJECTED', $ticket, ['status' => $fromStatus], ['status' => 'DONE', 'rejection_reason' => $reason], $actor);

            return $ticket->fresh();
        });
    }

    public function assign(Ticket $ticket, User $actor, array $payload): TicketAssignment
    {
        return DB::transaction(function () use ($ticket, $actor, $payload) {
            $prevPicId = $ticket->current_pic_id;
            $prevTechId = $ticket->current_technician_id;

            TicketAssignment::where('ticket_id', $ticket->id)
                ->where('is_current', true)
                ->update(['is_current' => false, 'unassigned_at' => now()]);

            $assignment = TicketAssignment::create([
                'ticket_id' => $ticket->id,
                'organization_id' => $payload['organization_id'] ?? $ticket->organization_id,
                'organization_unit_id' => $payload['organization_unit_id'] ?? $ticket->organization_unit_id,
                'pic_id' => $payload['pic_id'] ?? null,
                'technician_id' => $payload['technician_id'] ?? null,
                'previous_pic_id' => $prevPicId,
                'previous_technician_id' => $prevTechId,
                'assigned_by' => $actor->id,
                'notes' => $payload['notes'] ?? null,
                'assigned_at' => now(),
                'is_current' => true,
            ]);

            $fromStatus = $ticket->status;
            $newStatus = $fromStatus === Ticket::STATUS_OPEN ? Ticket::STATUS_IN_PROGRESS : $fromStatus;

            $ticket->update([
                'organization_id' => $assignment->organization_id,
                'organization_unit_id' => $assignment->organization_unit_id,
                'current_pic_id' => $assignment->pic_id,
                'current_technician_id' => $assignment->technician_id,
                'status' => $newStatus,
                'first_response_at' => $ticket->first_response_at ?? now(),
                'work_instructions' => $payload['work_instructions'] ?? $ticket->work_instructions,
            ]);

            $this->slaService->evaluate($ticket);

            $isReassign = $prevTechId !== null || $prevPicId !== null;
            $source = $isReassign ? 'REASSIGNMENT' : 'ASSIGNMENT';
            $note = $payload['notes'] ?? ($isReassign ? 'Penugasan tiket diperbarui.' : 'Tiket ditugaskan ke unit/petugas.');
            $this->recordHistory($ticket, $fromStatus, $newStatus, 'USER', $actor->name, $actor->id, $source, $note, [
                'previous_technician_id' => $prevTechId,
                'technician_id' => $assignment->technician_id,
                'pic_id' => $assignment->pic_id,
            ]);

            $this->auditService->log("TICKET_{$source}", $ticket, ['technician_id' => $prevTechId, 'pic_id' => $prevPicId], ['technician_id' => $assignment->technician_id, 'pic_id' => $assignment->pic_id], $actor);

            if ($assignment->technician) {
                $assignment->technician->notify(new NexusNotification(
                    $source,
                    ($isReassign ? 'Penugasan Ulang: ' : 'Tugas Baru: ') . $ticket->ticket_number,
                    $ticket->title,
                    route('technician.tasks.show', $ticket)
                ));
            }
            if ($assignment->pic) {
                $assignment->pic->notify(new NexusNotification(
                    $source,
                    "Monitoring PIC: {$ticket->ticket_number}",
                    $ticket->title,
                    route('admin.tickets.show', $ticket)
                ));
            }

            return $assignment;
        });
    }

    public function startWork(Ticket $ticket, User $actor): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor) {
            $from = $ticket->status;
            $ticket->update([
                'status' => Ticket::STATUS_IN_PROGRESS,
                'started_at' => $ticket->started_at ?? now(),
                'first_response_at' => $ticket->first_response_at ?? now(),
                'progress_percent' => max(10, $ticket->progress_percent),
                'has_active_objection' => false,
            ]);

            $this->slaService->evaluate($ticket);
            $this->recordHistory($ticket, $from, Ticket::STATUS_IN_PROGRESS, 'USER', $actor->name, $actor->id, 'PROGRESS', 'Petugas mulai mengerjakan tiket.');
            $this->auditService->log('TICKET_STARTED', $ticket, ['status' => $from], ['status' => 'IN_PROGRESS'], $actor);

            return $ticket->fresh();
        });
    }

    public function updateProgress(Ticket $ticket, User $actor, int $progressPercent, string $note, string $visibility = 'PUBLIC'): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $progressPercent, $note, $visibility) {
            $clamped = max(0, min(99, $progressPercent));
            $ticket->update([
                'progress_percent' => $clamped,
                'started_at' => $ticket->started_at ?? now(),
                'first_response_at' => $ticket->first_response_at ?? now(),
            ]);

            TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id' => $actor->id,
                'author_name' => $actor->name,
                'author_role' => 'STAFF',
                'visibility' => in_array($visibility, ['PUBLIC', 'INTERNAL'], true) ? $visibility : 'PUBLIC',
                'body' => $note,
            ]);

            $this->recordHistory($ticket, $ticket->status, $ticket->status, 'USER', $actor->name, $actor->id, 'PROGRESS', "Progres {$clamped}%: {$note}");
            $this->auditService->log('TICKET_PROGRESS_UPDATED', $ticket, null, ['progress_percent' => $clamped], $actor);

            return $ticket->fresh();
        });
    }

    public function submitForReview(Ticket $ticket, User $actor, string $completionNotes): Ticket
    {
        return DB::transaction(function () use ($ticket, $actor, $completionNotes) {
            $from = $ticket->status;
            $now = now();
            $ticket->update([
                'status' => Ticket::STATUS_IN_REVIEW,
                'progress_percent' => 100,
                'completion_notes' => $completionNotes,
                'submitted_for_review_at' => $now,
                'review_deadline_at' => $now->copy()->addHours(24),
                'has_active_objection' => false,
            ]);

            TicketReview::create([
                'ticket_id' => $ticket->id,
                'actor_type' => 'TECHNICIAN',
                'actor_id' => $actor->id,
                'action' => 'SUBMIT_REVIEW',
                'notes' => $completionNotes,
                'reviewed_at' => $now,
            ]);

            $this->recordHistory($ticket, $from, Ticket::STATUS_IN_REVIEW, 'USER', $actor->name, $actor->id, 'REVIEW', "Penyelesaian diajukan. Batas konfirmasi pelapor: 24 jam. Catatan: {$completionNotes}");
            $this->auditService->log('TICKET_SUBMITTED_FOR_REVIEW', $ticket, ['status' => $from], ['status' => 'IN_REVIEW', 'review_deadline_at' => $ticket->review_deadline_at?->toIso8601String()], $actor);
            $this->syncActiveProjectColumn($ticket, 'IN_REVIEW');

            $this->notifyOrgOperators($ticket->organization, 'REVIEW_SUBMISSION', "Menunggu Review: {$ticket->ticket_number}", "{$actor->name} mengajukan penyelesaian.", route('admin.tickets.show', $ticket));

            return $ticket->fresh();
        });
    }

    public function approveCompletion(Ticket $ticket, string $actorType, ?User $actor = null, ?string $notes = null): Ticket
    {
        return DB::transaction(function () use ($ticket, $actorType, $actor, $notes) {
            if ($ticket->status !== Ticket::STATUS_IN_REVIEW) {
                throw new InvalidArgumentException('Hanya tiket berstatus IN_REVIEW yang dapat disetujui.');
            }

            $source = $actorType === 'REPORTER' ? 'MANUAL_REPORTER' : 'MANUAL_ADMIN';
            $actorName = $actor?->name ?? $ticket->reporter_name;

            $ticket->update([
                'status' => Ticket::STATUS_DONE,
                'completed_at' => now(),
                'completion_source' => $source,
                'review_deadline_at' => null,
                'has_active_objection' => false,
                'progress_percent' => 100,
            ]);

            TicketReview::create([
                'ticket_id' => $ticket->id,
                'actor_type' => $actorType,
                'actor_id' => $actor?->id,
                'action' => 'APPROVE',
                'notes' => $notes ?: 'Penyelesaian disetujui.',
                'reviewed_at' => now(),
            ]);

            $this->slaService->evaluate($ticket);
            $this->recordHistory($ticket, Ticket::STATUS_IN_REVIEW, Ticket::STATUS_DONE, $actorType, $actorName, $actor?->id, 'APPROVAL', $notes ?: 'Penyelesaian tiket disetujui.');
            $this->auditService->log('TICKET_COMPLETED', $ticket, ['status' => 'IN_REVIEW'], ['status' => 'DONE', 'completion_source' => $source], $actor, $actorType);
            $this->syncActiveProjectColumn($ticket, 'DONE');

            return $ticket->fresh();
        });
    }

    public function objectCompletion(Ticket $ticket, string $reason, string $actorType = 'REPORTER', ?User $actor = null): Ticket
    {
        if (blank($reason)) {
            throw new InvalidArgumentException('Alasan keberatan wajib diisi.');
        }

        return DB::transaction(function () use ($ticket, $reason, $actorType, $actor) {
            if ($ticket->status !== Ticket::STATUS_IN_REVIEW) {
                throw new InvalidArgumentException('Keberatan hanya dapat diajukan saat tiket berstatus IN_REVIEW.');
            }

            $actorName = $actor?->name ?? $ticket->reporter_name;

            $ticket->update([
                'status' => Ticket::STATUS_IN_PROGRESS,
                'review_deadline_at' => null,
                'has_active_objection' => true,
                'objection_count' => $ticket->objection_count + 1,
                'reopen_count' => $ticket->reopen_count + 1,
                'last_reopened_at' => now(),
                'progress_percent' => 75,
            ]);

            TicketReview::create([
                'ticket_id' => $ticket->id,
                'actor_type' => $actorType,
                'actor_id' => $actor?->id,
                'action' => 'OBJECT',
                'notes' => $reason,
                'reviewed_at' => now(),
            ]);

            $this->slaService->evaluate($ticket);
            $this->recordHistory($ticket, Ticket::STATUS_IN_REVIEW, Ticket::STATUS_IN_PROGRESS, $actorType, $actorName, $actor?->id, 'OBJECTION', "Keberatan pelapor: {$reason}");
            $this->auditService->log('TICKET_OBJECTION', $ticket, ['status' => 'IN_REVIEW'], ['status' => 'IN_PROGRESS', 'reason' => $reason], $actor, $actorType);
            $this->syncActiveProjectColumn($ticket, 'IN_PROGRESS');

            if ($ticket->technician) {
                $ticket->technician->notify(new NexusNotification(
                    'REPORTER_OBJECTION',
                    "Keberatan Pelapor: {$ticket->ticket_number}",
                    $reason,
                    route('technician.tasks.show', $ticket)
                ));
            }

            return $ticket->fresh();
        });
    }

    /**
     * Idempotent auto-completion for IN_REVIEW tickets past their 24h review_deadline_at without active objection.
     */
    public function autoCompleteExpiredReviews(): int
    {
        $completedCount = 0;

        $candidateIds = Ticket::query()
            ->where('status', Ticket::STATUS_IN_REVIEW)
            ->where('has_active_objection', false)
            ->whereNotNull('review_deadline_at')
            ->where('review_deadline_at', '<=', now())
            ->pluck('id');

        foreach ($candidateIds as $ticketId) {
            $processed = DB::transaction(function () use ($ticketId) {
                $ticket = Ticket::whereKey($ticketId)->lockForUpdate()->first();
                if (! $ticket
                    || $ticket->status !== Ticket::STATUS_IN_REVIEW
                    || $ticket->has_active_objection
                    || $ticket->review_deadline_at === null
                    || $ticket->review_deadline_at->isFuture()
                ) {
                    return false;
                }

                $ticket->update([
                    'status' => Ticket::STATUS_DONE,
                    'completed_at' => now(),
                    'completion_source' => 'AUTOMATIC_TIMEOUT',
                    'review_deadline_at' => null,
                    'progress_percent' => 100,
                ]);

                TicketReview::create([
                    'ticket_id' => $ticket->id,
                    'actor_type' => 'SYSTEM',
                    'actor_id' => null,
                    'action' => 'AUTO_COMPLETE',
                    'notes' => 'Diselesaikan otomatis oleh sistem setelah 24 jam tanpa respons pelapor.',
                    'reviewed_at' => now(),
                ]);

                $this->slaService->evaluate($ticket);
                $this->recordHistory($ticket, Ticket::STATUS_IN_REVIEW, Ticket::STATUS_DONE, 'SYSTEM', 'SYSTEM', null, 'AUTOMATIC_TIMEOUT', 'Tiket selesai otomatis setelah melewati batas waktu review 24 jam.');
                $this->auditService->log('TICKET_AUTO_COMPLETED', $ticket, ['status' => 'IN_REVIEW'], ['status' => 'DONE', 'completion_source' => 'AUTOMATIC_TIMEOUT'], null, 'SYSTEM');
                $this->syncActiveProjectColumn($ticket, 'DONE');

                return true;
            });

            if ($processed) {
                $completedCount++;
            }
        }

        return $completedCount;
    }

    public function storeAttachment(
        Ticket $ticket,
        UploadedFile $file,
        string $stage,
        string $visibility,
        ?User $uploader = null,
        ?string $uploaderName = null
    ): TicketAttachment {
        $disk = 'local'; // private storage
        $dir = "tickets/{$ticket->organization_id}/{$ticket->id}";
        $path = $file->store($dir, $disk);

        return TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'uploaded_by' => $uploader?->id,
            'uploader_name' => $uploaderName ?? $uploader?->name ?? 'System',
            'stage' => in_array($stage, array_keys(TicketAttachment::STAGES), true) ? $stage : 'OTHER',
            'visibility' => in_array($visibility, ['PUBLIC', 'INTERNAL'], true) ? $visibility : 'INTERNAL',
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ]);
    }

    public function recordHistory(
        Ticket $ticket,
        ?string $fromStatus,
        string $toStatus,
        string $actorType,
        string $actorName,
        ?int $actorId,
        string $source,
        ?string $notes = null,
        ?array $metadata = null
    ): TicketStatusHistory {
        return TicketStatusHistory::create([
            'ticket_id' => $ticket->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_id' => $actorId,
            'actor_type' => $actorType,
            'actor_name' => $actorName,
            'source' => $source,
            'notes' => $notes,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }

    private function syncActiveProjectColumn(Ticket $ticket, string $columnCode): void
    {
        $link = $ticket->activeProjectLink()->with('project.defaultBoard.columns')->first();
        if (! $link || ! $link->project?->defaultBoard) {
            return;
        }
        $targetCol = $link->project->defaultBoard->columns->firstWhere('code', $columnCode);
        if ($targetCol && $link->project_board_column_id !== $targetCol->id) {
            $link->update(['project_board_column_id' => $targetCol->id]);
        }
    }

    private function notifyOrgOperators(Organization $organization, string $event, string $title, string $message, string $url): void
    {
        $recipients = User::whereHas('roles', function ($q) use ($organization) {
            $q->where('slug', Role::SUPER_ADMIN)
                ->orWhere(function ($q2) use ($organization) {
                    $q2->whereIn('slug', [Role::ORG_ADMIN, Role::DISPATCHER])
                        ->where(function ($q3) use ($organization) {
                            $q3->where('role_user.organization_id', $organization->id)
                                ->orWhereNull('role_user.organization_id');
                        });
                });
        })->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new NexusNotification($event, $title, $message, $url));
        }
    }
}
