@extends('layouts.app')

@section('title', 'Lokasi & Hub')
@section('header', 'Lokasi & Hub Logistik')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-slate-500">
                Total: <strong>{{ number_format($locations->total()) }}</strong> lokasi / pelabuhan &bull;
                <span class="text-rose-600">Klik baris untuk lihat di peta</span>
            </div>
            <form method="GET" action="{{ route('locations.index') }}" class="flex gap-2 text-sm">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari pelabuhan, kota, negara..."
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs w-full sm:w-56">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-medium">Cari</button>
                @if(request('search'))
                    <a href="{{ route('locations.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs text-slate-600">Reset</a>
                @endif
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nama Fasilitas</th>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Kota / Negara</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3">Koordinat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($locations as $loc)
                        <tr onclick="focusLocation({{ $loc->id }}, {{ $loc->latitude }}, {{ $loc->longitude }}, this)"
                            class="location-row cursor-pointer hover:bg-rose-50/70 transition">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $loc->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $loc->code }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $loc->city }}, {{ $loc->country }}</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 text-xs rounded bg-slate-100">{{ $loc->type }}</span></td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $loc->latitude }}, {{ $loc->longitude }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-200">
            {{ $locations->links() }}
        </div>
    </div>

    <div class="space-y-6 lg:sticky lg:top-6">
        <!-- Peta Lokasi Interaktif -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Peta Lokasi Pelabuhan</h2>
                    <p id="selectedLocationLabel" class="text-xs text-slate-400">Klik salah satu pelabuhan di tabel</p>
                </div>
                <span class="px-2 py-0.5 text-[11px] rounded bg-rose-50 text-rose-700 font-medium">OpenStreetMap</span>
            </div>
            <div id="locationsMap" class="w-full h-80 rounded-lg border border-slate-200 z-0"></div>

            <!-- Cuaca Lokasi Terpilih -->
            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3.5 text-xs space-y-1">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Informasi Cuaca (Open-Meteo)</span>
                    <span id="weatherCoords" class="text-[11px] font-mono text-slate-400"></span>
                </div>
                <div id="weatherBox" class="text-slate-500">
                    Pilih pelabuhan untuk melihat kondisi cuaca terkini.
                </div>
                <div class="text-[11px] text-slate-400">Data cuaca bersifat informasional, bukan bukti prediksi keterlambatan.</div>
            </div>
        </div>

        @if(auth()->user()->isAdmin())
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
            <h2 class="text-sm font-semibold text-slate-800">Tambah Lokasi</h2>
            <form method="POST" action="{{ route('locations.store') }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Fasilitas</label>
                    <input id="locName" type="text" name="name" required placeholder="contoh: Port of Antwerp" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Kode</label>
                        <input type="text" name="code" required placeholder="BEANR" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Tipe</label>
                        <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="PORT">PORT</option>
                            <option value="AIRPORT">AIRPORT</option>
                            <option value="HUB">HUB</option>
                            <option value="WAREHOUSE">WAREHOUSE</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Kota</label>
                        <input id="locCity" type="text" name="city" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Negara</label>
                        <input id="locCountry" type="text" name="country" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div class="flex items-center justify-between pt-1">
                    <span class="text-xs text-slate-500">Koordinat (Nominatim API)</span>
                    <button type="button" onclick="autoGeocode()" class="text-xs text-rose-600 hover:underline font-medium">Cari Koordinat Otomatis</button>
                </div>
                <div id="geocodeStatus" class="text-xs text-slate-500 hidden"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Latitude</label>
                        <input id="locLat" type="number" step="0.0000001" name="latitude" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Longitude</label>
                        <input id="locLng" type="number" step="0.0000001" name="longitude" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <button type="submit" class="w-full py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-medium text-xs">Simpan Lokasi</button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@php
    $pageLocations = $locations->getCollection()->map(fn ($l) => [
        'id' => $l->id,
        'name' => $l->name,
        'code' => $l->code,
        'city' => $l->city,
        'country' => $l->country,
        'type' => $l->type,
        'lat' => $l->latitude,
        'lng' => $l->longitude,
    ])->values();
