@extends('layouts.app')
@section('title', 'Tugas ' . $ticket->ticket_number . ' — NEXUS')
@section('header', 'Detail Tugas ' . $ticket->ticket_number)

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="nexus-card p-6">
            <div class="flex flex-wrap gap-2">
                <span class="font-mono text-sm font-bold text-slate-500">{{ $ticket->ticket_number }}</span>
                <span class="nexus-badge {{ $ticket->status_badge_class }}">{{ $ticket->status }}</span>
                <span class="nexus-badge {{ $ticket->priority_badge_class }}">{{ $ticket->priority }}</span>
            </div>
            <h2 class="mt-2 text-xl font-bold text-slate-900">{{ $ticket->title }}</h2>
            <p class="mt-2 text-sm text-slate-700 whitespace-pre-line">{{ $ticket->description }}</p>
            <div class="mt-4 rounded-lg bg-slate-50 p-4 text-xs space-y-1">
                <div><strong>Lokasi:</strong> {{ $ticket->location }}</div>
                <div><strong>Organisasi:</strong> {{ $ticket->organization->name }} @if($ticket->unit) ({{ $ticket->unit->name }}) @endif</div>
                <div><strong>Instruksi Kerja:</strong> {{ $ticket->work_instructions ?: 'Tidak ada instruksi khusus.' }}</div>
            </div>

            @if($ticket->latitude !== null && $ticket->longitude !== null)
                <div class="mt-4">
                    <x-ticket-map :ticket="$ticket" height="230px" />
                </div>
            @endif

            @if($ticket->status !== 'DONE')
                <div class="mt-4">
                    <form method="POST" action="{{ route('technician.tasks.start', $ticket) }}">
                        @csrf
                        <button type="submit" class="nexus-btn-primary">Mulai Pekerjaan (IN_PROGRESS)</button>
                    </form>
                </div>
            @endif
        </div>

        <!-- Upload Documentation -->
        <form method="POST" action="{{ route('technician.tasks.attachments', $ticket) }}" enctype="multipart/form-data" class="nexus-card p-6 space-y-4">
            @csrf
            <h3 class="text-sm font-bold text-slate-900">Upload Dokumentasi (Before / During / After)</h3>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="nexus-label">Tahap Dokumentasi</label>
                    <select name="stage" class="nexus-input">
                        <option value="BEFORE">BEFORE (Sebelum)</option>
                        <option value="DURING">DURING (Proses)</option>
                        <option value="AFTER">AFTER (Sesudah)</option>
                        <option value="OTHER">OTHER (Lainnya)</option>
                    </select>
                </div>
                <div>
                    <label class="nexus-label">Klasifikasi Akses</label>
                    <select name="visibility" class="nexus-input">
                        <option value="PUBLIC">PUBLIC (Tampil di tracking publik)</option>
                        <option value="INTERNAL">INTERNAL (Khusus internal staff)</option>
                    </select>
                </div>
            </div>
            <input type="file" name="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="nexus-input">
            <button type="submit" class="nexus-btn-secondary">Upload Dokumentasi</button>
        </form>

        <!-- Uploaded files -->
        <div class="nexus-card p-6">
            <h3 class="text-sm font-bold text-slate-900">Daftar Dokumentasi</h3>
            <ul class="mt-3 space-y-2 text-xs">
                @forelse($ticket->attachments as $att)
                    <li class="flex items-center justify-between rounded-lg border border-slate-200 p-3">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $att->original_name }}</div>
                            <div class="text-slate-500">{{ $att->stage }} &middot; {{ $att->visibility }} &middot; {{ $att->uploader_name }}</div>
                        </div>
                        <a href="{{ route('attachments.show', $att) }}" class="nexus-btn-secondary !px-3 !py-1 !text-xs">Lihat</a>
                    </li>
                @empty
                    <li class="text-slate-500">Belum ada dokumentasi diunggah.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="space-y-5">
        @if($ticket->status !== 'DONE')
            <form method="POST" action="{{ route('technician.tasks.progress', $ticket) }}" class="nexus-card p-5 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-slate-900">Update Progres</h3>
                <div>
                    <label class="nexus-label">Persentase Progres (0–99%)</label>
                    <input type="number" name="progress_percent" min="0" max="99" value="{{ $ticket->progress_percent }}" required class="nexus-input">
                </div>
                <div>
                    <label class="nexus-label">Catatan Progres</label>
                    <textarea name="note" rows="3" required class="nexus-input" placeholder="Jelaskan progres pekerjaan saat ini..."></textarea>
                </div>
                <select name="visibility" class="nexus-input">
                    <option value="PUBLIC">PUBLIC</option>
                    <option value="INTERNAL">INTERNAL</option>
                </select>
                <button type="submit" class="nexus-btn-primary w-full !text-xs">Simpan Progres</button>
            </form>

            <form method="POST" action="{{ route('technician.tasks.submit-review', $ticket) }}" class="nexus-card border-indigo-200 bg-indigo-50/40 p-5 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-indigo-900">Ajukan Penyelesaian (IN_REVIEW)</h3>
                <p class="text-xs text-indigo-700">Setelah diajukan, pelapor memiliki waktu 24 jam untuk menyetujui atau mengajukan keberatan.</p>
                <textarea name="completion_notes" rows="3" required class="nexus-input" placeholder="Ringkasan hasil penyelesaian..."></textarea>
                <button type="submit" class="nexus-btn-primary !bg-indigo-600 hover:!bg-indigo-700 w-full !text-xs">Submit for Review</button>
            </form>
        @else
            <div class="nexus-card border-emerald-200 bg-emerald-50 p-5 text-sm font-semibold text-emerald-800">
                Tugas telah selesai ({{ $ticket->completion_source }}).
            </div>
        @endif
    </div>
</div>
@endsection
