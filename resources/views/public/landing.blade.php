@extends('layouts.public')
@section('title', 'NEXUS — Layanan & Tiket Terpadu')

@section('content')
<!-- Soft Aesthetic Hero -->
<section class="relative overflow-hidden border-b border-slate-200/60 bg-gradient-to-b from-white via-[#f5f8ff] to-[#f7f9fc]">
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -top-24 left-1/2 h-96 w-96 -translate-x-1/2 rounded-full bg-blue-200/35 blur-3xl"></div>
        <div class="absolute top-20 right-10 h-72 w-72 rounded-full bg-indigo-200/30 blur-3xl"></div>
        <div class="absolute bottom-0 left-10 h-64 w-64 rounded-full bg-sky-100/60 blur-3xl"></div>
    </div>

    <div class="relative mx-auto max-w-6xl px-4 py-18 sm:px-6 lg:px-8 lg:py-24">
        <div class="mx-auto max-w-3xl text-center">
            <span class="inline-flex items-center gap-2 rounded-full border border-blue-200/70 bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-blue-700 shadow-xs backdrop-blur">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Pusat Layanan &amp; Pelaporan Terpadu
            </span>
            <h1 class="mt-6 text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl lg:leading-[1.12]">
                Sampaikan Laporan &amp; Pantau Progres Lebih <span class="bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">Mudah dan Transparan</span>
            </h1>
            <p class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-slate-500 sm:text-lg">
                Kirim kendala atau permintaan layanan kapan saja tanpa perlu membuat akun. Dapatkan kode pelacakan pribadi dan ikuti setiap tahap penyelesaian secara langsung.
            </p>
            <div class="mt-9 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('public.tickets.create') }}" class="nexus-btn-primary !px-6 !py-3 !text-sm">
                    <i data-lucide="send" class="h-4 w-4"></i> Buat Tiket Baru
                </a>
                <a href="{{ route('public.track') }}" class="nexus-btn-secondary !px-6 !py-3 !text-sm">
                    <i data-lucide="search" class="h-4 w-4"></i> Lacak Status Tiket
                </a>
            </div>
        </div>

        <!-- Soft Stats Bar -->
        <div class="mx-auto mt-14 grid max-w-4xl grid-cols-2 gap-3.5 sm:grid-cols-4">
            <div class="rounded-2xl border border-white bg-white/80 p-5 text-center shadow-[0_4px_20px_-8px_rgba(15,23,42,0.08)] backdrop-blur">
                <div class="text-2xl font-extrabold text-slate-900">{{ number_format($stats['organizations']) }}</div>
                <div class="mt-1 text-xs font-medium text-slate-500">Unit Terhubung</div>
            </div>
            <div class="rounded-2xl border border-white bg-white/80 p-5 text-center shadow-[0_4px_20px_-8px_rgba(15,23,42,0.08)] backdrop-blur">
                <div class="text-2xl font-extrabold text-slate-900">{{ number_format($stats['total_tickets']) }}</div>
                <div class="mt-1 text-xs font-medium text-slate-500">Total Tiket</div>
            </div>
            <div class="rounded-2xl border border-white bg-white/80 p-5 text-center shadow-[0_4px_20px_-8px_rgba(15,23,42,0.08)] backdrop-blur">
                <div class="text-2xl font-extrabold text-emerald-600">{{ number_format($stats['completed_tickets']) }}</div>
                <div class="mt-1 text-xs font-medium text-slate-500">Terselesaikan</div>
            </div>
            <div class="rounded-2xl border border-white bg-white/80 p-5 text-center shadow-[0_4px_20px_-8px_rgba(15,23,42,0.08)] backdrop-blur">
                <div class="text-2xl font-extrabold text-amber-500">{{ $stats['avg_rating'] > 0 ? $stats['avg_rating'] . ' / 5' : '—' }}</div>
                <div class="mt-1 text-xs font-medium text-slate-500">Penilaian Layanan</div>
            </div>
        </div>
    </div>
</section>

