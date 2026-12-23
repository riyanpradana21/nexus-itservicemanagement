<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NEXUS — Layanan & Tiket Terpadu')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-[#f7f9fc] text-slate-800">
    <header class="sticky top-0 z-40 border-b border-slate-200/60 bg-white/80 backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
            <a href="{{ route('landing') }}" class="flex items-center gap-2.5 group">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white shadow-sm shadow-blue-500/25 transition group-hover:scale-105">
                    <i data-lucide="layers" class="h-4.5 w-4.5"></i>
                </span>
                <div class="leading-tight">
                    <div class="text-sm font-extrabold tracking-tight text-slate-900">NEXUS</div>
                    <div class="text-[10px] font-medium tracking-wider text-slate-400">Helpdesk &amp; Services</div>
                </div>
            </a>

            <nav class="hidden items-center gap-7 text-[13px] font-medium text-slate-500 md:flex">
                <a href="{{ route('landing') }}#layanan" class="transition hover:text-slate-900">Layanan</a>
                <a href="{{ route('landing') }}#proses" class="transition hover:text-slate-900">Cara Kerja</a>
                <a href="{{ route('landing') }}#sla" class="transition hover:text-slate-900">Target Respons</a>
                <a href="{{ route('public.track') }}" class="transition hover:text-slate-900">Lacak Tiket</a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('public.tickets.create') }}" class="nexus-btn-primary !px-3.5 !py-2 !text-xs">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                    <span>Buat Tiket</span>
                </a>
                @auth
                    <a href="{{ auth()->user()->defaultDashboardRoute() }}" class="nexus-btn-secondary !px-3.5 !py-2 !text-xs">
                        <span>Dashboard</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="nexus-btn-secondary !px-3.5 !py-2 !text-xs">
                        <span>Masuk</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if(session('success'))
            <div class="mx-auto mt-5 max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-2.5 rounded-2xl border border-emerald-200/80 bg-emerald-50/90 px-4 py-3 text-sm font-medium text-emerald-700 shadow-xs">
                    <i data-lucide="check-circle-2" class="h-4 w-4 shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="mt-20 border-t border-slate-200/70 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-10 md:grid-cols-4">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white">
                            <i data-lucide="layers" class="h-4 w-4"></i>
                        </span>
                        <span class="text-base font-extrabold tracking-tight text-slate-900">NEXUS</span>
                    </div>
                    <p class="mt-3 max-w-sm text-sm leading-relaxed text-slate-500">
                        Satu tempat sederhana untuk menyampaikan laporan, mengajukan permintaan, dan memantau progres penyelesaian dengan transparan.
                    </p>
                </div>
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Navigasi</h4>
                    <ul class="mt-3 space-y-2.5 text-sm text-slate-600">
                        <li><a href="{{ route('public.tickets.create') }}" class="transition hover:text-blue-600">Buat Tiket</a></li>
                        <li><a href="{{ route('public.track') }}" class="transition hover:text-blue-600">Lacak Tiket</a></li>
                        <li><a href="{{ route('login') }}" class="transition hover:text-blue-600">Portal Tim</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Bantuan</h4>
                    <ul class="mt-3 space-y-2.5 text-sm text-slate-600">
                        <li class="flex items-center gap-2"><i data-lucide="mail" class="h-4 w-4 text-slate-400"></i> helpdesk@nexus.local</li>
                        <li class="flex items-center gap-2"><i data-lucide="clock" class="h-4 w-4 text-slate-400"></i> Waktu WITA (Asia/Makassar)</li>
                    </ul>
                </div>
            </div>
            <div class="mt-10 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-6 text-xs text-slate-400">
                <span>&copy; {{ date('Y') }} NEXUS. Semua hak dilindungi.</span>
                <span>Cepat &bull; Transparan &bull; Terintegrasi</span>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
