@extends('layouts.app')
@section('title', $ticket->ticket_number . ' — NEXUS')
@section('header', 'Detail Tiket ' . $ticket->ticket_number)

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="nexus-card p-6">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-sm font-bold text-slate-500">{{ $ticket->ticket_number }}</span>
                <span class="nexus-badge {{ $ticket->status_badge_class }}">{{ $ticket->status }}</span>
                <span class="nexus-badge {{ $ticket->priority_badge_class }}">{{ $ticket->priority }}</span>
                <span class="nexus-badge bg-slate-100 text-slate-700 ring-slate-200">{{ $ticket->type }}</span>
                @if($ticket->isRejected())
                    <span class="nexus-badge bg-rose-100 text-rose-800 ring-rose-300">REJECTED</span>
                @endif
            </div>
            <h2 class="mt-3 text-xl font-bold text-slate-900">{{ $ticket->title }}</h2>
            <p class="mt-2 text-sm text-slate-700 whitespace-pre-line">{{ $ticket->description }}</p>

            <div class="mt-4 grid gap-3 rounded-lg bg-slate-50 p-4 text-xs sm:grid-cols-2">
                <div><span class="font-semibold text-slate-600">Pelapor:</span> {{ $ticket->reporter_name }} ({{ $ticket->reporter_phone }})</div>
                <div><span class="font-semibold text-slate-600">Email:</span> {{ $ticket->reporter_email ?? '-' }}</div>
                <div><span class="font-semibold text-slate-600">Organisasi:</span> {{ $ticket->organization->name }}</div>
                <div><span class="font-semibold text-slate-600">Lokasi:</span> {{ $ticket->location }}</div>
                <div><span class="font-semibold text-slate-600">Unit Kerja:</span> {{ $ticket->unit?->name ?? '-' }}</div>
                <div><span class="font-semibold text-slate-600">Kategori:</span> {{ $ticket->category?->name ?? '-' }}</div>
                <div><span class="font-semibold text-slate-600">Target SLA:</span> {{ $ticket->due_at?->timezone('Asia/Makassar')->format('d M Y H:i') ?? '-' }}</div>
                <div><span class="font-semibold text-slate-600">Status SLA:</span> <strong>{{ $ticket->slaRecord?->sla_status ?? '-' }}</strong></div>
            </div>

            @if($ticket->latitude !== null && $ticket->longitude !== null)
                <div class="mt-4">
                    <x-ticket-map :ticket="$ticket" height="240px" />
                </div>
            @endif

            @if($ticket->activeProjectLink)
                <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-2.5 text-xs text-blue-900">
                    Tergabung dalam Proyek:
                    <a href="{{ route('admin.projects.show', $ticket->activeProjectLink->project) }}" class="font-bold underline">
                        {{ $ticket->activeProjectLink->project->name }}
                    </a>
                </div>
            @endif
        </div>

        <!-- Comments -->
        <div class="nexus-card p-6">
            <h3 class="text-sm font-bold text-slate-900">Komentar & Catatan</h3>
            <div class="mt-4 space-y-3">
                @forelse($ticket->comments as $c)
                    <div class="rounded-lg border {{ $c->visibility === 'INTERNAL' ? 'border-amber-200 bg-amber-50/50' : 'border-slate-200 bg-slate-50/50' }} p-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-800">{{ $c->author_name }}</span>
                            <span class="nexus-badge {{ $c->visibility === 'INTERNAL' ? 'bg-amber-100 text-amber-800 ring-amber-200' : 'bg-sky-50 text-sky-700 ring-sky-200' }}">{{ $c->visibility }}</span>
                        </div>
                        <p class="mt-1.5 text-sm text-slate-700">{{ $c->body }}</p>
                        <div class="mt-1 text-[10px] text-slate-400">{{ $c->created_at->timezone('Asia/Makassar')->format('d M Y H:i') }}</div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada komentar.</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('admin.tickets.comments.store', $ticket) }}" class="mt-4 space-y-3">
                @csrf
                <textarea name="body" rows="2" required class="nexus-input" placeholder="Tulis catatan atau progres..."></textarea>
                <div class="flex items-center justify-between gap-2">
                    <select name="visibility" class="nexus-input !w-auto">
                        <option value="PUBLIC">PUBLIC (Tampil di Tracking)</option>
                        <option value="INTERNAL">INTERNAL (Khusus Staff)</option>
                    </select>
                    <button type="submit" class="nexus-btn-primary !text-xs">Kirim Catatan</button>
                </div>
            </form>
        </div>

        <!-- Attachments -->
        <div class="nexus-card p-6">
            <h3 class="text-sm font-bold text-slate-900">Dokumentasi & Lampiran (Private Storage)</h3>
            <div class="mt-3 space-y-2">
                @forelse($ticket->attachments as $att)
                    <div class="flex items-center justify-between rounded-lg border border-slate-200 p-3 text-xs">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $att->original_name }}</div>
                            <div class="text-slate-500">{{ $att->stage }} &middot; {{ $att->uploader_name }} &middot;
                                <span class="font-semibold {{ $att->visibility === 'INTERNAL' ? 'text-amber-700' : 'text-emerald-700' }}">{{ $att->visibility }}</span>
                            </div>
                        </div>
                        <a href="{{ route('attachments.show', $att) }}" class="nexus-btn-secondary !px-3 !py-1 !text-xs">Buka</a>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada lampiran.</p>
                @endforelse
            </div>
        </div>

        <!-- History -->
        <div class="nexus-card p-6">
            <h3 class="text-sm font-bold text-slate-900">Audit Trail Status</h3>
            <ol class="mt-4 space-y-3 border-l-2 border-slate-200 pl-4 text-xs">
                @foreach($ticket->statusHistories as $h)
                    <li class="relative">
                        <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full bg-blue-600 ring-4 ring-white"></span>
                        <div class="font-bold text-slate-900">{{ $h->from_status ?? 'NEW' }} &rarr; {{ $h->to_status }} <span class="font-normal text-slate-500">({{ $h->source }})</span></div>
                        <div class="text-slate-600">{{ $h->notes }}</div>
                        <div class="text-[10px] text-slate-400">{{ $h->created_at->timezone('Asia/Makassar')->format('d M Y H:i') }} &middot; {{ $h->actor_name }}</div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>

    <!-- Right Action Panel -->
    <div class="space-y-5">
        @can('manage', $ticket)
            <!-- Verify -->
            <form method="POST" action="{{ route('admin.tickets.verify', $ticket) }}" class="nexus-card p-5 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-slate-900">Verifikasi & Prioritas</h3>
                <div>
                    <label class="nexus-label">Prioritas</label>
                    <select name="priority" class="nexus-input">
                        @foreach(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'] as $p)
                            <option value="{{ $p }}" @selected($ticket->priority === $p)>{{ $p }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="nexus-label">Kategori</label>
                    <select name="ticket_category_id" class="nexus-input">
                        <option value="">-- Tanpa Kategori --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected($ticket->ticket_category_id == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="text" name="notes" class="nexus-input" placeholder="Catatan verifikasi">
                <button type="submit" class="nexus-btn-primary w-full !text-xs">Simpan Verifikasi</button>
            </form>

            <!-- Assign -->
            <form method="POST" action="{{ route('admin.tickets.assign', $ticket) }}" class="nexus-card p-5 space-y-3">
                @csrf
                <h3 class="text-sm font-bold text-slate-900">Assignment / Reassignment</h3>
                <div>
                    <label class="nexus-label">Unit Kerja / Departemen</label>
                    <select name="organization_unit_id" class="nexus-input">
                        <option value="">-- Pilih Unit --</option>
                        @foreach($ticket->organization->units as $unit)
                            <option value="{{ $unit->id }}" @selected($ticket->organization_unit_id == $unit->id)>{{ $unit->name }} ({{ $unit->unit_type }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="nexus-label">PIC / Coordinator (Opsional)</label>
                    <select name="pic_id" class="nexus-input">
                        <option value="">-- Tanpa PIC --</option>
                        @foreach($pics as $u)
                            <option value="{{ $u->id }}" @selected($ticket->current_pic_id == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="nexus-label">Teknisi / Staff</label>
                    <select name="technician_id" class="nexus-input">
                        <option value="">-- Pilih Teknisi --</option>
                        @foreach($technicians as $u)
                            <option value="{{ $u->id }}" @selected($ticket->current_technician_id == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="nexus-label">Instruksi Kerja</label>
                    <textarea name="work_instructions" rows="2" class="nexus-input" placeholder="Arahan untuk petugas...">{{ $ticket->work_instructions }}</textarea>
                </div>
                <input type="text" name="notes" class="nexus-input" placeholder="Catatan penugasan">
                <button type="submit" class="nexus-btn-primary w-full !text-xs">Simpan Penugasan</button>
            </form>

            @if($ticket->status === 'IN_REVIEW')
                <form method="POST" action="{{ route('admin.tickets.approve', $ticket) }}" class="nexus-card border-emerald-200 bg-emerald-50/40 p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-emerald-900">Persetujuan Admin</h3>
                    <textarea name="notes" rows="2" class="nexus-input" placeholder="Catatan penyelesaian..."></textarea>
                    <button type="submit" class="nexus-btn-primary !bg-emerald-600 hover:!bg-emerald-700 w-full !text-xs">Setujui & Tutup Tiket</button>
                </form>
            @endif

            @if($ticket->status !== 'DONE')
                <form method="POST" action="{{ route('admin.tickets.reject', $ticket) }}" class="nexus-card border-rose-200 p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-rose-800">Tolak Laporan Tidak Valid</h3>
                    <textarea name="reason" rows="2" required class="nexus-input" placeholder="Alasan penolakan wajib diisi..."></textarea>
                    <button type="submit" class="nexus-btn-danger w-full !text-xs">Tolak Tiket</button>
                </form>
            @endif
        @endcan

        <!-- Assignment History -->
        <div class="nexus-card p-5">
            <h3 class="text-sm font-bold text-slate-900">Riwayat Penugasan</h3>
            <ul class="mt-3 space-y-2 text-xs">
                @forelse($ticket->assignments as $a)
                    <li class="rounded-lg border border-slate-200 p-2.5">
                        <div class="font-semibold text-slate-900">{{ $a->technician?->name ?? 'Tanpa Teknisi' }} @if($a->is_current)<span class="text-emerald-600">(Aktif)</span>@endif</div>
                        <div class="text-slate-500">PIC: {{ $a->pic?->name ?? '-' }} &middot; Oleh: {{ $a->assignedBy?->name ?? '-' }}</div>
                        <div class="text-[10px] text-slate-400">{{ $a->assigned_at->timezone('Asia/Makassar')->format('d M Y H:i') }}</div>
                    </li>
                @empty
                    <li class="text-slate-500">Belum ada riwayat penugasan.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
