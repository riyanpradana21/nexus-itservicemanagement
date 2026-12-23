@extends('layouts.app')
@section('title', 'Daftar Tiket — NEXUS')
@section('header', 'Manajemen Tiket Layanan')

@section('content')
<div class="space-y-4">
    <form method="GET" class="nexus-card p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. tiket, judul, pelapor..." class="nexus-input lg:col-span-2">
        <select name="organization_id" class="nexus-input">
            <option value="">Semua Organisasi</option>
            @foreach($organizations as $org)
                <option value="{{ $org->id }}" @selected(request('organization_id') == $org->id)>{{ $org->name }}</option>
            @endforeach
        </select>
        <select name="status" class="nexus-input">
            <option value="">Semua Status</option>
            @foreach(['OPEN', 'IN_PROGRESS', 'IN_REVIEW', 'DONE'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
            @endforeach
        </select>
        <select name="priority" class="nexus-input">
            <option value="">Semua Prioritas</option>
            @foreach(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $p)
                <option value="{{ $p }}" @selected(request('priority') === $p)>{{ $p }}</option>
            @endforeach
        </select>
        <button type="submit" class="nexus-btn-primary"><i data-lucide="filter" class="h-4 w-4"></i> Filter</button>
    </form>

    <div class="nexus-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Tiket</th>
                        <th class="px-4 py-3">Judul & Lokasi</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Prioritas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">PIC / Teknisi</th>
                        <th class="px-4 py-3">SLA</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tickets as $t)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-bold text-blue-700">{{ $t->ticket_number }}</div>
                                <div class="text-[11px] text-slate-500">{{ $t->created_at->timezone('Asia/Makassar')->format('d M Y H:i') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $t->title }}</div>
                                <div class="text-xs text-slate-500">{{ $t->organization->name }} &middot; {{ $t->reporter_name }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $t->type }}</td>
                            <td class="px-4 py-3"><span class="nexus-badge {{ $t->priority_badge_class }}">{{ $t->priority }}</span></td>
                            <td class="px-4 py-3"><span class="nexus-badge {{ $t->status_badge_class }}">{{ $t->status }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <div>PIC: {{ $t->pic?->name ?? '-' }}</div>
                                <div>Tek: {{ $t->technician?->name ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold {{ ($t->slaRecord?->sla_status ?? '') === 'BREACHED' ? 'text-rose-600' : 'text-slate-600' }}">
                                {{ $t->slaRecord?->sla_status ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.tickets.show', $t) }}" class="nexus-btn-secondary !px-3 !py-1.5 !text-xs">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada tiket sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $tickets->links() }}</div>
    </div>
</div>
@endsection
