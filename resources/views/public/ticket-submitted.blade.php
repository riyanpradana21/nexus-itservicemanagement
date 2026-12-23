@extends('layouts.public')
@section('title', 'Tiket Terkirim — NEXUS')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-12 sm:px-6">
    <div class="nexus-card p-8 sm:p-9 text-center">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
            <i data-lucide="check-circle-2" class="h-8 w-8"></i>
        </span>
        <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-slate-900">Tiket Berhasil Terkirim</h1>
        <p class="mt-1.5 text-sm text-slate-500">Simpan nomor tiket dan kode pelacakan di bawah untuk memantau perkembangan laporan Anda.</p>

        <div class="mt-7 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-5 text-left space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Nomor Tiket</div>
                    <div class="mt-0.5 text-xl font-extrabold text-slate-900 font-mono">{{ $ticket->ticket_number }}</div>
                </div>
                <span class="nexus-badge {{ $ticket->status_badge_class }}">{{ $ticket->status }}</span>
            </div>
            <div class="border-t border-slate-200/70 pt-3">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Tujuan Layanan</div>
                <div class="mt-0.5 text-sm font-semibold text-slate-800">{{ $ticket->organization->name }}</div>
            </div>
            <div class="border-t border-slate-200/70 pt-3">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Kode Pelacakan Pribadi</div>
                <div class="mt-1.5 break-all rounded-xl border border-blue-200/80 bg-blue-50/70 p-3 font-mono text-xs font-semibold text-blue-800">{{ $trackingToken }}</div>
            </div>
        </div>

        <div class="mt-4 rounded-xl border border-amber-200/70 bg-amber-50/70 px-4 py-3 text-left text-xs text-amber-800">
            <strong>Catatan:</strong> Simpan kode ini dengan baik karena hanya ditampilkan sekali demi menjaga privasi laporan Anda.
        </div>

        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="{{ $trackingUrl }}" class="nexus-btn-primary !px-6">
                <i data-lucide="external-link" class="h-4 w-4"></i> Pantau Tiket Sekarang
            </a>
            <a href="{{ route('public.tickets.create') }}" class="nexus-btn-secondary">Buat Tiket Lain</a>
        </div>
    </div>
</div>
@endsection