@endphp
<script>
    const pageLocations = @json($pageLocations);
    const locMap = L.map('locationsMap').setView([20, 20], 2);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(locMap);

    const markersById = {};
    const bounds = [];

    pageLocations.forEach(loc => {
        const marker = L.marker([loc.lat, loc.lng])
            .addTo(locMap)
            .bindPopup(`<strong>${loc.name}</strong> (${loc.code})<br>${loc.city}, ${loc.country}<br><small>${loc.type} &bull; ${loc.lat}, ${loc.lng}</small>`);
        marker.on('click', () => loadWeather(loc.lat, loc.lng, `${loc.name} — ${loc.city}, ${loc.country}`));
        markersById[loc.id] = { marker, loc };
        bounds.push([loc.lat, loc.lng]);
    });

    if (bounds.length > 0) {
        locMap.fitBounds(bounds, { padding: [25, 25] });
    }

    async function loadWeather(lat, lng, label) {
        const box = document.getElementById('weatherBox');
        const coords = document.getElementById('weatherCoords');
        document.getElementById('selectedLocationLabel').textContent = label;
        coords.textContent = `${lat}, ${lng}`;
        box.innerHTML = '<span class="text-slate-400">Memuat data cuaca...</span>';

        try {
            const res = await fetch(`{{ route('locations.weather') }}?latitude=${encodeURIComponent(lat)}&longitude=${encodeURIComponent(lng)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (!res.ok) {
                box.innerHTML = `<span class="text-amber-700">${json.message || 'Data cuaca tidak tersedia.'}</span>`;
                return;
            }
            const w = json.data;
            box.innerHTML = `
                <div class="flex items-center justify-between text-slate-800 font-medium pt-0.5">
                    <span>${w.condition}</span>
                    <span>${w.temperature_c}&deg;C &bull; Angin ${w.wind_speed_kmh} km/jam</span>
                </div>
            `;
        } catch (err) {
            box.innerHTML = '<span class="text-amber-700">Gagal terhubung ke layanan cuaca.</span>';
        }
    }

    function focusLocation(id, lat, lng, rowEl) {
        document.querySelectorAll('.location-row').forEach(r => r.classList.remove('bg-rose-100/70'));
        if (rowEl) rowEl.classList.add('bg-rose-100/70');

        locMap.flyTo([lat, lng], 10, { duration: 0.7 });
        const item = markersById[id];
        if (item) {
            item.marker.openPopup();
            loadWeather(lat, lng, `${item.loc.name} — ${item.loc.city}, ${item.loc.country}`);
        } else {
            loadWeather(lat, lng, `${lat}, ${lng}`);
        }
    }

    async function autoGeocode() {
        const q = [document.getElementById('locName').value, document.getElementById('locCity').value, document.getElementById('locCountry').value]
            .filter(Boolean).join(', ');
        const statusEl = document.getElementById('geocodeStatus');
        if (!q) {
            statusEl.textContent = 'Isi nama fasilitas atau kota terlebih dahulu.';
            statusEl.classList.remove('hidden');
            return;
        }
        statusEl.textContent = 'Mencari koordinat...';
        statusEl.classList.remove('hidden');
        try {
            const res = await fetch(`{{ route('locations.geocode') }}?query=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (!res.ok) {
                statusEl.textContent = json.message || 'Pencarian koordinat gagal.';
                return;
            }
            document.getElementById('locLat').value = json.data.latitude;
            document.getElementById('locLng').value = json.data.longitude;
            statusEl.textContent = `Ditemukan: ${json.data.display_name}`;
        } catch (err) {
            statusEl.textContent = 'Terjadi gangguan jaringan saat memanggil layanan geocoding.';
        }
    }
</script>
@endpush
