<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = auth()->user();
        $tab = $request->input('tab', 'active');

        $base = Ticket::with(['organization', 'unit', 'category', 'slaRecord'])
            ->where('current_technician_id', $user->id);

        $counts = [
            'all' => (clone $base)->count(),
            'active' => (clone $base)->whereIn('status', [Ticket::STATUS_OPEN, Ticket::STATUS_IN_PROGRESS])->count(),
            'review' => (clone $base)->where('status', Ticket::STATUS_IN_REVIEW)->count(),
            'done' => (clone $base)->where('status', Ticket::STATUS_DONE)->count(),
        ];

        $query = clone $base;
        match ($tab) {
            'active' => $query->whereIn('status', [Ticket::STATUS_OPEN, Ticket::STATUS_IN_PROGRESS]),
            'review' => $query->where('status', Ticket::STATUS_IN_REVIEW),
            'done' => $query->where('status', Ticket::STATUS_DONE),
            default => null,
        };

        $tasks = $query->latest()->paginate(12)->withQueryString();

        return view('technician.dashboard', compact('tasks', 'counts', 'tab'));
    }

    public function show(Ticket $ticket)
    {
        Gate::authorize('work', $ticket);
        $ticket->load(['organization', 'unit', 'category', 'pic', 'slaRecord', 'attachments', 'comments', 'statusHistories', 'reviews']);

        return view('technician.show', compact('ticket'));
    }

    public function start(Ticket $ticket, TicketService $ticketService)
    {
        Gate::authorize('work', $ticket);
        $ticketService->startWork($ticket, auth()->user());

        return back()->with('success', 'Pekerjaan dimulai. Status tiket menjadi IN_PROGRESS.');
    }

    public function updateProgress(Request $request, Ticket $ticket, TicketService $ticketService)
    {
        Gate::authorize('work', $ticket);
        $validated = $request->validate([
            'progress_percent' => ['required', 'integer', 'between:0,99'],
            'note' => ['required', 'string', 'min:3', 'max:2000'],
            'visibility' => ['required', 'in:PUBLIC,INTERNAL'],
        ]);

        $ticketService->updateProgress($ticket, auth()->user(), (int) $validated['progress_percent'], $validated['note'], $validated['visibility']);

        return back()->with('success', 'Progres pekerjaan berhasil diperbarui.');
    }

    public function uploadAttachment(Request $request, Ticket $ticket, TicketService $ticketService)
    {
        Gate::authorize('work', $ticket);
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
            'stage' => ['required', 'in:BEFORE,DURING,AFTER,OTHER'],
            'visibility' => ['required', 'in:PUBLIC,INTERNAL'],
        ]);

        $ticketService->storeAttachment($ticket, $request->file('file'), $validated['stage'], $validated['visibility'], auth()->user());

        return back()->with('success', 'Dokumentasi berhasil diunggah.');
    }

    public function submitReview(Request $request, Ticket $ticket, TicketService $ticketService)
    {
        Gate::authorize('work', $ticket);
        $validated = $request->validate([
            'completion_notes' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $ticketService->submitForReview($ticket, auth()->user(), $validated['completion_notes']);

        return back()->with('success', 'Penyelesaian berhasil diajukan untuk review (deadline konfirmasi 24 jam).');
    }
}
