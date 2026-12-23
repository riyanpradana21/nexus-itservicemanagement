@extends('layouts.public')
@section('title', 'Buat Tiket — NEXUS')

@section('content')
@php
    $orgData = $organizations->map(fn ($o) => [
        'id' => $o->id,
        'name' => $o->name,
        'code' => $o->code,
        'units' => $o->units->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'type' => $u->unit_type])->values(),
    ])->values();

    $catData = $categories->map(fn ($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'organization_id' => $c->organization_id,
        'type_code' => $c->serviceType?->code,
    ])->values();
@endphp

<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <!-- Soft Header -->
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 border border-blue-100">
                <i data-lucide="sparkles" class="h-3.5 w-3.5"></i> Tanpa perlu login
            </span>
            <h1 class="mt-2.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Kirim Tiket Baru</h1>
            <p class="mt-1 text-sm text-slate-500">Ceritakan kebutuhan atau kendala Anda, tim kami akan segera menindaklanjuti.</p>
        </div>
        <a href="{{ route('public.track') }}" class="nexus-btn-secondary !text-xs">
            <i data-lucide="search" class="h-3.5 w-3.5"></i> Lacak Tiket
        </a>
    </div>

    <form method="POST" action="{{ route('public.tickets.store') }}" enctype="multipart/form-data" class="space-y-5" id="ticketForm">
        @csrf

        @if($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-sm text-rose-700">
                <div class="flex items-center gap-2 font-semibold">
                    <i data-lucide="alert-circle" class="h-4 w-4 shrink-0"></i> Mohon periksa kembali beberapa isian:
                </div>
                <ul class="mt-1.5 list-disc pl-6 text-xs space-y-1">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 1. Kontak -->
        <div class="nexus-card p-6 sm:p-7">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-50 text-sky-600 text-xs font-bold">1</span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Informasi Kontak</h2>
                    <p class="text-xs text-slate-400">Agar kami dapat menghubungi Anda terkait perkembangan tiket.</p>
                </div>
            </div>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="nexus-label">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="reporter_name" value="{{ old('reporter_name') }}" required class="nexus-input" placeholder="Nama Anda">
                </div>
                <div>
                    <label class="nexus-label">Nomor Telepon / WhatsApp <span class="text-rose-500">*</span></label>
                    <input type="tel" name="reporter_phone" value="{{ old('reporter_phone') }}" required class="nexus-input" placeholder="0812xxxxxxxx">
                </div>
                <div class="sm:col-span-2">
                    <label class="nexus-label">Email <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <input type="email" name="reporter_email" value="{{ old('reporter_email') }}" class="nexus-input" placeholder="nama@email.com">
                </div>
            </div>
        </div>

        <!-- 2. Detail Tiket -->
        <div class="nexus-card p-6 sm:p-7 space-y-5">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 text-xs font-bold">2</span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Detail Laporan</h2>
                    <p class="text-xs text-slate-400">Pilih jenis kebutuhan dan tuliskan ringkasan yang jelas.</p>
                </div>
            </div>

            <div>
                <label class="nexus-label">Jenis Tiket <span class="text-rose-500">*</span></label>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 transition hover:border-blue-300 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50/50 has-[:checked]:ring-4 has-[:checked]:ring-blue-500/10">
                        <input type="radio" name="type" value="INCIDENT" class="mt-0.5 accent-blue-600" @checked(old('type', 'INCIDENT') === 'INCIDENT')>
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Laporan Kendala</div>
                            <p class="mt-0.5 text-xs text-slate-500">Gangguan, kerusakan, atau masalah yang perlu diperbaiki.</p>
                        </div>
                    </label>
                    <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 transition hover:border-blue-300 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50/50 has-[:checked]:ring-4 has-[:checked]:ring-blue-500/10">
                        <input type="radio" name="type" value="SERVICE_REQUEST" class="mt-0.5 accent-blue-600" @checked(old('type') === 'SERVICE_REQUEST')>
                        <div>
                            <div class="text-sm font-semibold text-slate-900">Permintaan Layanan</div>
                            <p class="mt-0.5 text-xs text-slate-500">Bantuan baru, akses, pemasangan, atau permintaan umum.</p>
                        </div>
                    </label>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="nexus-label">Tujuan Layanan <span class="text-rose-500">*</span></label>
                    <select name="organization_id" id="organizationSelect" required class="nexus-input">
                        <option value="">Pilih tujuan...</option>
                        @foreach($organizations as $org)
                            <option value="{{ $org->id }}" @selected(old('organization_id') == $org->id)>{{ $org->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="nexus-label">Bagian / Unit <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <select name="organization_unit_id" id="unitSelect" class="nexus-input">
                        <option value="">Pilih bagian (opsional)...</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="nexus-label">Kategori</label>
                    <select name="ticket_category_id" id="categorySelect" class="nexus-input">
                        <option value="">Pilih kategori...</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="nexus-label">Judul <span class="text-rose-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" required maxlength="200" class="nexus-input" placeholder="Tulis ringkasan singkat...">
                </div>
                <div class="sm:col-span-2">
                    <label class="nexus-label">Deskripsi <span class="text-rose-500">*</span></label>
                    <textarea name="description" rows="4" required class="nexus-input" placeholder="Ceritakan detail kendala atau kebutuhan Anda...">{{ old('description') }}</textarea>
                </div>
            </div>
        </div>

        <!-- 3. Lokasi & Peta -->
        <div class="nexus-card p-6 sm:p-7 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 text-xs font-bold">3</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Lokasi</h2>
                        <p class="text-xs text-slate-400">Ketik lokasi, pilih di peta, atau gunakan GPS perangkat.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="btnGps" class="nexus-btn-soft !px-3 !py-1.5 !text-xs">
                        <i data-lucide="locate-fixed" class="h-3.5 w-3.5"></i>
                        <span id="gpsBtnText">Lokasi GPS</span>
                    </button>
                    <button type="button" id="btnResetCoords" class="nexus-btn-secondary !px-2.5 !py-1.5 !text-xs" title="Reset koordinat">
                        <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                    </button>
                </div>
            </div>

            <div>
                <label class="nexus-label">Nama / Alamat Lokasi <span class="text-rose-500">*</span></label>
                <input type="text" name="location" id="locationInput" value="{{ old('location') }}" required class="nexus-input" placeholder="Contoh: Ruang kerja lantai 2, atau alamat lengkap">
            </div>

            <div id="gpsStatus" class="hidden rounded-xl px-3.5 py-2.5 text-xs font-medium"></div>

            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-slate-100">
                <div id="locationPickerMap" class="h-72 w-full"></div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="nexus-label">Latitude <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <input type="text" name="latitude" id="latInput" value="{{ old('latitude') }}" class="nexus-input font-mono text-xs" placeholder="-5.147665">
                </div>
                <div>
                    <label class="nexus-label">Longitude <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <input type="text" name="longitude" id="lngInput" value="{{ old('longitude') }}" class="nexus-input font-mono text-xs" placeholder="119.432732">
                </div>
            </div>
        </div>

        <!-- 4. Lampiran -->
        <div class="nexus-card p-6 sm:p-7">
            <div class="flex items-center gap-3">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-amber-600 text-xs font-bold">4</span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Lampiran <span class="text-xs font-normal text-slate-400">(Opsional)</span></h2>
                    <p class="text-xs text-slate-400">Tambahkan foto atau dokumen pendukung agar lebih mudah dipahami.</p>
                </div>
            </div>
            <label for="attachmentInput" class="mt-4 flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50 px-6 py-7 text-center transition hover:border-blue-300 hover:bg-blue-50/30">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white text-blue-600 shadow-xs border border-slate-200/70">
                    <i data-lucide="upload-cloud" class="h-5 w-5"></i>
                </span>
                <span class="mt-3 text-sm font-semibold text-slate-700" id="fileLabel">Pilih file atau foto</span>
                <span class="mt-1 text-xs text-slate-400" id="fileMeta">JPG, PNG, WEBP, atau PDF &bull; Maks 5 MB</span>
                <input type="file" name="attachment" id="attachmentInput" accept=".jpg,.jpeg,.png,.webp,.pdf" class="sr-only">
            </label>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <a href="{{ route('landing') }}" class="nexus-btn-secondary">
                <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali
            </a>
            <button type="submit" id="submitBtn" class="nexus-btn-primary !px-7 !py-3">
                <i data-lucide="send" class="h-4 w-4"></i>
                <span>Kirim Tiket</span>
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const orgs = @json($orgData);
    const categories = @json($catData);
    const oldUnit = @json(old('organization_unit_id'));
    const oldCategory = @json(old('ticket_category_id'));

    const orgSelect = document.getElementById('organizationSelect');
    const unitSelect = document.getElementById('unitSelect');
    const catSelect = document.getElementById('categorySelect');
    const typeRadios = document.querySelectorAll('input[name="type"]');

    function syncUnits() {
        const orgId = Number(orgSelect.value);
        const org = orgs.find(o => o.id === orgId);
        unitSelect.innerHTML = '<option value="">Pilih bagian (opsional)...</option>';
        if (org && org.units.length) {
            org.units.forEach(u => {
                const opt = document.createElement('option');
                opt.value = u.id;
                opt.textContent = u.name;
                if (String(oldUnit) === String(u.id)) opt.selected = true;
                unitSelect.appendChild(opt);
            });
        }
    }

    function syncCategories() {
        const orgId = orgSelect.value ? Number(orgSelect.value) : null;
        const selectedType = document.querySelector('input[name="type"]:checked')?.value || 'INCIDENT';
        catSelect.innerHTML = '<option value="">Pilih kategori...</option>';

        categories
            .filter(c => (c.organization_id === null || (orgId && c.organization_id === orgId)) && (!c.type_code || c.type_code === selectedType))
            .forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = c.name;
                if (String(oldCategory) === String(c.id)) opt.selected = true;
                catSelect.appendChild(opt);
            });
    }

    orgSelect.addEventListener('change', () => { syncUnits(); syncCategories(); });
    typeRadios.forEach(r => r.addEventListener('change', syncCategories));
    syncUnits();
    syncCategories();

    const attachmentInput = document.getElementById('attachmentInput');
    const fileLabel = document.getElementById('fileLabel');
    const fileMeta = document.getElementById('fileMeta');
    attachmentInput.addEventListener('change', () => {
        const f = attachmentInput.files[0];
        if (!f) {
            fileLabel.textContent = 'Pilih file atau foto';
            fileMeta.textContent = 'JPG, PNG, WEBP, atau PDF • Maks 5 MB';
            return;
        }
        fileLabel.textContent = f.name;
        fileMeta.textContent = `${(f.size / (1024 * 1024)).toFixed(2)} MB • siap diunggah`;
    });

    document.getElementById('ticketForm').addEventListener('submit', () => {
        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span>Mengirim...</span>';
    });

    // Leaflet + Google Maps Picker
    const mapEl = document.getElementById('locationPickerMap');
    const latInput = document.getElementById('latInput');
    const lngInput = document.getElementById('lngInput');
    const locationInput = document.getElementById('locationInput');
    const gpsBtn = document.getElementById('btnGps');
    const gpsBtnText = document.getElementById('gpsBtnText');
    const gpsStatus = document.getElementById('gpsStatus');
    const resetBtn = document.getElementById('btnResetCoords');

    function showGpsStatus(msg, tone = 'info') {
        gpsStatus.classList.remove('hidden', 'bg-blue-50', 'text-blue-700', 'bg-emerald-50', 'text-emerald-700', 'bg-rose-50', 'text-rose-700');
        const mapTone = {
            info: ['bg-blue-50', 'text-blue-700'],
            success: ['bg-emerald-50', 'text-emerald-700'],
            error: ['bg-rose-50', 'text-rose-700'],
        };
        gpsStatus.classList.add(...(mapTone[tone] || mapTone.info));
        gpsStatus.textContent = msg;
    }

    if (mapEl && window.L) {
        const defaultLat = parseFloat(latInput.value) || -5.147665;
        const defaultLng = parseFloat(lngInput.value) || 119.432732;
        const hasInitial = latInput.value !== '' && lngInput.value !== '';

        const layers = window.createGoogleLayers();
        const map = L.map(mapEl).setView([defaultLat, defaultLng], hasInitial ? 16 : 12);
        layers['Google Maps'].addTo(map);
        L.control.layers(layers, null, { position: 'topright' }).addTo(map);

        let marker = null;

        async function reverseGeocode(lat, lng) {
            if (locationInput.value.trim().length > 3) return;
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`);
                if (!res.ok) return;
                const data = await res.json();
                if (data.display_name && !locationInput.value.trim()) {
                    locationInput.value = data.display_name;
                }
            } catch (_) {}
        }

        function setMarker(lat, lng, pan = false, geocode = false) {
            const fixedLat = Number(lat).toFixed(6);
            const fixedLng = Number(lng).toFixed(6);
            latInput.value = fixedLat;
            lngInput.value = fixedLng;

            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', () => {
                    const pos = marker.getLatLng();
                    setMarker(pos.lat, pos.lng, false, true);
                    showGpsStatus(`Titik diperbarui: ${pos.lat.toFixed(6)}, ${pos.lng.toFixed(6)}`, 'success');
                });
            } else {
                marker.setLatLng([lat, lng]);
            }
            if (pan) map.setView([lat, lng], Math.max(map.getZoom(), 16), { animate: true });
            if (geocode) reverseGeocode(fixedLat, fixedLng);
        }

        if (hasInitial) setMarker(defaultLat, defaultLng, false, false);

        map.on('click', (e) => {
            setMarker(e.latlng.lat, e.latlng.lng, false, true);
            showGpsStatus(`Pin dipasang di ${e.latlng.lat.toFixed(6)}, ${e.latlng.lng.toFixed(6)} (geser untuk menyesuaikan).`, 'success');
        });

        [latInput, lngInput].forEach(inp => {
            inp.addEventListener('change', () => {
                const lat = parseFloat(latInput.value);
                const lng = parseFloat(lngInput.value);
                if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                    setMarker(lat, lng, true, false);
                }
            });
        });

        resetBtn.addEventListener('click', () => {
            latInput.value = '';
            lngInput.value = '';
            if (marker) { map.removeLayer(marker); marker = null; }
            gpsStatus.classList.add('hidden');
        });

        gpsBtn.addEventListener('click', () => {
            if (!navigator.geolocation) {
                showGpsStatus('Browser ini belum mendukung fitur lokasi GPS.', 'error');
                return;
            }
            gpsBtn.disabled = true;
            gpsBtnText.textContent = 'Mencari...';
            showGpsStatus('Sedang mengambil lokasi dari perangkat Anda...', 'info');

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const { latitude, longitude, accuracy } = pos.coords;
                    setMarker(latitude, longitude, true, true);
                    showGpsStatus(`Lokasi ditemukan (${latitude.toFixed(6)}, ${longitude.toFixed(6)}, akurasi ~${Math.round(accuracy)} m).`, 'success');
                    gpsBtn.disabled = false;
                    gpsBtnText.textContent = 'Perbarui GPS';
                },
                (err) => {
                    const msgs = {
                        1: 'Izin lokasi ditolak. Aktifkan izin lokasi browser atau klik langsung di peta.',
                        2: 'Lokasi GPS tidak tersedia saat ini.',
                        3: 'Waktu pencarian habis. Coba lagi atau pilih titik di peta.',
                    };
                    showGpsStatus(msgs[err.code] || 'Gagal mengambil lokasi GPS.', 'error');
                    gpsBtn.disabled = false;
                    gpsBtnText.textContent = 'Lokasi GPS';
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        });
    }
});
</script>
@endsection
