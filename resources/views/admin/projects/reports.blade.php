@extends('layouts.app')
@section('title', 'Laporan Proyek ' . $project->code . ' — NEXUS')
@section('header', 'Progress Report — ' . $project->name)

@section('content')
<div class="space-y-6">
    <div class="no-print flex flex-wrap justify-between gap-2">
        <a href="{{ route('admin.projects.show', $project) }}" class="nexus-btn-secondary !text-xs">Kembali ke Proyek</a>
        <div class="flex gap-2">
            <a href="{{ route('admin.projects.reports.csv', $project) }}" class="nexus-btn-secondary !text-xs"><i data-lucide="download" class="h-4 w-4"></i> Export Excel / CSV</a>
            <button type="button" onclick="window.print()" class="nexus-btn-primary !text-xs"><i data-lucide="printer" class="h-4 w-4"></i> Cetak / Save PDF</button>
        </div>
    </div>

    <div class="nexus-card p-6">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4">
            <div>
                <div class="font-mono text-xs font-bold text-slate-500">{{ $project->code }}</div>
                <h2 class="text-xl font-bold text-slate-900">{{ $project->name }}</h2>
                <p class="text-xs text-slate-500">{{ $project->organization->name }} &middot; PIC: {{ $project->pic?->name ?? '-' }} &middot; Target: {{ $project->target_completion_date?->format('d M Y') ?? '-' }}</p>
            </div>
            <div class="text-right">
                <div class="text-xs uppercase text-slate-500 font-semibold">Overall Progress</div>
                <div class="text-3xl font-extrabold text-blue-700">{{ $progress['progress_percent'] }}%</div>
                <div class="text-[11px] text-slate-500">{{ $progress['completed_tickets'] }} / {{ $progress['total_tickets'] }} tiket selesai</div>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-2 sm:grid-cols-6 gap-3 text-center text-xs">
            <div class="rounded bg-slate-50 p-3"><div class="font-bold text-lg">{{ $progress['total_tickets'] }}</div>Total</div>
            <div class="rounded bg-sky-50 p-3 text-sky-800"><div class="font-bold text-lg">{{ $progress['open_tickets'] }}</div>Open</div>
            <div class="rounded bg-amber-50 p-3 text-amber-800"><div class="font-bold text-lg">{{ $progress['in_progress_tickets'] }}</div>In Progress</div>
            <div class="rounded bg-indigo-50 p-3 text-indigo-800"><div class="font-bold text-lg">{{ $progress['in_review_tickets'] }}</div>In Review</div>
            <div class="rounded bg-emerald-50 p-3 text-emerald-800"><div class="font-bold text-lg">{{ $progress['completed_tickets'] }}</div>Completed</div>
            <div class="rounded bg-rose-50 p-3 text-rose-800"><div class="font-bold text-lg">{{ $progress['overdue_tickets'] }}</div>Overdue</div>
        </div>

        <div class="mt-6 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                    <tr><th class="px-3 py-2">No. Tiket</th><th class="px-3 py-2">Judul</th><th class="px-3 py-2">Prioritas</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Kolom</th><th class="px-3 py-2">Teknisi</th><th class="px-3 py-2">Deadline</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($project->projectTickets as $link)
                        <tr>
                            <td class="px-3 py-2 font-mono font-semibold">{{ $link->ticket->ticket_number }}</td>
                            <td class="px-3 py-2">{{ $link->ticket->title }}</td>
                            <td class="px-3 py-2">{{ $link->ticket->priority }}</td>
                            <td class="px-3 py-2 font-semibold">{{ $link->ticket->status }}</td>
                            <td class="px-3 py-2">{{ $link->column?->code }}</td>
                            <td class="px-3 py-2">{{ $link->ticket->technician?->name ?? '-' }}</td>
                            <td class="px-3 py-2">{{ $link->ticket->due_at?->timezone('Asia/Makassar')->format('d M Y H:i') ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
