@extends('layouts.app')
@section('title', 'KPI & Service Performance — NEXUS')
@section('header', 'KPI & Service Performance')

@section('content')
<div class="space-y-6">
    <form method="GET" class="nexus-card p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 items-end">
        <div>
            <label class="nexus-label">Periode</label>
            <select name="period" class="nexus-input">
                <option value="all" @selected(($filters['period'] ?? 'all') === 'all')>Semua Waktu</option>
                <option value="today" @selected(($filters['period'] ?? '') === 'today')>Hari Ini</option>
                <option value="this_week" @selected(($filters['period'] ?? '') === 'this_week')>Minggu Ini</option>
                <option value="this_month" @selected(($filters['period'] ?? '') === 'this_month')>Bulan Ini</option>
                <option value="this_year" @selected(($filters['period'] ?? '') === 'this_year')>Tahun Ini</option>
            </select>
        </div>
        <div>
            <label class="nexus-label">Organisasi</label>
            <select name="organization_id" class="nexus-input">
                <option value="">Semua Organisasi</option>
                @foreach($organizations as $org)
                    <option value="{{ $org->id }}" @selected(($filters['organization_id'] ?? '') == $org->id)>{{ $org->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="nexus-label">Prioritas</label>
            <select name="priority" class="nexus-input">
                <option value="">Semua Prioritas</option>
                @foreach(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $p)
                    <option value="{{ $p }}" @selected(($filters['priority'] ?? '') === $p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="nexus-label">Kategori</label>
            <select name="category_id" class="nexus-input">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(($filters['category_id'] ?? '') == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="nexus-btn-primary">Terapkan Filter</button>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="nexus-card p-5">
            <div class="text-xs font-semibold uppercase text-slate-500">Completion Rate</div>
            <div class="mt-1 text-3xl font-extrabold text-emerald-600">{{ $summary['completion_rate'] }}%</div>
            <div class="text-xs text-slate-500">{{ $summary['completed_tickets'] }} / {{ $summary['eligible_tickets'] }} eligible</div>
        </div>
        <div class="nexus-card p-5">
            <div class="text-xs font-semibold uppercase text-slate-500">SLA Compliance</div>
            <div class="mt-1 text-3xl font-extrabold text-indigo-600">{{ $summary['sla_compliance'] }}%</div>
            <div class="text-xs text-slate-500">{{ $summary['sla_met_count'] }} / {{ $summary['sla_matured_count'] }} SLA jatuh tempo</div>
        </div>
        <div class="nexus-card p-5">
            <div class="text-xs font-semibold uppercase text-slate-500">Avg Response Time</div>
            <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ $kpiService->formatDuration($summary['avg_response_minutes']) }}</div>
            <div class="text-xs text-slate-500">Sampel: {{ $summary['response_sample_size'] }} tiket</div>
        </div>
        <div class="nexus-card p-5">
            <div class="text-xs font-semibold uppercase text-slate-500">Customer Satisfaction</div>
            <div class="mt-1 text-3xl font-extrabold text-amber-500">{{ $summary['avg_rating'] > 0 ? $summary['avg_rating'] . ' / 5' : '—' }}</div>
            <div class="text-xs text-slate-500">Sampel: {{ $summary['rating_sample_size'] }} rating valid</div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="nexus-card p-4 text-xs">
            <div class="text-slate-500">Avg Resolution Time</div>
            <div class="mt-1 text-lg font-bold text-slate-900">{{ $kpiService->formatDuration($summary['avg_resolution_minutes']) }}</div>
            <div class="text-slate-400">Sampel: {{ $summary['resolution_sample_size'] }} selesai</div>
        </div>
        <div class="nexus-card p-4 text-xs">
            <div class="text-slate-500">Overdue Rate</div>
            <div class="mt-1 text-lg font-bold text-rose-600">{{ $summary['overdue_rate'] }}%</div>
            <div class="text-slate-400">{{ $summary['overdue_tickets'] }} dari {{ $summary['active_tickets'] }} aktif</div>
        </div>
        <div class="nexus-card p-4 text-xs">
            <div class="text-slate-500">Reopen Rate</div>
            <div class="mt-1 text-lg font-bold text-orange-600">{{ $summary['reopen_rate'] }}%</div>
            <div class="text-slate-400">{{ $summary['reopened_tickets'] }} tiket dibuka ulang</div>
        </div>
        <div class="nexus-card p-4 text-xs">
            <div class="text-slate-500">Avg Assignment Speed</div>
            <div class="mt-1 text-lg font-bold text-blue-700">{{ $kpiService->formatDuration($adminMetrics['avg_assignment_speed_minutes']) }}</div>
            <div class="text-slate-400">{{ $adminMetrics['tickets_verified'] }} tiket diverifikasi</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="nexus-card p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900">Ringkasan KPI Organisasi</h2>
                <a href="{{ route('admin.performance.organizations') }}" class="text-xs font-semibold text-blue-600 hover:underline">Detail</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                        <tr><th class="px-3 py-2">Organisasi</th><th class="px-3 py-2">Total</th><th class="px-3 py-2">Completion</th><th class="px-3 py-2">SLA</th><th class="px-3 py-2">Rating</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($orgLeaderboard as $row)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $row['organization']->name }}</td>
                                <td class="px-3 py-2">{{ $row['total_tickets'] }}</td>
                                <td class="px-3 py-2">{{ $row['completion_rate'] }}%</td>
                                <td class="px-3 py-2">{{ $row['sla_compliance'] }}%</td>
                                <td class="px-3 py-2">{{ $row['avg_rating'] > 0 ? $row['avg_rating'] : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="nexus-card p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900">Ringkasan KPI Petugas (dari Histori Assignment)</h2>
                <a href="{{ route('admin.performance.technicians') }}" class="text-xs font-semibold text-blue-600 hover:underline">Detail</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                        <tr><th class="px-3 py-2">Teknisi</th><th class="px-3 py-2">Assigned</th><th class="px-3 py-2">Selesai</th><th class="px-3 py-2">Aktif</th><th class="px-3 py-2">SLA</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($techLeaderboard as $row)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $row['technician']->name }}</td>
                                <td class="px-3 py-2">{{ $row['total_tickets'] }}</td>
                                <td class="px-3 py-2">{{ $row['completed_tickets'] }}</td>
                                <td class="px-3 py-2">{{ $row['active_workload'] }}</td>
                                <td class="px-3 py-2">{{ $row['sla_compliance'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
