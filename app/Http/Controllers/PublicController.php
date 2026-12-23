<?php

namespace App\Http\Controllers;

use App\Models\CustomerRating;
use App\Models\Organization;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Services\KpiService;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PublicController extends Controller
{
    public function landing()
    {
        $organizations = Organization::where('status', 'ACTIVE')->orderBy('name')->get();
        $stats = [
            'organizations' => $organizations->count(),
            'total_tickets' => Ticket::count(),
            'completed_tickets' => Ticket::where('status', Ticket::STATUS_DONE)->count(),
            'avg_rating' => round((float) CustomerRating::where('is_valid', true)->avg('overall_rating'), 1),
        ];

        return view('public.landing', compact('organizations', 'stats'));
    }

    public function createTicket()
    {
        $organizations = Organization::with('units')->where('status', 'ACTIVE')->orderBy('name')->get();
        $categories = TicketCategory::with('serviceType')->where('is_active', true)->orderBy('name')->get();

        return view('public.submit-ticket', compact('organizations', 'categories'));
    }

    public function storeTicket(Request $request, TicketService $ticketService)
    {
        $validated = $request->validate([
            'reporter_name' => ['required', 'string', 'max:120'],
            'reporter_phone' => ['required', 'string', 'max:50'],
            'reporter_email' => ['nullable', 'email', 'max:150'],
            'organization_id' => ['required', 'exists:organizations,id'],
            'organization_unit_id' => ['nullable', 'exists:organization_units,id'],
            'type' => ['required', 'in:INCIDENT,SERVICE_REQUEST'],
            'ticket_category_id' => ['nullable', 'exists:ticket_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $result = $ticketService->submitPublicTicket($validated, $request->file('attachment'));
        $ticket = $result['ticket'];
        $token = $result['tracking_token'];

        return view('public.ticket-submitted', [
            'ticket' => $ticket->load(['organization', 'category']),
            'trackingToken' => $token,
            'trackingUrl' => route('public.track.token', ['token' => $token]),
        ]);
    }

    public function trackForm()
    {
        return view('public.track-lookup');
    }

    public function trackLookup(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'min:16'],
        ]);

        $hash = Ticket::hashToken($validated['token']);
        $ticket = Ticket::where('tracking_token_hash', $hash)->first();

        if (! $ticket) {
            return back()->withErrors(['token' => 'Tracking token tidak ditemukan atau tidak valid.'])->withInput();
        }

        return redirect()->route('public.track.token', ['token' => trim($validated['token'])]);
    }

    public function trackByToken(string $token, KpiService $kpiService)
    {
        $ticket = $this->findByTokenOrFail($token);
        $ticket->load([
            'organization',
            'unit',
            'category',
            'pic',
            'technician',
            'slaRecord',
            'rating',
            'statusHistories',
            'publicAttachments',
            'comments' => fn ($q) => $q->where('visibility', 'PUBLIC')->orderBy('created_at'),
        ]);

        $responseMinutes = $ticket->first_response_at
            ? max(0, (int) $ticket->created_at->diffInMinutes($ticket->first_response_at))
            : null;
        $resolutionMinutes = $ticket->completed_at
            ? max(0, (int) $ticket->created_at->diffInMinutes($ticket->completed_at))
            : null;

        return view('public.track-detail', [
            'ticket' => $ticket,
            'token' => $token,
            'responseDuration' => $responseMinutes !== null ? $kpiService->formatDuration($responseMinutes) : null,
            'resolutionDuration' => $resolutionMinutes !== null ? $kpiService->formatDuration($resolutionMinutes) : null,
            'kpiService' => $kpiService,
        ]);
    }

    public function approveTicket(Request $request, string $token, TicketService $ticketService)
    {
        $ticket = $this->findByTokenOrFail($token);
        $validated = $request->validate(['notes' => ['nullable', 'string', 'max:1000']]);

        $ticketService->approveCompletion($ticket, 'REPORTER', null, $validated['notes'] ?? null);

        return back()->with('success', 'Terima kasih. Tiket telah dikonfirmasi selesai.');
    }

    public function objectTicket(Request $request, string $token, TicketService $ticketService)
    {
        $ticket = $this->findByTokenOrFail($token);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1500']]);

        $ticketService->objectCompletion($ticket, $validated['reason'], 'REPORTER');

        return back()->with('success', 'Keberatan Anda telah dicatat. Tiket dikembalikan ke status IN_PROGRESS untuk ditindaklanjuti.');
    }

    public function submitRating(Request $request, string $token)
    {
        $ticket = $this->findByTokenOrFail($token);

        if ($ticket->status !== Ticket::STATUS_DONE) {
            return back()->withErrors(['rating' => 'Penilaian hanya dapat diberikan setelah tiket selesai (DONE).']);
        }
        if ($ticket->rating()->exists()) {
            return back()->withErrors(['rating' => 'Tiket ini sudah memiliki penilaian final.']);
        }

        $validated = $request->validate([
            'overall_rating' => ['required', 'integer', 'between:1,5'],
            'service_quality_rating' => ['required', 'integer', 'between:1,5'],
            'work_quality_rating' => ['required', 'integer', 'between:1,5'],
            'feedback' => ['nullable', 'string', 'max:1500'],
        ]);

        CustomerRating::create([
            'ticket_id' => $ticket->id,
            'organization_id' => $ticket->organization_id,
            'overall_rating' => $validated['overall_rating'],
            'service_quality_rating' => $validated['service_quality_rating'],
            'work_quality_rating' => $validated['work_quality_rating'],
            'feedback' => $validated['feedback'] ?? null,
            'submitted_at' => now(),
            'is_valid' => true,
        ]);

        return back()->with('success', 'Terima kasih atas penilaian dan masukan Anda.');
    }

    public function publicAttachment(string $token, TicketAttachment $attachment)
    {
        $ticket = $this->findByTokenOrFail($token);

        abort_unless((int) $attachment->ticket_id === (int) $ticket->id, 404);
        abort_unless($attachment->isPublic(), 403, 'Lampiran internal tidak dapat diakses dari tracking publik.');
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name);
    }

    private function findByTokenOrFail(string $token): Ticket
    {
        $ticket = Ticket::where('tracking_token_hash', Ticket::hashToken($token))->first();
        abort_unless($ticket !== null, 404, 'Tracking token tidak valid.');
        return $ticket;
    }
}
