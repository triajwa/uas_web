@extends('layouts.app')

@section('title', $shipment->shipment_number)
@section('header', 'Pengiriman ' . $shipment->shipment_number)

@section('content')
<!-- Ringkasan & Kartu Aturan ETA/Keterlambatan -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-xs text-slate-400 uppercase font-semibold">Rute & Kurir</div>
                <div class="text-lg font-bold text-slate-900">
                    {{ $shipment->originLocation->city }} ({{ $shipment->originLocation->code }})
                    &rarr;
                    {{ $shipment->destinationLocation->city }} ({{ $shipment->destinationLocation->code }})
                </div>
                <div class="text-sm text-slate-600">
                    {{ $shipment->carrier->name }} ({{ $shipment->carrier->mode }}) &bull; Kargo: {{ $shipment->cargo_type }} ({{ $shipment->weight_kg }} kg)
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">{{ $shipment->current_status }}</span>
                @if(auth()->user()->hasRole('admin', 'operator'))
                    <a href="{{ route('shipments.edit', $shipment) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium hover:bg-slate-50">Ubah</a>
                @endif
                @if(auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('Hapus pengiriman ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-medium hover:bg-rose-100">Hapus</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-3 border-t border-slate-100 text-sm">
            <div>
                <div class="text-xs text-slate-400">Pelanggan</div>
                <div class="font-medium text-slate-800">{{ $shipment->customer->name }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400">Jadwal Berangkat</div>
                <div class="font-medium text-slate-800">{{ $shipment->expected_departure_at->format('d M Y H:i') }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400">Target Tiba</div>
                <div class="font-medium text-slate-800">{{ $shipment->expected_arrival_at->format('d M Y H:i') }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-400">Perkiraan Tiba (ETA)</div>
                <div class="font-medium text-slate-800">{{ $shipment->estimated_arrival_at?->format('d M Y H:i') ?? '—' }}</div>
            </div>
        </div>
    </div>

    <!-- Kartu Aturan ETA & Keterlambatan -->
    <div class="bg-white rounded-xl border {{ $shipment->is_delayed ? 'border-rose-300 bg-rose-50/40' : 'border-emerald-200 bg-emerald-50/30' }} p-5 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">Evaluasi ETA & Keterlambatan</h2>
            @if($shipment->is_delayed)
                <span class="px-2.5 py-0.5 text-xs rounded-full bg-rose-100 text-rose-800 font-bold">TERLAMBAT ({{ $shipment->delay_severity }})</span>
            @else
                <span class="px-2.5 py-0.5 text-xs rounded-full bg-emerald-100 text-emerald-800 font-bold">SESUAI JADWAL</span>
            @endif
        </div>
        <div class="text-xs text-slate-600 space-y-1">
            <div><strong>Ambang Batas (Threshold):</strong> {{ $thresholdHours }} jam</div>
            <div><strong>Selisih Keterlambatan:</strong> {{ $shipment->delay_hours }} jam</div>
            <div class="pt-1 text-slate-700"><strong>Hasil Evaluasi:</strong> {{ $shipment->delay_reason }}</div>
        </div>

        <!-- Widget Cuaca Eksternal -->
        <div class="pt-3 border-t border-slate-200/70">
            <div class="text-xs font-semibold text-slate-700 mb-1">Informasi Cuaca ({{ $weatherLabel }})</div>
            @if($weather['ok'] ?? false)
                <div class="text-xs text-slate-600 flex items-center justify-between">
                    <span>{{ $weather['data']['condition'] }}</span>
                    <span class="font-semibold">{{ $weather['data']['temperature_c'] }}&deg;C &bull; Angin {{ $weather['data']['wind_speed_kmh'] }} km/jam</span>
                </div>
                <div class="text-[11px] text-slate-400 mt-1">Data cuaca bersifat informasional, bukan bukti prediksi keterlambatan.</div>
            @else
                <div class="text-xs text-amber-700">{{ $weather['error'] ?? 'Data cuaca tidak tersedia saat ini.' }}</div>
            @endif
        </div>
    </div>
</div>

<!-- Peta + Timeline -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Peta Leaflet -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">Peta Rute & Titik Pelacakan</h2>
            <span class="text-xs text-slate-400">OpenStreetMap + Leaflet.js</span>
        </div>
        <div id="shipmentMap" class="w-full h-80 rounded-lg border border-slate-200 z-0"></div>
    </div>

    <!-- Timeline Kronologis -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
        <h2 class="text-sm font-semibold text-slate-800">Riwayat Perjalanan (Timeline)</h2>
        <div class="space-y-4 max-h-80 overflow-y-auto pr-2">
            @forelse($shipment->trackingEvents as $event)
                @php $isEx = $event->event_type === 'EXCEPTION_LOGGED'; @endphp
                <div class="relative pl-6 border-l-2 {{ $isEx ? 'border-rose-400' : 'border-rose-500' }}">
                    <div class="absolute -left-[7px] top-1 w-3 h-3 rounded-full {{ $isEx ? 'bg-rose-500' : 'bg-rose-500' }}"></div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold {{ $isEx ? 'text-rose-700' : 'text-slate-800' }}">{{ $event->status }} &bull; {{ $event->event_type }}</span>
                        <span class="text-slate-400">{{ $event->occurred_at->format('d M Y H:i') }}</span>
                    </div>
                    <div class="text-xs font-medium text-slate-600">{{ $event->location_name }}</div>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $event->description }}</p>
                </div>
            @empty
                <div class="text-sm text-slate-400">Belum ada tracking event tercatat.</div>
            @endforelse
        </div>
    </div>
</div>

<!-- Aksi Operator/Admin: Tambah Tracking Event & Laporkan Exception -->
@if(auth()->user()->hasRole('admin', 'operator'))
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Tambah Tracking Event -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-800 mb-3">Tambah Tracking Event</h2>
        @if(empty($allowedNextStatuses) && in_array($shipment->current_status, config('cargotrace.terminal_statuses')))
            <p class="text-xs text-slate-500">Pengiriman sudah berada pada status akhir <strong>{{ $shipment->current_status }}</strong>. Perubahan status selanjutnya dikunci.</p>
        @else
            <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3 text-sm">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Status Berikutnya</label>
                        <select name="status" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="{{ $shipment->current_status }}">{{ $shipment->current_status }} (Tetap)</option>
                            @foreach($allowedNextStatuses as $nextStatus)
                                @if($nextStatus !== $shipment->current_status)
                                    <option value="{{ $nextStatus }}">{{ $nextStatus }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jenis Event</label>
                        <select name="event_type" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="STATUS_UPDATE">STATUS_UPDATE</option>
                            <option value="LOCATION_SCAN">LOCATION_SCAN</option>
                            <option value="CUSTOMS_CLEARANCE">CUSTOMS_CLEARANCE</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Hub / Lokasi (Opsional)</label>
                        <select name="location_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">Nama Lokasi Manual</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->city }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Lokasi</label>
                        <input type="text" name="location_name" placeholder="contoh: Transit Terusan Suez" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Waktu Kejadian</label>
                        <input type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Perbarui ETA (Opsional)</label>
                        <input type="datetime-local" name="estimated_arrival_at" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Deskripsi</label>
                    <input type="text" name="description" required placeholder="Detail checkpoint perjalanan..." class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium">Simpan Tracking Event</button>
            </form>
        @endif
    </div>

    <!-- Laporkan Exception -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-800 mb-3">Laporkan Kendala (Exception)</h2>
        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="space-y-3 text-sm">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Jenis Exception</label>
                    <select name="exception_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach(config('cargotrace.exception_types') as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tingkat Keparahan</label>
                    <select name="severity" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach(config('cargotrace.exception_severities') as $sev)
                            <option value="{{ $sev }}">{{ $sev }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Judul Kendala</label>
                <input type="text" name="title" required placeholder="Ringkasan singkat kendala" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Deskripsi</label>
                <textarea name="description" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-medium">Catat Exception</button>
        </form>
    </div>
</div>
@endif

<!-- Daftar Exception & Item Kargo -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
        <h2 class="text-sm font-semibold text-slate-800">Daftar Exception Pengiriman</h2>
        @forelse($shipment->exceptions as $ex)
            <div class="p-3.5 rounded-lg border border-slate-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800">{{ $ex->title }}</span>
                    <span class="px-2 py-0.5 text-[11px] rounded-full font-semibold {{ $ex->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                        {{ $ex->status }} &bull; {{ $ex->severity }}
                    </span>
                </div>
                <div class="text-xs text-slate-600">{{ $ex->description }}</div>
                <div class="text-[11px] text-slate-400">
                    Jenis: {{ $ex->exception_type }} &bull; Terdeteksi: {{ $ex->detected_at->format('d M Y H:i') }}
                    @if($ex->resolved_at)
                        &bull; Selesai: {{ $ex->resolved_at->format('d M Y H:i') }}
                    @endif
                </div>
                @if(auth()->user()->hasRole('admin', 'operator') && $ex->status !== 'RESOLVED')
                    <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="flex flex-wrap gap-2 pt-2 border-t border-slate-100 text-xs">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="rounded border border-slate-300 px-2 py-1">
                            <option value="OPEN" @selected($ex->status === 'OPEN')>OPEN</option>
                            <option value="INVESTIGATING" @selected($ex->status === 'INVESTIGATING')>INVESTIGATING</option>
                            <option value="RESOLVED">RESOLVED</option>
                        </select>
                        <input type="text" name="resolution_notes" placeholder="Catatan penyelesaian..." class="flex-1 rounded border border-slate-300 px-2 py-1">
                        <button type="submit" class="px-3 py-1 rounded bg-slate-900 text-white font-medium">Perbarui</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="text-sm text-slate-400">Tidak ada exception pada pengiriman ini.</div>
        @endforelse
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
        @php $totalDeclaredUsd = (float) $shipment->items->sum('declared_value_usd'); @endphp
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold text-slate-800">Daftar Barang Kargo</h2>
            @if($totalDeclaredUsd > 0)
                <button type="button" onclick="convertCargoValue({{ $totalDeclaredUsd }})"
                        class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-rose-50 hover:text-rose-700 text-[11px] font-semibold text-slate-600 transition">
                    Konversi Nilai (${{ number_format($totalDeclaredUsd, 2) }})
                </button>
            @endif
        </div>
        @if($totalDeclaredUsd > 0)
            <div id="cargoCurrencyConversion" class="hidden rounded-lg bg-slate-50 border border-slate-200/80 px-3 py-2 text-xs text-slate-600"></div>
        @endif
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase">
                <tr>
                    <th class="px-3 py-2">Deskripsi</th>
                    <th class="px-3 py-2">SKU</th>
                    <th class="px-3 py-2">Jml</th>
                    <th class="px-3 py-2">Berat</th>
                    <th class="px-3 py-2">Nilai</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($shipment->items as $item)
                    <tr>
                        <td class="px-3 py-2 font-medium text-slate-800">{{ $item->description }}</td>
                        <td class="px-3 py-2 text-slate-500">{{ $item->sku ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $item->quantity }}</td>
                        <td class="px-3 py-2">{{ $item->weight_kg }} kg</td>
                        <td class="px-3 py-2">${{ number_format($item->declared_value_usd ?? 0, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-4 text-center text-slate-400">Belum ada rincian barang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
@php
    $mapEvents = $shipment->trackingEvents
        ->filter(fn ($e) => $e->latitude && $e->longitude)
        ->map(fn ($e) => [
            'lat' => $e->latitude,
            'lng' => $e->longitude,
            'status' => $e->status,
            'location' => $e->location_name,
            'time' => $e->occurred_at->format('d M Y H:i'),
        ])
        ->values();
@endphp
<script>
    const origin = {
        lat: {{ $shipment->originLocation->latitude }},
        lng: {{ $shipment->originLocation->longitude }},
        label: @json($shipment->originLocation->name . ' (' . $shipment->originLocation->city . ')')
    };
    const destination = {
        lat: {{ $shipment->destinationLocation->latitude }},
        lng: {{ $shipment->destinationLocation->longitude }},
        label: @json($shipment->destinationLocation->name . ' (' . $shipment->destinationLocation->city . ')')
    };
    const events = @json($mapEvents);

    const map = L.map('shipmentMap').setView([origin.lat, origin.lng], 3);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    const bounds = [];
    const routePoints = [];

    L.marker([origin.lat, origin.lng]).addTo(map).bindPopup(`<strong>Asal:</strong> ${origin.label}`);
    bounds.push([origin.lat, origin.lng]);
    routePoints.push([origin.lat, origin.lng]);

    events.forEach(ev => {
        L.circleMarker([ev.lat, ev.lng], { radius: 6, color: '#e11d48', fillColor: '#fb7185', fillOpacity: 0.9 })
            .addTo(map)
            .bindPopup(`<strong>${ev.status}</strong><br>${ev.location}<br><small>${ev.time}</small>`);
        bounds.push([ev.lat, ev.lng]);
        routePoints.push([ev.lat, ev.lng]);
    });

    L.marker([destination.lat, destination.lng]).addTo(map).bindPopup(`<strong>Tujuan:</strong> ${destination.label}`);
    bounds.push([destination.lat, destination.lng]);
    routePoints.push([destination.lat, destination.lng]);

    if (routePoints.length >= 2) {
        L.polyline(routePoints, { color: '#e11d48', weight: 3, dashArray: '6, 6' }).addTo(map);
    }
    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [30, 30] });
    }

    async function convertCargoValue(usdAmount) {
        const box = document.getElementById('cargoCurrencyConversion');
        if (!box) return;
        box.classList.remove('hidden');
        box.textContent = 'Mengambil kurs mata uang terkini...';
        try {
            const res = await fetch(`{{ route('external.currency') }}?base=USD&symbols=IDR,EUR,SGD&amount=${encodeURIComponent(usdAmount)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (!res.ok) {
                box.textContent = json.message || 'Gagal mengonversi nilai kargo.';
                return;
            }
            const r = json.data.rates || {};
            const idr = Number(r.IDR || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
            const eur = Number(r.EUR || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            const sgd = Number(r.SGD || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            box.textContent = `Estimasi (${json.data.date}): Rp ${idr} • € ${eur} • S$ ${sgd}`;
        } catch (err) {
            box.textContent = 'Gagal terhubung ke layanan kurs mata uang.';
        }
    }
</script>
@endpush
