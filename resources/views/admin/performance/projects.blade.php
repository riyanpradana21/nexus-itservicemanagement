@extends('layouts.app')
@section('title', 'KPI Proyek — NEXUS')
@section('header', 'KPI Proyek')

@section('content')
<div class="nexus-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 text-left font-semibold uppercase text-slate-500">
                <tr><th class="px-4 py-3">Proyek</th><th class="px-4 py-3">Organisasi</th><th class="px-4 py-3">PIC</th><th class="px-4 py-3">Total</th><th class="px-4 py-3">Selesai</th><th class="px-4 py-3">Blocked</th><th class="px-4 py-3">Overdue</th><th class="px-4 py-3">Progress</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($projects as $item)
                    @php $p = $item['project']; $pr = $item['progress']; @endphp
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.projects.show', $p) }}" class="font-bold text-blue-700 hover:underline">{{ $p->name }}</a><div class="font-mono text-[10px] text-slate-400">{{ $p->code }}</div></td>
                        <td class="px-4 py-3">{{ $p->organization->name }}</td>
                        <td class="px-4 py-3">{{ $p->pic?->name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $pr['total_tickets'] }}</td>
                        <td class="px-4 py-3 text-emerald-700 font-semibold">{{ $pr['completed_tickets'] }}</td>
                        <td class="px-4 py-3 text-rose-600">{{ $pr['blocked_tickets'] }}</td>
                        <td class="px-4 py-3 text-orange-600">{{ $pr['overdue_tickets'] }}</td>
                        <td class="px-4 py-3 font-extrabold">{{ $pr['progress_percent'] }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
