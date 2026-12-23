@extends('layouts.app')
@section('title', 'Dashboard Petugas — NEXUS')
@section('header', 'Portal Tugas Petugas')

@section('content')
<div class="space-y-5">
    <div class="grid gap-4 grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('technician.dashboard', ['tab' => 'all']) }}" class="nexus-card p-4 {{ $tab === 'all' ? 'ring-2 ring-blue-500' : '' }}">
            <div class="text-xs font-semibold uppercase text-slate-500">My Tasks</div>
            <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ $counts['all'] }}</div>
        </a>
        <a href="{{ route('technician.dashboard', ['tab' => 'active']) }}" class="nexus-card p-4 {{ $tab === 'active' ? 'ring-2 ring-amber-500' : '' }}">
            <div class="text-xs font-semibold uppercase text-slate-500">Active Tasks</div>
            <div class="mt-1 text-2xl font-extrabold text-amber-600">{{ $counts['active'] }}</div>
        </a>
        <a href="{{ route('technician.dashboard', ['tab' => 'review']) }}" class="nexus-card p-4 {{ $tab === 'review' ? 'ring-2 ring-indigo-500' : '' }}">
            <div class="text-xs font-semibold uppercase text-slate-500">Pending Review</div>
            <div class="mt-1 text-2xl font-extrabold text-indigo-600">{{ $counts['review'] }}</div>
        </a>
        <a href="{{ route('technician.dashboard', ['tab' => 'done']) }}" class="nexus-card p-4 {{ $tab === 'done' ? 'ring-2 ring-emerald-500' : '' }}">
            <div class="text-xs font-semibold uppercase text-slate-500">Completed</div>
            <div class="mt-1 text-2xl font-extrabold text-emerald-600">{{ $counts['done'] }}</div>
        </a>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @forelse($tasks as $task)
            <div class="nexus-card p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-xs font-bold text-blue-700">{{ $task->ticket_number }}</span>
                    <div class="flex gap-1.5">
                        <span class="nexus-badge {{ $task->priority_badge_class }}">{{ $task->priority }}</span>
                        <span class="nexus-badge {{ $task->status_badge_class }}">{{ $task->status }}</span>
                    </div>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">{{ $task->title }}</h3>
                    <p class="text-xs text-slate-500">{{ $task->organization->name }} &middot; {{ $task->location }}</p>
                </div>
                <div>
                    <div class="flex justify-between text-xs text-slate-600"><span>Progres</span><span class="font-bold">{{ $task->progress_percent }}%</span></div>
                    <div class="mt-1 h-2 w-full rounded-full bg-slate-100"><div class="h-2 rounded-full bg-blue-600" style="width: {{ $task->progress_percent }}%"></div></div>
                </div>
                <div class="flex justify-between items-center pt-2 border-t border-slate-100 text-xs">
                    <span class="text-slate-500">Due: {{ $task->due_at?->timezone('Asia/Makassar')->format('d M Y H:i') ?? '-' }}</span>
                    <a href="{{ route('technician.tasks.show', $task) }}" class="nexus-btn-primary !px-3 !py-1.5 !text-xs">Kelola Tugas</a>
                </div>
            </div>
        @empty
            <div class="nexus-card col-span-full p-10 text-center text-sm text-slate-500">Tidak ada tugas pada kategori ini.</div>
        @endforelse
    </div>
    <div>{{ $tasks->links() }}</div>
</div>
@endsection
