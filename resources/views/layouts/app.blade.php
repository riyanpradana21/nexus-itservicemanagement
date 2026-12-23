<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NEXUS Workspace')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen text-slate-800">
    @php
        $user = auth()->user();
        $isAdminNav = $user->isSuperAdmin() || $user->isOrgAdmin() || $user->isDispatcher() || $user->isPic();
        $isExecNav = $user->isSuperAdmin() || $user->isOrgAdmin() || $user->isExecutive();
        $isTechNav = $user->isSuperAdmin() || $user->isOrgAdmin() || $user->isTechnician();
    @endphp
    <div class="flex min-h-screen">
        <!-- Soft Aesthetic Sidebar -->
        <button id="sidebar-backdrop" type="button" aria-label="Tutup menu" class="fixed inset-0 z-20 hidden bg-slate-950/30 backdrop-blur-[2px] lg:hidden"></button>
        <aside id="sidebar" class="no-print fixed inset-y-0 left-0 z-30 flex w-[17rem] -translate-x-full flex-col border-r border-slate-200/80 bg-white/95 shadow-xl shadow-slate-900/5 backdrop-blur-xl transition-transform duration-200 lg:static lg:translate-x-0 lg:shadow-none">
            <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-slate-100 px-5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white shadow-sm shadow-blue-500/25">
                    <i data-lucide="layers" class="h-4.5 w-4.5"></i>
                </span>
                <div class="leading-tight">
                    <div class="text-sm font-extrabold tracking-tight text-slate-900">NEXUS</div>
                    <div class="text-[10px] font-medium tracking-wider text-slate-400">Workspace</div>
                </div>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-[13px]">
                @if($isAdminNav)
                    <div class="px-3 pb-1.5 pt-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Menu Utama</div>
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="layout-dashboard" class="h-4 w-4 {{ request()->routeIs('admin.dashboard') ? 'text-blue-600' : 'text-slate-400' }}"></i> Ringkasan
                    </a>
                    <a href="{{ route('admin.tickets.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('admin.tickets.*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="ticket" class="h-4 w-4 {{ request()->routeIs('admin.tickets.*') ? 'text-blue-600' : 'text-slate-400' }}"></i> Daftar Tiket
                    </a>
                    <a href="{{ route('admin.projects.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('admin.projects.*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="kanban-square" class="h-4 w-4 {{ request()->routeIs('admin.projects.*') ? 'text-blue-600' : 'text-slate-400' }}"></i> Proyek &amp; Kanban
                    </a>

                    <div class="px-3 pb-1.5 pt-5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Kinerja &amp; Laporan</div>
                    <a href="{{ route('admin.performance.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('admin.performance.index') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="gauge" class="h-4 w-4 {{ request()->routeIs('admin.performance.index') ? 'text-blue-600' : 'text-slate-400' }}"></i> Ringkasan Kinerja
                    </a>
                    <a href="{{ route('admin.performance.organizations') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('admin.performance.organizations') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="building-2" class="h-4 w-4 {{ request()->routeIs('admin.performance.organizations') ? 'text-blue-600' : 'text-slate-400' }}"></i> Performa Unit
                    </a>
                    <a href="{{ route('admin.performance.technicians') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('admin.performance.technicians') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="users" class="h-4 w-4 {{ request()->routeIs('admin.performance.technicians') ? 'text-blue-600' : 'text-slate-400' }}"></i> Performa Tim &amp; PIC
                    </a>
                    <a href="{{ route('admin.performance.projects') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('admin.performance.projects') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="folder-kanban" class="h-4 w-4 {{ request()->routeIs('admin.performance.projects') ? 'text-blue-600' : 'text-slate-400' }}"></i> Progres Proyek
                    </a>
                    <a href="{{ route('admin.performance.reports') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('admin.performance.reports') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="file-spreadsheet" class="h-4 w-4 {{ request()->routeIs('admin.performance.reports') ? 'text-blue-600' : 'text-slate-400' }}"></i> Laporan &amp; Export
                    </a>

                    <div class="px-3 pb-1.5 pt-5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Pengaturan</div>
                    <a href="{{ route('admin.organizations.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('admin.organizations.*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="landmark" class="h-4 w-4 {{ request()->routeIs('admin.organizations.*') ? 'text-blue-600' : 'text-slate-400' }}"></i> Unit &amp; Struktur
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="shield-check" class="h-4 w-4 {{ request()->routeIs('admin.users.*') ? 'text-blue-600' : 'text-slate-400' }}"></i> Pengguna &amp; Akses
                    </a>
                @endif

                @if($isTechNav)
                    <div class="px-3 pb-1.5 pt-5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Ruang Tugas</div>
                    <a href="{{ route('technician.dashboard') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('technician.*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="wrench" class="h-4 w-4 {{ request()->routeIs('technician.*') ? 'text-blue-600' : 'text-slate-400' }}"></i> Tugas Saya
                    </a>
                @endif

                @if($isExecNav)
                    <div class="px-3 pb-1.5 pt-5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Monitoring</div>
                    <a href="{{ route('executive.dashboard') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium transition {{ request()->routeIs('executive.*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i data-lucide="bar-chart-3" class="h-4 w-4 {{ request()->routeIs('executive.*') ? 'text-blue-600' : 'text-slate-400' }}"></i> Ringkasan Eksekutif
                    </a>
                @endif

                <div class="px-3 pb-1.5 pt-5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Lainnya</div>
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 font-medium text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                    <i data-lucide="globe" class="h-4 w-4 text-slate-400"></i> Halaman Publik
                </a>
            </nav>

            <div class="border-t border-slate-100 bg-slate-50/60 p-3">
                <div class="flex items-center justify-between gap-2 rounded-2xl bg-slate-50/90 px-3 py-2.5 border border-slate-200/60">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-100 to-indigo-100 text-xs font-bold text-blue-700">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-xs font-semibold text-slate-900">{{ $user->name }}</div>
                            <div class="truncate text-[10px] text-slate-500">{{ $user->primaryRoleName() }}</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-white hover:text-rose-600">
                            <i data-lucide="log-out" class="h-4 w-4"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="no-print sticky top-0 z-10 flex min-h-16 items-center justify-between border-b border-slate-200/70 bg-white/85 px-4 backdrop-blur-xl sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" data-sidebar-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu" class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 shadow-sm transition hover:bg-slate-50 lg:hidden">
                        <i data-lucide="menu" class="h-4 w-4"></i>
                    </button>
                    <div class="min-w-0">
                        <div class="hidden text-[10px] font-semibold uppercase tracking-[0.16em] text-blue-600 sm:block">{{ $user->primaryRoleName() }} · NEXUS</div>
                        <h1 class="truncate text-base font-bold tracking-tight text-slate-900 sm:text-lg">@yield('header', 'Ringkasan')</h1>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden rounded-full bg-slate-100/80 px-3 py-1 text-[11px] font-medium text-slate-500 sm:inline">
                        {{ now('Asia/Makassar')->format('d M Y, H:i') }} WITA
                    </span>
                    <a href="{{ route('public.tickets.create') }}" aria-label="Buat tiket baru" class="nexus-btn-primary !px-3 !py-2 !text-xs sm:!px-3.5">
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i><span class="hidden sm:inline">Buat Tiket</span>
                    </a>
                </div>
            </header>

            <main class="mx-auto w-full max-w-[1680px] flex-1 p-4 sm:p-6 lg:p-7">
                @if(session('success'))
                    <div class="no-print mb-5 flex items-center gap-2.5 rounded-2xl border border-emerald-200/80 bg-emerald-50/90 px-4 py-3 text-sm font-medium text-emerald-700 shadow-xs">
                        <i data-lucide="check-circle-2" class="h-4 w-4 shrink-0"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if($errors->any())
                    <div class="no-print mb-5 rounded-2xl border border-rose-200/80 bg-rose-50/90 px-4 py-3 text-sm text-rose-700">
                        <div class="flex items-center gap-2 font-semibold">
                            <i data-lucide="alert-circle" class="h-4 w-4"></i>
                            <span>Mohon periksa kembali isian berikut:</span>
                        </div>
                        <ul class="mt-1 list-disc pl-5 text-xs space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
