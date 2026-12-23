@props(['ticket', 'height' => '240px'])

@if($ticket->latitude !== null && $ticket->longitude !== null)
    @php
        $mapId = 'ticket-map-' . $ticket->id . '-' . uniqid();
        $lat = (float) $ticket->latitude;
        $lng = (float) $ticket->longitude;
        $gmapsUrl = "https://www.google.com/maps?q={$lat},{$lng}";
    @endphp
    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-3.5 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-blue-100/80 text-blue-600">
                    <i data-lucide="map-pin" class="h-3.5 w-3.5"></i>
                </span>
                <span>Peta Lokasi Kejadian</span>
                <span class="font-mono text-[11px] font-medium text-slate-500">({{ number_format($lat, 6) }}, {{ number_format($lng, 6) }})</span>
            </div>
            <a href="{{ $gmapsUrl }}" target="_blank" rel="noopener noreferrer" class="nexus-btn-soft !px-3 !py-1 !text-xs">
                <i data-lucide="external-link" class="h-3.5 w-3.5"></i> Buka di Google Maps
            </a>
        </div>
        <div id="{{ $mapId }}" class="w-full overflow-hidden rounded-xl border border-slate-200/80" style="height: {{ $height }};"></div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.getElementById(@json($mapId));
            if (!el || !window.L) return;

            const lat = {{ $lat }};
            const lng = {{ $lng }};
            const layers = window.createGoogleLayers();
            const map = L.map(el, { scrollWheelZoom: false }).setView([lat, lng], 16);
            layers['Google Maps'].addTo(map);
            L.control.layers(layers, null, { position: 'topright' }).addTo(map);

            L.marker([lat, lng])
                .addTo(map)
                .bindPopup(@json($ticket->location ?: $ticket->title))
                .openPopup();
        });
    </script>
    @endpush
@endif
