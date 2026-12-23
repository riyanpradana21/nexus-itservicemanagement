@extends('layouts.app')
@section('title', 'Project Management — NEXUS')
@section('header', 'Project Management')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / kode proyek..." class="nexus-input !w-56">
            <select name="status" class="nexus-input !w-auto">
                <option value="">Semua Status</option>
                @foreach(\App\Models\Project::STATUSES as $k => $v)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                @endforeach
            </select>
            <button type="submit" class="nexus-btn-secondary">Filter</button>
        </form>
        @can('create', \App\Models\Project::class)
            <a href="{{ route('admin.projects.create') }}" class="nexus-btn-primary">
                <i data-lucide="folder-plus" class="h-4 w-4"></i> Buat Proyek
            </a>
        @endcan
    </div>

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse($projects as $project)
            @php $prog = $project->calculateProgress(); @endphp
            <div class="nexus-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono font-bold text-slate-500">{{ $project->code }}</span>
                        <span class="nexus-badge {{ $project->isDelayed() ? 'bg-rose-50 text-rose-700 ring-rose-200' : 'bg-blue-50 text-blue-700 ring-blue-200' }}">
                            {{ $project->isDelayed() ? 'DELAYED' : $project->status }}
                        </span>
                    </div>
                    <h3 class="mt-2 text-base font-bold text-slate-900">{{ $project->name }}</h3>
                    <p class="text-xs text-slate-500">{{ $project->organization->name }} &middot; PIC: {{ $project->pic?->name ?? '-' }}</p>

                    <div class="mt-4">
                        <div class="flex justify-between text-xs">
                            <span class="text-slate-600">{{ $prog['completed_tickets'] }} / {{ $prog['total_tickets'] }} tiket selesai</span>
                            <span class="font-extrabold text-slate-900">{{ $prog['progress_percent'] }}%</span>
                        </div>
                        <div class="mt-1.5 h-2 w-full rounded-full bg-slate-100">
                            <div class="h-2 rounded-full bg-blue-600" style="width: {{ $prog['progress_percent'] }}%"></div>
                        </div>
                    </div>
                </div>
                <div class="mt-4 flex gap-2 pt-3 border-t border-slate-100">
                    <a href="{{ route('admin.projects.show', $project) }}" class="nexus-btn-secondary flex-1 !py-1.5 !text-xs">Detail</a>
                    <a href="{{ route('admin.projects.board', $project) }}" class="nexus-btn-primary flex-1 !py-1.5 !text-xs">Kanban</a>
                    <a href="{{ route('admin.projects.reports', $project) }}" class="nexus-btn-secondary !px-3 !py-1.5 !text-xs">Laporan</a>
                </div>
            </div>
        @empty
            <div class="nexus-card col-span-full p-10 text-center text-sm text-slate-500">Belum ada proyek.</div>
        @endforelse
    </div>
    <div>{{ $projects->links() }}</div>
</div>
@endsection
