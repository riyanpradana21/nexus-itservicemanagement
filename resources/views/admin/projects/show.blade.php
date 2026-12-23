@extends('layouts.app')
@section('title', $project->name . ' — NEXUS')
@section('header', $project->name)

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-xs">
            <span class="font-mono font-bold text-slate-600">{{ $project->code }}</span>
            <span class="nexus-badge bg-blue-50 text-blue-700 ring-blue-200">{{ $project->status }}</span>
            <span class="text-slate-500">PIC: <strong>{{ $project->pic?->name ?? '-' }}</strong> &middot; Target: {{ $project->target_completion_date?->format('d M Y') ?? '-' }}</span>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.projects.board', $project) }}" class="nexus-btn-primary !text-xs"><i data-lucide="kanban-square" class="h-4 w-4"></i> Buka Kanban Board</a>
            <a href="{{ route('admin.projects.reports', $project) }}" class="nexus-btn-secondary !text-xs"><i data-lucide="file-bar-chart" class="h-4 w-4"></i> Progress Report</a>
        </div>
    </div>

    <div class="grid gap-4 grid-cols-2 sm:grid-cols-4 lg:grid-cols-7">
        @foreach([
            ['Total', $progress['total_tickets'], 'text-slate-900'],
            ['Open', $progress['open_tickets'], 'text-sky-700'],
            ['In Progress', $progress['in_progress_tickets'], 'text-amber-700'],
            ['In Review', $progress['in_review_tickets'], 'text-indigo-700'],
            ['Completed', $progress['completed_tickets'], 'text-emerald-700'],
            ['Blocked', $progress['blocked_tickets'], 'text-rose-700'],
            ['Progress', $progress['progress_percent'] . '%', 'text-blue-700'],
        ] as $m)
            <div class="nexus-card p-3.5 text-center">
                <div class="text-[11px] font-semibold uppercase text-slate-500">{{ $m[0] }}</div>
                <div class="mt-1 text-xl font-extrabold {{ $m[2] }}">{{ $m[1] }}</div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="nexus-card p-5 lg:col-span-2 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900">Tiket dalam Proyek</h2>
                @can('update', $project)
                    <form method="POST" action="{{ route('admin.projects.tickets.add', $project) }}" class="flex gap-2">
                        @csrf
                        <select name="ticket_id" required class="nexus-input !py-1.5 !text-xs !w-56">
                            <option value="">+ Tambah tiket...</option>
                            @foreach($availableTickets as $at)
                                <option value="{{ $at->id }}">{{ $at->ticket_number }} - {{ \Illuminate\Support\Str::limit($at->title, 28) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="nexus-btn-primary !px-3 !py-1.5 !text-xs">Tambah</button>
                    </form>
                @endcan
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                        <tr><th class="px-3 py-2">Tiket</th><th class="px-3 py-2">Judul</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Kolom</th><th class="px-3 py-2">Teknisi</th><th class="px-3 py-2"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($project->projectTickets as $link)
                            <tr>
                                <td class="px-3 py-2 font-mono font-bold text-blue-700">
                                    <a href="{{ route('admin.tickets.show', $link->ticket) }}" class="hover:underline">{{ $link->ticket->ticket_number }}</a>
                                </td>
                                <td class="px-3 py-2 font-medium text-slate-900">{{ $link->ticket->title }}</td>
                                <td class="px-3 py-2"><span class="nexus-badge {{ $link->ticket->status_badge_class }}">{{ $link->ticket->status }}</span></td>
                                <td class="px-3 py-2 font-semibold text-slate-600">{{ $link->column?->code }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $link->ticket->technician?->name ?? '-' }}</td>
                                <td class="px-3 py-2 text-right">
                                    @can('update', $project)
                                        <form method="POST" action="{{ route('admin.projects.tickets.remove', [$project, $link->ticket]) }}" onsubmit="return confirm('Keluarkan tiket dari proyek?')">
                                            @csrf @method('DELETE')
                                            <button class="text-rose-600 hover:underline font-semibold">Hapus</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">Belum ada tiket di proyek ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-5">
            <div class="nexus-card p-5">
                <h2 class="text-sm font-bold text-slate-900">Anggota Proyek</h2>
                <ul class="mt-3 space-y-2 text-xs">
                    @foreach($project->members as $m)
                        <li class="flex items-center justify-between rounded border border-slate-200 px-3 py-2">
                            <span class="font-semibold text-slate-900">{{ $m->user->name }}</span>
                            <span class="text-slate-500">{{ $m->member_role }}</span>
                        </li>
                    @endforeach
                </ul>
                @can('update', $project)
                    <form method="POST" action="{{ route('admin.projects.members.add', $project) }}" class="mt-3 space-y-2">
                        @csrf
                        <select name="user_id" required class="nexus-input !py-1.5 !text-xs">
                            @foreach($orgUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                        <div class="flex gap-2">
                            <select name="member_role" class="nexus-input !py-1.5 !text-xs">
                                <option value="TECHNICIAN">TECHNICIAN</option>
                                <option value="COORDINATOR">COORDINATOR</option>
                                <option value="PIC">PIC</option>
                                <option value="OBSERVER">OBSERVER</option>
                            </select>
                            <button type="submit" class="nexus-btn-secondary !px-3 !py-1.5 !text-xs">Tambah</button>
                        </div>
                    </form>
                @endcan
            </div>

            <div class="nexus-card p-5">
                <h2 class="text-sm font-bold text-slate-900">Aktivitas Terbaru</h2>
                <ul class="mt-3 space-y-2.5 text-xs">
                    @forelse($project->activities->take(8) as $act)
                        <li class="border-l-2 border-slate-200 pl-3">
                            <div class="text-slate-800">{{ $act->description }}</div>
                            <div class="text-[10px] text-slate-400">{{ $act->created_at->timezone('Asia/Makassar')->format('d M Y H:i') }} &middot; {{ $act->user?->name ?? 'System' }}</div>
                        </li>
                    @empty
                        <li class="text-slate-500">Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