<!-- Services -->
<section id="layanan" class="mx-auto max-w-6xl px-4 py-18 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-2xl text-center">
        <span class="text-xs font-semibold uppercase tracking-widest text-blue-600">Layanan Kami</span>
        <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Satu Platform untuk Berbagai Kebutuhan</h2>
        <p class="mt-2.5 text-sm leading-relaxed text-slate-500">Pilih kategori yang sesuai dan tim kami akan langsung menindaklanjuti sesuai prioritas.</p>
    </div>

    <div class="mt-10 grid gap-5 md:grid-cols-3">
        <div class="nexus-card p-6 transition hover:-translate-y-0.5 hover:shadow-[0_12px_28px_-12px_rgba(15,23,42,0.12)]">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-rose-50 text-rose-500">
                <i data-lucide="alert-circle" class="h-5 w-5"></i>
            </span>
            <h3 class="mt-5 text-base font-bold text-slate-900">Laporan Kendala</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-500">Sampaikan gangguan atau kerusakan yang menghambat aktivitas agar segera ditangani dengan cepat.</p>
        </div>
        <div class="nexus-card p-6 transition hover:-translate-y-0.5 hover:shadow-[0_12px_28px_-12px_rgba(15,23,42,0.12)]">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                <i data-lucide="sparkles" class="h-5 w-5"></i>
            </span>
            <h3 class="mt-5 text-base font-bold text-slate-900">Permintaan Layanan</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-500">Ajukan kebutuhan baru seperti akses, pemasangan, perubahan data, atau dukungan teknis lainnya.</p>
        </div>
        <div class="nexus-card p-6 transition hover:-translate-y-0.5 hover:shadow-[0_12px_28px_-12px_rgba(15,23,42,0.12)]">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                <i data-lucide="line-chart" class="h-5 w-5"></i>
            </span>
            <h3 class="mt-5 text-base font-bold text-slate-900">Pantau &amp; Evaluasi</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-500">Lihat riwayat penanganan, estimasi waktu, dan berikan penilaian langsung setelah tiket selesai.</p>
        </div>
    </div>
</section>

<!-- Process -->
<section id="proses" class="border-y border-slate-200/60 bg-white py-18">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <span class="text-xs font-semibold uppercase tracking-widest text-blue-600">Cara Kerja</span>
            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Empat Langkah Sederhana</h2>
        </div>

        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([
                ['01', 'Kirim Tiket', 'Isi formulir singkat, tambahkan lokasi peta bila perlu, dan lampirkan foto pendukung.', 'send', 'bg-sky-50 text-sky-600'],
                ['02', 'Ditinjau Tim', 'Laporan diverifikasi, diberi prioritas, dan diteruskan ke petugas yang tepat.', 'check-check', 'bg-indigo-50 text-indigo-600'],
                ['03', 'Proses Pengerjaan', 'Pantau progres dan dokumentasi yang diperbarui selama penanganan berlangsung.', 'wrench', 'bg-amber-50 text-amber-600'],
                ['04', 'Konfirmasi & Nilai', 'Setujui hasil atau beri masukan dalam 24 jam, lalu berikan rating layanan.', 'star', 'bg-emerald-50 text-emerald-600'],
            ] as $step)
                <div class="rounded-2xl border border-slate-200/70 bg-slate-50/60 p-5 transition hover:bg-white hover:shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $step[4] }}">
                            <i data-lucide="{{ $step[3] }}" class="h-4.5 w-4.5"></i>
                        </span>
                        <span class="text-xs font-bold tracking-widest text-slate-300">{{ $step[0] }}</span>
                    </div>
                    <h3 class="mt-4 text-base font-bold text-slate-900">{{ $step[1] }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-500">{{ $step[2] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Target Response / SLA -->
<section id="sla" class="mx-auto max-w-6xl px-4 py-18 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="max-w-xl">
            <span class="text-xs font-semibold uppercase tracking-widest text-blue-600">Komitmen Layanan</span>
            <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Estimasi Waktu Penanganan</h2>
            <p class="mt-2 text-sm text-slate-500">Setiap tingkat prioritas memiliki target respons awal dan target penyelesaian yang terukur.</p>
        </div>
        <a href="{{ route('public.tickets.create') }}" class="nexus-btn-soft !text-xs">
            Ajukan Tiket <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
        </a>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([
            ['Kritis', '15 menit', '2 jam', 'bg-rose-50/70 text-rose-600 border-rose-200/70', 'Gangguan mendesak berdampak luas'],
            ['Tinggi', '30 menit', '4 jam', 'bg-orange-50/70 text-orange-600 border-orange-200/70', 'Kendala penting butuh penanganan cepat'],
            ['Sedang', '1 jam', '8 jam', 'bg-blue-50/70 text-blue-600 border-blue-200/70', 'Permintaan & kendala harian standar'],
            ['Rendah', '2 jam', '24 jam', 'bg-slate-100/80 text-slate-600 border-slate-200/80', 'Permintaan terjadwal & minor'],
        ] as $sla)
            <div class="nexus-card p-5 flex flex-col justify-between">
                <div>
                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $sla[3] }}">{{ $sla[0] }}</span>
                    <p class="mt-2.5 text-xs text-slate-400">{{ $sla[4] }}</p>
                </div>
                <div class="mt-5 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4">
                    <div>
                        <div class="text-[11px] text-slate-400">Respons Awal</div>
                        <div class="mt-0.5 text-sm font-bold text-slate-900">{{ $sla[1] }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Penyelesaian</div>
                        <div class="mt-0.5 text-sm font-bold text-slate-900">{{ $sla[2] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endsection
