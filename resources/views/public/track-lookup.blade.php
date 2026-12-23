@extends('layouts.public')
@section('title', 'Lacak Tiket — NEXUS')

@section('content')
<div class="relative mx-auto max-w-lg px-4 py-16 sm:px-6">
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute top-10 left-1/2 h-64 w-64 -translate-x-1/2 rounded-full bg-blue-200/30 blur-3xl"></div>
    </div>
    <div class="nexus-card relative p-8 sm:p-9">
        <div class="text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                <i data-lucide="search" class="h-6 w-6"></i>
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900">Lacak Status Tiket</h1>
            <p class="mt-1.5 text-sm text-slate-500">Masukkan kode pelacakan pribadi yang Anda terima setelah mengirim tiket.</p>
        </div>

        <form method="POST" action="{{ route('public.track.lookup') }}" class="mt-7 space-y-4">
            @csrf
            <div>
                <label class="nexus-label">Kode Pelacakan (Tracking Token)</label>
                <input type="text" name="token" value="{{ old('token') }}" required class="nexus-input font-mono text-xs" placeholder="Tempel kode pelacakan Anda di sini...">
                @error('token')
                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="nexus-btn-primary w-full !py-3">
                <i data-lucide="arrow-right" class="h-4 w-4"></i> Lihat Progres Tiket
            </button>
        </form>
        <p class="mt-5 text-center text-xs leading-relaxed text-slate-400">
            Demi privasi Anda, detail tiket hanya dapat dibuka dengan kode pelacakan pribadi.
        </p>
    </div>
</div>
@endsection
