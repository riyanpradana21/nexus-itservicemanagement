@extends('layouts.app')
@section('title', 'KPI Petugas & PIC — NEXUS')
@section('header', 'KPI Petugas & PIC')

@section('content')
<div class="space-y-6">
    <div class="flex justify-end">
        <a href="{{ route('admin.performance.reports.csv', ['report' => 'technicians']) }}" class="nexus-btn-secondary !text-xs"><i data-lucide="download" class="h-4 w-4"></i> Export CSV Teknisi</a>
    </div>

    <div class="nexus-card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-3"><h2 class="text-sm font-bold text-slate-900">Performa Teknisi (Atribusi Histori Assignment)</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">Teknisi</th><th class="px-4 py-3">Assigned</th><th class="px-4 py-3">Selesai</th><th class="px-4 py-3">Active Workload</th><th class="px-4 py-3">Avg Response</th><th class="px-4 py-3">Avg Resolution</th><th class="px-4 py-3">SLA</th><th class="px-4 py-3">Reopened</th><th class="px-4 py-3">Rating</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rows as $r)
                        <tr>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $r['technician']->name }}</td>
                            <td class="px-4 py-3">{{ $r['total_tickets'] }}</td>
                            <td class="px-4 py-3 text-emerald-700 font-semibold">{{ $r['completed_tickets'] }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $r['active_workload'] }}</td>
                            <td class="px-4 py-3">{{ $kpiService->formatDuration($r['avg_response_minutes']) }}</td>
                            <td class="px-4 py-3">{{ $kpiService->formatDuration($r['avg_resolution_minutes']) }}</td>
                            <td class="px-4 py-3">{{ $r['sla_compliance'] }}% <span class="text-slate-400">(n={{ $r['sla_matured_count'] }})</span></td>
                            <td class="px-4 py-3">{{ $r['reopened_tickets'] }}</td>
                            <td class="px-4 py-3 font-bold text-amber-600">{{ $r['avg_rating'] > 0 ? $r['avg_rating'] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="nexus-card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-3"><h2 class="text-sm font-bold text-slate-900">Performa PIC / Coordinator</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                    <tr><th class="px-4 py-3">PIC</th><th class="px-4 py-3">Proyek</th><th class="px-4 py-3">Completion Rate Proyek</th><th class="px-4 py-3">Delayed</th><th class="px-4 py-3">Tiket Diawasi</th><th class="px-4 py-3">SLA</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($picRows as $r)
                        <tr>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $r['pic']->name }}</td>
                            <td class="px-4 py-3">{{ $r['projects_coordinated'] }}</td>
                            <td class="px-4 py-3">{{ $r['project_completion_rate'] }}%</td>
                            <td class="px-4 py-3 {{ $r['delayed_projects'] > 0 ? 'text-rose-600 font-bold' : '' }}">{{ $r['delayed_projects'] }}</td>
                            <td class="px-4 py-3">{{ $r['total_tickets'] }}</td>
                            <td class="px-4 py-3">{{ $r['sla_compliance'] }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
