@extends('layouts.app')
@section('title', 'KPI Organisasi — NEXUS')
@section('header', 'KPI Organisasi')

@section('content')
<div class="space-y-4">
    <div class="flex justify-end">
        <a href="{{ route('admin.performance.reports.csv', ['report' => 'organizations']) }}" class="nexus-btn-secondary !text-xs"><i data-lucide="download" class="h-4 w-4"></i> Export CSV</a>
    </div>
    <div class="nexus-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Organisasi</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Selesai</th>
                        <th class="px-4 py-3">Aktif</th>
                        <th class="px-4 py-3">Completion Rate</th>
                        <th class="px-4 py-3">SLA Compliance</th>
                        <th class="px-4 py-3">Avg Response</th>
                        <th class="px-4 py-3">Avg Resolution</th>
                        <th class="px-4 py-3">Reopen Rate</th>
                        <th class="px-4 py-3">CSAT</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rows as $r)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $r['organization']->name }}</div>
                                <div class="text-slate-500">{{ $r['organization']->type_label }}</div>
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ $r['total_tickets'] }}</td>
                            <td class="px-4 py-3 text-emerald-700 font-semibold">{{ $r['completed_tickets'] }}</td>
                            <td class="px-4 py-3">{{ $r['active_tickets'] }}</td>
                            <td class="px-4 py-3">{{ $r['completion_rate'] }}% <span class="text-slate-400">(n={{ $r['eligible_tickets'] }})</span></td>
                            <td class="px-4 py-3">{{ $r['sla_compliance'] }}% <span class="text-slate-400">(n={{ $r['sla_matured_count'] }})</span></td>
                            <td class="px-4 py-3">{{ $kpiService->formatDuration($r['avg_response_minutes']) }}</td>
                            <td class="px-4 py-3">{{ $kpiService->formatDuration($r['avg_resolution_minutes']) }}</td>
                            <td class="px-4 py-3">{{ $r['reopen_rate'] }}%</td>
                            <td class="px-4 py-3 font-bold text-amber-600">{{ $r['avg_rating'] > 0 ? $r['avg_rating'] . ' (n=' . $r['rating_sample_size'] . ')' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
