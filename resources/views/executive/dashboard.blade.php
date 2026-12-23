@extends('layouts.app')
@section('title', 'Executive Dashboard — NEXUS')
@section('header', 'Executive Dashboard (Read-Only)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <span class="nexus-badge bg-slate-100 text-slate-700 ring-slate-300">Mode Monitoring Pimpinan (Read-Only)</span>
        <form method="GET" class="flex gap-2">
            <select name="period" class="nexus-input !py-1.5 !w-auto">
                <option value="all" @selected($period === 'all')>Semua Waktu</option>
                <option value="today" @selected($period === 'today')>Hari Ini</option>
                <option value="this_week" @selected($period === 'this_week')>Minggu Ini</option>
                <option value="this_month" @selected($period === 'this_month')>Bulan Ini</option>
                <option value="this_year" @selected($period === 'this_year')>Tahun Ini</option>
            </select>
            <button type="submit" class="nexus-btn-secondary !py-1.5 !text-xs">Terapkan</button>
        </form>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="nexus-card p-5">
            <div class="text-xs font-semibold uppercase text-slate-500">Total Tiket</div>
            <div class="mt-1 text-3xl font-extrabold text-slate-900">{{ $summary['total_tickets'] }}</div>
            <div class="text-xs text-slate-500">Completion Rate: {{ $summary['completion_rate'] }}%</div>
        </div>
        <div class="nexus-card p-5">
            <div class="text-xs font-semibold uppercase text-slate-500">SLA Compliance</div>
            <div class="mt-1 text-3xl font-extrabold text-indigo-600">{{ $summary['sla_compliance'] }}%</div>
            <div class="text-xs text-slate-500">{{ $summary['sla_met_count'] }} / {{ $summary['sla_matured_count'] }} jatuh tempo</div>
        </div>
        <div class="nexus-card p-5">
            <div class="text-xs font-semibold uppercase text-slate-500">Proyek</div>
            <div class="mt-1 text-3xl font-extrabold text-blue-700">{{ $projectStats['active'] }} <span class="text-sm font-medium text-slate-500">Aktif</span></div>
            <div class="text-xs text-slate-500">Selesai: {{ $projectStats['completed'] }} &middot; Delayed: <span class="text-rose-600 font-semibold">{{ $projectStats['delayed'] }}</span></div>
        </div>
        <div class="nexus-card p-5">
            <div class="text-xs font-semibold uppercase text-slate-500">Customer Satisfaction</div>
            <div class="mt-1 text-3xl font-extrabold text-amber-500">{{ $summary['avg_rating'] > 0 ? $summary['avg_rating'] . ' / 5' : '—' }}</div>
            <div class="text-xs text-slate-500">Sampel: {{ $summary['rating_sample_size'] }} rating</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="nexus-card p-5">
            <h2 class="text-sm font-bold text-slate-900">Perbandingan Performa Organisasi</h2>
            <div class="mt-4 h-64"><canvas id="orgCompareChart"></canvas></div>
        </div>
        <div class="nexus-card p-5">
            <h2 class="text-sm font-bold text-slate-900">Tiket Kritis Aktif</h2>
            <ul class="mt-4 space-y-2.5 text-xs">
                @forelse($criticalTickets as $t)
                    <li class="rounded-lg border border-rose-200 bg-rose-50/50 p-3">
                        <div class="flex justify-between font-bold text-rose-800">
                            <span class="font-mono">{{ $t->ticket_number }}</span>
                            <span>{{ $t->status }}</span>
                        </div>
                        <div class="mt-1 font-semibold text-slate-900">{{ $t->title }}</div>
                        <div class="text-slate-600">{{ $t->organization->name }} &middot; Teknisi: {{ $t->technician?->name ?? 'Belum ditugaskan' }}</div>
                    </li>
                @empty
                    <li class="py-8 text-center text-slate-500">Tidak ada tiket kritis yang belum selesai.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="nexus-card p-5">
        <h2 class="text-sm font-bold text-slate-900">Progres Proyek Strategis</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($projectProgressItems as $item)
                @php $p = $item['project']; $pr = $item['progress']; @endphp
                <div class="rounded-lg border border-slate-200 p-4">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono text-slate-500">{{ $p->code }}</span>
                        <span class="font-bold {{ $p->isDelayed() ? 'text-rose-600' : 'text-blue-700' }}">{{ $pr['progress_percent'] }}%</span>
                    </div>
                    <div class="mt-1 font-bold text-slate-900">{{ $p->name }}</div>
                    <div class="text-xs text-slate-500">{{ $p->organization->name }}</div>
                    <div class="mt-2 h-2 w-full rounded-full bg-slate-100">
                        <div class="h-2 rounded-full {{ $p->isDelayed() ? 'bg-rose-500' : 'bg-blue-600' }}" style="width: {{ $pr['progress_percent'] }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('orgCompareChart');
    if (!ctx || !window.Chart) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($orgLeaderboard->pluck('organization.code')->values()),
            datasets: [
                {
                    label: 'Completion Rate (%)',
                    data: @json($orgLeaderboard->pluck('completion_rate')->values()),
                    backgroundColor: '#10b981',
                    borderRadius: 5,
                },
                {
                    label: 'SLA Compliance (%)',
                    data: @json($orgLeaderboard->pluck('sla_compliance')->values()),
                    backgroundColor: '#3b82f6',
                    borderRadius: 5,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, max: 100 } }
        }
    });
});
</script>
@endpush
