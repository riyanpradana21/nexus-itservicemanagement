@extends('layouts.public')
@section('title', 'Tracking ' . $ticket->ticket_number . ' — NEXUS')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 space-y-6">
    <div class="nexus-card p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-sm font-bold text-slate-500">{{ $ticket->ticket_number }}</span>
                    <span class="nexus-badge {{ $ticket->status_badge_class }}">{{ $ticket->status }}</span>
                    <span class="nexus-badge {{ $ticket->priority_badge_class }}">{{ $ticket->priority }}</span>
                </div>
                <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ $ticket->title }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $ticket->organization->name }} @if($ticket->unit) &middot; {{ $ticket->unit->name }} @endif &middot; {{ $ticket->location }}</p>
            </div>
            <div class="text-right text-xs text-slate-500">
                <div>Dibuat: {{ $ticket->created_at->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA</div>
                @if($ticket->completed_at)
                    <div class="mt-1 font-semibold text-emerald-700">Selesai: {{ $ticket->completed_at->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA</div>
                    <div class="text-[11px] text-slate-400">Sumber: {{ $ticket->completion_source }}</div>
                @endif
            </div>
        </div>
        <p class="mt-4 text-sm text-slate-700 whitespace-pre-line">{{ $ticket->description }}</p>
        @if($ticket->latitude !== null && $ticket->longitude !== null)
            <div class="mt-5">
                <x-ticket-map :ticket="$ticket" height="250px" />
            </div>
        @endif
    </div>

    <!-- Ticket Performance & Transparency -->
    <div class="nexus-card p-6">
        <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
            <i data-lucide="gauge" class="h-5 w-5 text-blue-600"></i> Ticket Performance & SLA
        </h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-xs text-slate-500">First Response Time</div>
                <div class="mt-1 text-lg font-bold text-slate-900">{{ $responseDuration ?? 'Menunggu' }}</div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-xs text-slate-500">Resolution Time</div>
                <div class="mt-1 text-lg font-bold text-slate-900">{{ $resolutionDuration ?? 'Dalam Proses' }}</div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-xs text-slate-500">Target SLA</div>
                <div class="mt-1 text-sm font-bold text-slate-900">
                    {{ $ticket->slaRecord ? $kpiService->formatDuration($ticket->slaRecord->resolution_target_minutes) : '-' }}
                </div>
                <div class="text-[11px] text-slate-500">
                    Due: {{ $ticket->due_at?->timezone('Asia/Makassar')->format('d M Y H:i') ?? '-' }}
                </div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                <div class="text-xs text-slate-500">Status SLA</div>
                @php $slaStatus = $ticket->slaRecord?->sla_status ?? 'ON_TRACK'; @endphp
                <div class="mt-1 text-sm font-extrabold {{ $slaStatus === 'BREACHED' ? 'text-rose-600' : ($slaStatus === 'MET' ? 'text-emerald-600' : 'text-blue-600') }}">
                    {{ $slaStatus }}
                </div>
            </div>
        </div>
        <div class="mt-4 grid gap-3 text-xs text-slate-600 sm:grid-cols-3">
            <div><span class="font-semibold text-slate-800">Departemen / Unit:</span> {{ $ticket->unit?->name ?? '-' }}</div>
            <div><span class="font-semibold text-slate-800">PIC:</span> {{ $ticket->pic?->name ?? '-' }}</div>
            <div><span class="font-semibold text-slate-800">Teknisi:</span> {{ $ticket->technician?->name ?? '-' }}</div>
        </div>
    </div>

    <!-- Reporter Review Actions when IN_REVIEW -->
    @if($ticket->status === 'IN_REVIEW')
        <div class="nexus-card border-indigo-200 bg-indigo-50/40 p-6">
            <h2 class="text-base font-bold text-indigo-900">Konfirmasi Penyelesaian</h2>
            <p class="mt-1 text-sm text-indigo-800">
                Petugas telah mengajukan penyelesaian. Mohon konfirmasi sebelum
                <strong>{{ $ticket->review_deadline_at?->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA</strong>
                (otomatis selesai setelah 24 jam tanpa keberatan).
            </p>
            @if($ticket->completion_notes)
                <div class="mt-3 rounded-lg bg-white p-3 text-sm text-slate-700 border border-indigo-100">
                    <strong>Catatan Penyelesaian:</strong> {{ $ticket->completion_notes }}
                </div>
            @endif
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <form method="POST" action="{{ route('public.track.approve', $token) }}" class="space-y-3 rounded-lg bg-white p-4 border border-emerald-200">
                    @csrf
                    <div class="text-sm font-bold text-emerald-800">Setujui Penyelesaian</div>
                    <textarea name="notes" rows="2" class="nexus-input" placeholder="Catatan tambahan (opsional)"></textarea>
                    <button type="submit" class="nexus-btn-primary !bg-emerald-600 hover:!bg-emerald-700 w-full">Setujui & Tutup Tiket</button>
                </form>
                <form method="POST" action="{{ route('public.track.object', $token) }}" class="space-y-3 rounded-lg bg-white p-4 border border-rose-200">
                    @csrf
                    <div class="text-sm font-bold text-rose-800">Ajukan Keberatan</div>
                    <textarea name="reason" rows="2" required class="nexus-input" placeholder="Jelaskan mengapa pekerjaan belum selesai..."></textarea>
                    <button type="submit" class="nexus-btn-danger w-full">Ajukan Keberatan (Kembalikan ke Proses)</button>
                </form>
            </div>
        </div>
    @endif

    <!-- Customer Satisfaction Rating after DONE -->
    @if($ticket->status === 'DONE')
        <div class="nexus-card p-6">
            <h2 class="text-base font-bold text-slate-900">Kepuasan Layanan (Customer Satisfaction)</h2>
            @if($ticket->rating)
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg bg-amber-50 p-3 text-center">
                        <div class="text-xs text-slate-600">Overall Rating</div>
                        <div class="text-2xl font-extrabold text-amber-600">{{ $ticket->rating->overall_rating }} / 5</div>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3 text-center">
                        <div class="text-xs text-slate-600">Kualitas Layanan</div>
                        <div class="text-xl font-bold text-slate-900">{{ $ticket->rating->service_quality_rating }} / 5</div>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3 text-center">
                        <div class="text-xs text-slate-600">Kualitas Pekerjaan</div>
                        <div class="text-xl font-bold text-slate-900">{{ $ticket->rating->work_quality_rating }} / 5</div>
                    </div>
                </div>
                @if($ticket->rating->feedback)
                    <p class="mt-3 text-sm text-slate-700">"{{ $ticket->rating->feedback }}"</p>
                @endif
            @else
                <form method="POST" action="{{ route('public.track.rating', $token) }}" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-3">
                        @foreach(['overall_rating' => 'Penilaian Umum', 'service_quality_rating' => 'Kualitas Layanan', 'work_quality_rating' => 'Kualitas Pekerjaan'] as $field => $label)
                            <div>
                                <label class="nexus-label">{{ $label }} (1–5)</label>
                                <select name="{{ $field }}" required class="nexus-input">
                                    @for($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}">{{ $i }} Bintang</option>
                                    @endfor
                                </select>
                            </div>
                        @endforeach
                    </div>
                    <div>
                        <label class="nexus-label">Komentar / Masukan (Opsional)</label>
                        <textarea name="feedback" rows="2" class="nexus-input" placeholder="Bagaimana pengalaman layanan Anda?"></textarea>
                    </div>
                    <button type="submit" class="nexus-btn-primary">Kirim Penilaian Final</button>
                </form>
            @endif
        </div>
    @endif

    <!-- Public Documentation & Timeline -->
    <div class="grid gap-6 md:grid-cols-2">
        <div class="nexus-card p-6">
            <h2 class="text-base font-bold text-slate-900">Riwayat Penanganan</h2>
            <ol class="mt-4 space-y-4 border-l-2 border-slate-200 pl-4">
                @foreach($ticket->statusHistories as $h)
                    <li class="relative">
                        <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full bg-blue-600 ring-4 ring-white"></span>
                        <div class="text-xs font-semibold text-slate-900">{{ $h->to_status }} <span class="font-normal text-slate-500">({{ $h->source }})</span></div>
                        <div class="text-xs text-slate-600">{{ $h->notes }}</div>
                        <div class="mt-0.5 text-[11px] text-slate-400">{{ $h->created_at->timezone('Asia/Makassar')->format('d M Y, H:i') }} &middot; {{ $h->actor_name }}</div>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="nexus-card p-6">
            <h2 class="text-base font-bold text-slate-900">Dokumentasi Publik</h2>
            @if($ticket->publicAttachments->isEmpty())
                <p class="mt-4 text-sm text-slate-500">Belum ada dokumentasi publik.</p>
            @else
                <ul class="mt-4 space-y-2">
                    @foreach($ticket->publicAttachments as $att)
                        <li class="flex items-center justify-between rounded-lg border border-slate-200 p-3 text-sm">
                            <div>
                                <div class="font-semibold text-slate-800">{{ $att->original_name }}</div>
                                <div class="text-xs text-slate-500">{{ $att->stage }} &middot; {{ $att->created_at->timezone('Asia/Makassar')->format('d M Y H:i') }}</div>
                            </div>
                            <a href="{{ route('public.track.attachment', ['token' => $token, 'attachment' => $att->id]) }}" class="nexus-btn-secondary !px-3 !py-1.5 !text-xs">Lihat</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection
