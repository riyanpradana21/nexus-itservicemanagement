@extends('layouts.app')
@section('title', 'Laporan & Export — NEXUS')
@section('header', 'Laporan & Export Data')

@section('content')
<div class="space-y-4">
    <form method="GET" class="nexus-card p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
        <select name="organization_id" class="nexus-input">
            <option value="">Semua Organisasi</option>
            @foreach($organizations as $org)
                <option value="{{ $org->id }}" @selected(request('organization_id') == $org->id)>{{ $org->name }}</option>
            @endforeach
        </select>
        <select name="type" class="nexus-input">
            <option value="">Semua Jenis</option>
            <option value="INCIDENT" @selected(request('type') === 'INCIDENT')>INCIDENT</option>
            <option value="SERVICE_REQUEST" @selected(request('type') === 'SERVICE_REQUEST')>SERVICE_REQUEST</option>
        </select>
        <select name="status" class="nexus-input">
            <option value="">Semua Status</option>
            @foreach(['OPEN', 'IN_PROGRESS', 'IN_REVIEW', 'DONE'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="nexus-input">
        <input type="date" name="to" value="{{ request('to') }}" class="nexus-input">
        <button type="submit" class="nexus-btn-primary">Filter</button>
    </form>

    <div class="no-print flex flex-wrap gap-2">
        <a href="{{ route('admin.performance.reports.csv', array_merge(request()->query(), ['report' => 'tickets'])) }}" class="nexus-btn-secondary !text-xs"><i data-lucide="download" class="h-4 w-4"></i> Export Tiket (CSV/Excel)</a>
        <a href="{{ route('admin.performance.reports.csv', array_merge(request()->query(), ['report' => 'organizations'])) }}" class="nexus-btn-secondary !text-xs"><i data-lucide="download" class="h-4 w-4"></i> Export Organisasi (CSV)</a>
        <a href="{{ route('admin.performance.reports.csv', array_merge(request()->query(), ['report' => 'technicians'])) }}" class="nexus-btn-secondary !text-xs"><i data-lucide="download" class="h-4 w-4"></i> Export Teknisi (CSV)</a>
        <button type="button" onclick="window.print()" class="nexus-btn-primary !text-xs"><i data-lucide="printer" class="h-4 w-4"></i> Cetak / Save PDF</button>
    </div>

    <div class="nexus-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">No. Tiket</th><th class="px-4 py-3">Organisasi</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Judul</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Teknisi</th><th class="px-4 py-3">SLA</th><th class="px-4 py-3">Rating</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($tickets as $t)
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold text-blue-700">{{ $t->ticket_number }}</td>
                            <td class="px-4 py-3">{{ $t->organization->name }}</td>
                            <td class="px-4 py-3">{{ $t->type }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $t->title }}</td>
                            <td class="px-4 py-3">{{ $t->status }}</td>
                            <td class="px-4 py-3">{{ $t->technician?->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $t->slaRecord?->sla_status ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $t->rating?->overall_rating ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="no-print border-t border-slate-200 px-4 py-3">{{ $tickets->links() }}</div>
    </div>
</div>
@endsection
