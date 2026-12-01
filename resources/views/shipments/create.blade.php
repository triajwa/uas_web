@extends('layouts.app')

@section('title', 'Buat Pengiriman')
@section('header', 'Buat Pengiriman Baru')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
    <!-- Form Buat Pengiriman -->
    <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
        <form method="POST" action="{{ route('shipments.store') }}" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Pelanggan</label>
                    <select name="customer_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }} ({{ $customer->company_name ?? $customer->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kurir / Carrier</label>
                    <select name="carrier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>{{ $carrier->name }} ({{ $carrier->mode }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi Asal</label>
                    <input id="originSearch" type="text" placeholder="Cari pelabuhan / kota / negara asal..."
                           class="w-full rounded-t-lg border border-b-0 border-slate-300 px-3 py-1.5 text-xs bg-slate-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-rose-500">
                    <select id="originSelect" name="origin_location_id" required class="w-full rounded-b-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}"
                                    data-lat="{{ $loc->latitude }}"
                                    data-lng="{{ $loc->longitude }}"
                                    data-label="{{ $loc->name }} — {{ $loc->city }}, {{ $loc->country }}"
                                    @selected(old('origin_location_id') == $loc->id)>
                                {{ $loc->country }} — {{ $loc->name }} ({{ $loc->city }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi Tujuan</label>
                    <input id="destinationSearch" type="text" placeholder="Cari pelabuhan / kota / negara tujuan..."
                           class="w-full rounded-t-lg border border-b-0 border-slate-300 px-3 py-1.5 text-xs bg-slate-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-rose-500">
                    <select id="destinationSelect" name="destination_location_id" required class="w-full rounded-b-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}"
                                    data-lat="{{ $loc->latitude }}"
                                    data-lng="{{ $loc->longitude }}"
                                    data-label="{{ $loc->name }} — {{ $loc->city }}, {{ $loc->country }}"
                                    @selected(old('destination_location_id') == $loc->id)>
                                {{ $loc->country }} — {{ $loc->name }} ({{ $loc->city }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Kargo</label>
                    <input type="text" name="cargo_type" value="{{ old('cargo_type') }}" required placeholder="contoh: Elektronik Industri"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Berat (kg)</label>
                        <input type="number" step="0.01" name="weight_kg" value="{{ old('weight_kg', 500) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Volume (CBM)</label>
                        <input type="number" step="0.001" name="volume_cbm" value="{{ old('volume_cbm', 2.5) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Estimasi Keberangkatan</label>
                    <input type="datetime-local" name="expected_departure_at" value="{{ old('expected_departure_at', now()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Target Kedatangan (Expected)</label>
                    <input type="datetime-local" name="expected_arrival_at" value="{{ old('expected_arrival_at', now()->addDays(10)->format('Y-m-d\TH:i')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
                <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
            </div>

            <div class="border-t border-slate-200 pt-4">
                <h3 class="text-sm font-semibold text-slate-800 mb-2">Item Barang Awal (Opsional)</h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Deskripsi Barang</label>
                        <input type="text" name="items[0][description]" placeholder="contoh: Modul Inverter" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jumlah (Qty)</label>
                        <input type="number" name="items[0][quantity]" value="1" min="1" placeholder="Jumlah" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Berat Item (kg)</label>
                        <input type="number" step="0.01" name="items[0][weight_kg]" value="100" placeholder="Berat (kg)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('shipments.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700">Batal</a>
                <button type="submit" class="px-5 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium">Simpan Pengiriman</button>
            </div>
        </form>
    </div>

    <!-- Pratinjau Peta Rute Live -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4 lg:sticky lg:top-6">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Pratinjau Rute Pengiriman</h2>
                <p class="text-xs text-slate-400">Otomatis diperbarui saat lokasi asal & tujuan dipilih</p>
            </div>
            <span class="px-2 py-0.5 text-[11px] rounded bg-rose-50 text-rose-700 font-medium">Live Map</span>
        </div>

        <div id="routePreviewMap" class="w-full h-80 rounded-lg border border-slate-200 z-0"></div>

        <div id="routeSummary" class="rounded-lg bg-slate-50 border border-slate-200 p-3.5 text-xs space-y-1.5">
            <div class="flex justify-between gap-2">
                <span class="text-slate-500">Asal:</span>
                <span id="previewOriginText" class="font-medium text-slate-800 text-right">—</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-slate-500">Tujuan:</span>
                <span id="previewDestText" class="font-medium text-slate-800 text-right">—</span>
            </div>
            <div class="flex justify-between gap-2 pt-1.5 border-t border-slate-200">
                <span class="text-slate-500">Estimasi Jarak:</span>
                <span id="previewDistance" class="font-bold text-rose-700">—</span>
            </div>
            <div id="sameLocationWarning" class="hidden pt-1 text-rose-600 font-medium">
                Lokasi asal dan tujuan tidak boleh sama.
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const originSelect = document.getElementById('originSelect');
    const destinationSelect = document.getElementById('destinationSelect');
    const originSearch = document.getElementById('originSearch');
    const destinationSearch = document.getElementById('destinationSearch');

    // Cache semua opsi pelabuhan sekali saja agar pencarian instan
    const allLocationOptions = Array.from(originSelect.options).map(opt => ({
        value: opt.value,
        text: opt.text,
        searchText: opt.text.toLowerCase(),
        lat: opt.dataset.lat,
        lng: opt.dataset.lng,
        label: opt.dataset.label,
    }));

    function attachLocationFilter(searchInput, selectEl) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();
            const currentVal = selectEl.value;
            const matches = q === ''
                ? allLocationOptions
                : allLocationOptions.filter(o => o.searchText.includes(q));

            const limited = matches.slice(0, 200);
            selectEl.innerHTML = '';

            if (limited.length === 0) {
                const emptyOpt = new Option('Tidak ada pelabuhan yang cocok...', '');
                emptyOpt.disabled = true;
                selectEl.add(emptyOpt);
                return;
            }

            limited.forEach(item => {
                const opt = new Option(item.text, item.value, false, item.value === currentVal);
                opt.dataset.lat = item.lat;
                opt.dataset.lng = item.lng;
                opt.dataset.label = item.label;
                selectEl.add(opt);
            });

            if (!selectEl.value && selectEl.options.length > 0) {
                selectEl.selectedIndex = 0;
            }
            updateRoutePreview();
        });
    }

    attachLocationFilter(originSearch, originSelect);
    attachLocationFilter(destinationSearch, destinationSelect);

    // Default pilih tujuan berbeda jika masih sama saat pertama dibuka
    if (destinationSelect.options.length > 1 && originSelect.value === destinationSelect.value) {
        destinationSelect.selectedIndex = 1;
    }

    const previewMap = L.map('routePreviewMap').setView([15, 45], 2);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(previewMap);

    let routeLayer = L.layerGroup().addTo(previewMap);

    function haversineKm(lat1, lon1, lat2, lon2) {
        const R = 6371;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2 +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLon / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function updateRoutePreview() {
        routeLayer.clearLayers();
        const oOpt = originSelect.options[originSelect.selectedIndex];
        const dOpt = destinationSelect.options[destinationSelect.selectedIndex];
        if (!oOpt || !dOpt) return;

        const oLat = parseFloat(oOpt.dataset.lat);
        const oLng = parseFloat(oOpt.dataset.lng);
        const dLat = parseFloat(dOpt.dataset.lat);
        const dLng = parseFloat(dOpt.dataset.lng);

        document.getElementById('previewOriginText').textContent = oOpt.dataset.label;
        document.getElementById('previewDestText').textContent = dOpt.dataset.label;

        const warningEl = document.getElementById('sameLocationWarning');
        if (originSelect.value === destinationSelect.value) {
            warningEl.classList.remove('hidden');
        } else {
            warningEl.classList.add('hidden');
        }

        const oMarker = L.circleMarker([oLat, oLng], { radius: 8, color: '#e11d48', fillColor: '#fb7185', fillOpacity: 0.95 })
            .bindPopup(`<strong>Asal:</strong> ${oOpt.dataset.label}`);
        const dMarker = L.circleMarker([dLat, dLng], { radius: 8, color: '#e11d48', fillColor: '#fb7185', fillOpacity: 0.95 })
            .bindPopup(`<strong>Tujuan:</strong> ${dOpt.dataset.label}`);

        routeLayer.addLayer(oMarker);
        routeLayer.addLayer(dMarker);

        if (originSelect.value !== destinationSelect.value) {
            const line = L.polyline([[oLat, oLng], [dLat, dLng]], { color: '#e11d48', weight: 3, dashArray: '6, 6' });
            routeLayer.addLayer(line);
            const km = haversineKm(oLat, oLng, dLat, dLng);
            const nm = km * 0.539957;
            document.getElementById('previewDistance').textContent = `${Math.round(km).toLocaleString('id-ID')} km (${Math.round(nm).toLocaleString('id-ID')} NM)`;
            previewMap.fitBounds([[oLat, oLng], [dLat, dLng]], { padding: [35, 35] });
        } else {
            document.getElementById('previewDistance').textContent = '0 km';
            previewMap.setView([oLat, oLng], 5);
        }
    }

    originSelect.addEventListener('change', updateRoutePreview);
    destinationSelect.addEventListener('change', updateRoutePreview);
    updateRoutePreview();
</script>
@endpush
