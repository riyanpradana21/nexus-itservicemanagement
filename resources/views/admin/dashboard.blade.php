@extends('layouts.app')
@section('title', 'Admin Dashboard — NEXUS')
@section('header', 'Dashboard Operasional')

@section('content')
<div class="space-y-6">
    <!-- KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="nexus-card p-5">
            <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-wide text-slate-500">
                Total Tiket <i data-lucide="ticket" class="h-4 w-4 text-blue-600"></i>
            </div>
            <div class="mt-2 text-3xl font-extrabold text-slate-900">{{ number_format($summary['total_tickets']) }}</div>
            <div class="mt-1 text-xs text-slate-500">Aktif: {{ $summary['active_tickets'] }} &middot; Selesai: {{ $summary['completed_tickets'] }}</div>
        </div>
        <div class="nexus-card p-5">
            <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-wide text-slate-500">
                Completion Rate <i data-lucide="check-circle-2" class="h-4 w-4 text-emerald-600"></i>
            </div>
            <div class="mt-2 text-3xl font-extrabold text-emerald-600">{{ $summary['completion_rate'] }}%</div>
            <div class="mt-1 text-xs text-slate-500">Sampel: {{ $summary['eligible_tickets'] }} tiket eligible</div>
        </div>
        <div class="nexus-card p-5">
            <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-wide text-slate-500">
                SLA Compliance <i data-lucide="shield-check" class="h-4 w-4 text-indigo-600"></i>
            </div>
            <div class="mt-2 text-3xl font-extrabold text-indigo-600">{{ $summary['sla_compliance'] }}%</div>
            <div class="mt-1 text-xs text-slate-500">{{ $summary['sla_met_count'] }} / {{ $summary['sla_matured_count'] }} SLA jatuh tempo</div>
        </div>
        <div class="nexus-card p-5">
            <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-wide text-slate-500">
                Pending Verifikasi <i data-lucide="clock" class="h-4 w-4 text-amber-600"></i>
            </div>
            <div class="mt-2 text-3xl font-extrabold text-amber-600">{{ $adminMetrics['pending_verification'] }}</div>
            <div class="mt-1 text-xs text-slate-500">Terverifikasi: {{ $adminMetrics['tickets_verified'] }}</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Chart -->
        <div class="nexus-card p-5 lg:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Distribusi Status Tiket</h2>
                <a href="{{ route('admin.tickets.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat semua</a>
            </div>
            <div class="mt-4 h-64">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Notifications -->
        <div class="nexus-card p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Notifikasi Terbaru</h2>
                @if($unreadNotifications->isNotEmpty())
                    <form method="POST" action="{{ route('admin.notifications.read') }}">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-blue-600 hover:underline">Tandai dibaca</button>
                    </form>
                @endif
            </div>
            <div class="mt-4 space-y-3">
                @forelse($unreadNotifications as $n)
                    <a href="{{ $n->data['url'] ?? '#' }}" class="block rounded-lg border border-slate-200 p-3 hover:bg-slate-50">
                        <div class="text-xs font-bold text-slate-900">{{ $n->data['title'] ?? 'Notifikasi' }}</div>
                        <div class="mt-0.5 text-xs text-slate-600">{{ $n->data['message'] ?? '' }}</div>
                        <div class="mt-1 text-[10px] text-slate-400">{{ $n->created_at->diffForHumans() }}</div>
                    </a>
                @empty
                    <p class="py-6 text-center text-xs text-slate-500">Tidak ada notifikasi baru.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Recent Tickets -->
    <div class="nexus-card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-bold text-slate-900">Tiket Terbaru</h2>
            <a href="{{ route('admin.tickets.index') }}" class="nexus-btn-secondary !px-3 !py-1.5 !text-xs">Kelola Tiket</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">No. Tiket</th>
                        <th class="px-4 py-3">Judul & Organisasi</th>
                        <th class="px-4 py-3">Prioritas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Teknisi</th>
                        <th class="px-4 py-3">SLA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentTickets as $t)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-blue-700">
                                <a href="{{ route('admin.tickets.show', $t) }}" class="hover:underline">{{ $t->ticket_number }}</a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $t->title }}</div>
                                <div class="text-xs text-slate-500">{{ $t->organization->name }}</div>
                            </td>
                            <td class="px-4 py-3"><span class="nexus-badge {{ $t->priority_badge_class }}">{{ $t->priority }}</span></td>
                            <td class="px-4 py-3"><span class="nexus-badge {{ $t->status_badge_class }}">{{ $t->status }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $t->technician?->name ?? 'Belum ditugaskan' }}</td>
                            <td class="px-4 py-3 text-xs font-semibold {{ ($t->slaRecord?->sla_status ?? '') === 'BREACHED' ? 'text-rose-600' : 'text-slate-600' }}">
                                {{ $t->slaRecord?->sla_status ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada tiket.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Active Projects -->
    <div class="nexus-card p-5">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Proyek Aktif</h2>
            <a href="{{ route('admin.projects.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat semua proyek</a>
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse($activeProjects as $p)
                @php $prog = $p->calculateProgress(); @endphp
                <a href="{{ route('admin.projects.show', $p) }}" class="block rounded-xl border border-slate-200 p-4 hover:border-blue-300 transition">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono font-semibold text-slate-500">{{ $p->code }}</span>
                        <span class="nexus-badge bg-blue-50 text-blue-700 ring-blue-200">{{ $p->status }}</span>
                    </div>
                    <div class="mt-2 font-bold text-slate-900">{{ $p->name }}</div>
                    <div class="text-xs text-slate-500">{{ $p->organization->name }}</div>
                    <div class="mt-3 flex items-center justify-between text-xs">
                        <span class="text-slate-600">{{ $prog['completed_tickets'] }} / {{ $prog['total_tickets'] }} tiket</span>
                        <span class="font-bold text-slate-900">{{ $prog['progress_percent'] }}%</span>
                    </div>
                    <div class="mt-1.5 h-2 w-full rounded-full bg-slate-100">
                        <div class="h-2 rounded-full bg-blue-600" style="width: {{ $prog['progress_percent'] }}%"></div>
                    </div>
                </a>
            @empty
                <p class="text-sm text-slate-500">Belum ada proyek aktif.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('statusChart');
    if (!ctx || !window.Chart) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['OPEN', 'IN_PROGRESS', 'IN_REVIEW', 'DONE'],
            datasets: [{
                label: 'Jumlah Tiket',
                data: [{{ $statusCounts['OPEN'] }}, {{ $statusCounts['IN_PROGRESS'] }}, {{ $statusCounts['IN_REVIEW'] }}, {{ $statusCounts['DONE'] }}],
                backgroundColor: ['#0ea5e9', '#f59e0b', '#6366f1', '#10b981'],
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
});
</script>
@endpush
