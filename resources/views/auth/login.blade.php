@extends('layouts.public')
@section('title', 'Masuk — NEXUS')

@section('content')
<div class="relative flex min-h-[72vh] items-center justify-center px-4 py-12 sm:px-6">
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute left-1/4 top-12 h-80 w-80 rounded-full bg-blue-200/35 blur-3xl"></div>
        <div class="absolute bottom-8 right-1/4 h-60 w-60 rounded-full bg-indigo-200/30 blur-3xl"></div>
    </div>

    <div class="relative grid w-full max-w-5xl overflow-hidden rounded-[1.75rem] border border-slate-200/80 bg-white shadow-[0_24px_70px_-30px_rgba(15,23,42,0.3)] md:grid-cols-[0.9fr_1.1fr]">
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-blue-950 p-10 text-white md:flex">
            <div class="pointer-events-none absolute -right-20 -top-20 h-72 w-72 rounded-full border border-white/10"></div>
            <div class="pointer-events-none absolute -right-8 -top-8 h-48 w-48 rounded-full border border-white/10"></div>
            <div class="relative">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/15">
                        <i data-lucide="layers" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <div class="text-sm font-extrabold tracking-wide">NEXUS</div>
                        <div class="text-[10px] font-medium uppercase tracking-[0.18em] text-blue-200/70">Workspace</div>
                    </div>
                </div>
                <p class="mt-16 text-xs font-semibold uppercase tracking-[0.2em] text-blue-200">Portal Layanan Terpadu</p>
                <h2 class="mt-4 max-w-sm text-3xl font-bold leading-tight tracking-tight">Semua pekerjaan, dalam satu ruang.</h2>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-300">Kelola tiket, pantau kinerja, dan koordinasikan tim melalui workspace NEXUS.</p>
            </div>
            <div class="relative space-y-3 text-xs text-slate-300">
                <div class="flex items-center gap-2.5"><i data-lucide="shield-check" class="h-4 w-4 text-emerald-300"></i> Akses berbasis peran</div>
                <div class="flex items-center gap-2.5"><i data-lucide="activity" class="h-4 w-4 text-blue-300"></i> Progres layanan terpantau</div>
            </div>
        </aside>

        <div class="p-7 sm:p-10">
            <div class="md:hidden">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-600/20">
                    <i data-lucide="layers" class="h-5 w-5"></i>
                </span>
            </div>
            <div class="mt-5 md:mt-2">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-600">Portal Tim NEXUS</p>
                <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">Selamat datang kembali</h1>
                <p class="mt-2 text-sm text-slate-500">Masuk untuk melanjutkan pekerjaan Anda.</p>
            </div>

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-7 space-y-5">
                @csrf
                <div>
                    <label for="email" class="nexus-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="nexus-input" placeholder="nama@email.com">
                </div>
                <div>
                    <label for="password" class="nexus-label">Kata Sandi</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password" class="nexus-input" placeholder="Masukkan kata sandi">
                </div>
                @if($errors->any())
                    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                        {{ $errors->first() }}
                    </div>
                @endif
                <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500/30">
                    Ingat sesi saya
                </label>
                <button type="submit" class="nexus-btn-primary mt-1 w-full !py-3">
                    <i data-lucide="log-in" class="h-4 w-4"></i> Masuk ke Workspace
                </button>
            </form>

            <div class="mt-7 border-t border-slate-100 pt-5 text-center text-xs leading-relaxed text-slate-500">
                Ingin mengirim atau memantau tiket tanpa akun?
                <a href="{{ route('public.tickets.create') }}" class="font-semibold text-blue-700 hover:text-blue-800 hover:underline">Buat tiket</a>
            </div>
        </div>
    </div>
</div>
@endsection
