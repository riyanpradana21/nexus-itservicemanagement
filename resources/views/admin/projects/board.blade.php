@extends('layouts.app')
@section('title', 'Kanban ' . $project->name . ' — NEXUS')
@section('header', 'Kanban Board — ' . $project->name)

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kartu..." class="nexus-input !py-1.5 !w-48">
            <select name="priority" class="nexus-input !py-1.5 !w-auto">
                <option value="">Semua Prioritas</option>
                @foreach(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $p)
                    <option value="{{ $p }}" @selected(request('priority') === $p)>{{ $p }}</option>
                @endforeach
            </select>
            <button type="submit" class="nexus-btn-secondary !py-1.5 !text-xs">Filter</button>
        </form>
        <div class="flex gap-2">
            <a href="{{ route('admin.projects.show', $project) }}" class="nexus-btn-secondary !py-1.5 !text-xs">Detail Proyek</a>
            <a href="{{ route('admin.projects.reports', $project) }}" class="nexus-btn-secondary !py-1.5 !text-xs">Laporan</a>
        </div>
    </div>

    <div class="flex gap-4 overflow-x-auto pb-4">
        @foreach($board->columns as $col)
            @php $cards = $cardsByColumn[$col->id] ?? collect(); @endphp
            <div class="w-72 shrink-0 rounded-xl border border-slate-200 bg-slate-100/80 p-3 flex flex-col">
                <div class="flex items-center justify-between px-1 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-slate-700">{{ $col->name }}</span>
                        <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-bold text-slate-600 shadow-xs">{{ $cards->count() }}</span>
                    </div>
                    @if($col->maps_to_ticket_status)
                        <span class="text-[10px] font-semibold text-blue-600">Sync</span>
                    @endif
                </div>
                <div class="kanban-column min-h-[220px] space-y-2.5" data-column-id="{{ $col->id }}" data-column-code="{{ $col->code }}">
                    @foreach($cards as $link)
                        @php $t = $link->ticket; @endphp
                        <div class="kanban-card cursor-grab rounded-lg border border-slate-200 bg-white p-3 shadow-xs hover:border-blue-300 active:cursor-grabbing" data-ticket-id="{{ $t->id }}">
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <a href="{{ route('admin.tickets.show', $t) }}" class="font-mono font-bold text-blue-700 hover:underline">{{ $t->ticket_number }}</a>
                                <span class="nexus-badge {{ $t->priority_badge_class }} !px-2 !py-0">{{ $t->priority }}</span>
                            </div>
                            <div class="mt-1.5 text-xs font-bold text-slate-900">{{ $t->title }}</div>
                            <div class="mt-2 space-y-1 text-[11px] text-slate-500">
                                <div>Unit: {{ $t->unit?->name ?? '-' }}</div>
                                <div>PIC: {{ $t->pic?->name ?? '-' }} &middot; Tek: {{ $t->technician?->name ?? '-' }}</div>
                                <div>Due: {{ $t->due_at?->timezone('Asia/Makassar')->format('d M H:i') ?? '-' }}</div>
                            </div>
                            @if($link->blocked_reason)
                                <div class="mt-2 rounded bg-rose-50 px-2 py-1 text-[11px] text-rose-700"><strong>Kendala:</strong> {{ $link->blocked_reason }}</div>
                            @endif
                            <div class="mt-2 flex items-center justify-between text-[10px]">
                                <span class="nexus-badge {{ $t->status_badge_class }} !px-2 !py-0">{{ $t->status }}</span>
                                <span class="font-semibold text-slate-600">{{ $t->progress_percent }}%</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const moveUrl = @json(route('admin.projects.board.move', $project));

    document.querySelectorAll('.kanban-column').forEach(col => {
        new window.Sortable(col, {
            group: 'nexus-kanban',
            animation: 150,
            onEnd: async (evt) => {
                const ticketId = evt.item.dataset.ticketId;
                const toCol = evt.to;
                const columnId = toCol.dataset.columnId;
                const columnCode = toCol.dataset.columnCode;
                let blockedReason = null;

                if (columnCode === 'BLOCKED') {
                    blockedReason = prompt('Masukkan alasan kendala (wajib untuk kolom BLOCKED):');
                    if (!blockedReason || !blockedReason.trim()) {
                        evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null);
                        return;
                    }
                }

                const res = await fetch(moveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        ticket_id: ticketId,
                        column_id: columnId,
                        position: evt.newIndex,
                        blocked_reason: blockedReason,
                    }),
                });

                const data = await res.json();
                if (!res.ok || !data.ok) {
                    alert(data.message || 'Gagal memindahkan kartu.');
                    evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null);
                    return;
                }
                window.location.reload();
            }
        });
    });
});
</script>
@endpush
