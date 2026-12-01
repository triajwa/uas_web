@extends('layouts.app')

@section('title', 'Dasbor')
@section('header', 'Dasbor Operasional')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
    <div class="bg-zinc-900 text-white rounded-2xl p-4 shadow-sm">
        <div class="text-xs text-zinc-400 font-medium">Total Pengiriman</div>
        <div class="mt-1 text-2xl font-extrabold">{{ $stats['total_shipments'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
        <div class="text-xs text-slate-500 font-medium">Dalam Perjalanan</div>
        <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ $stats['in_transit'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
        <div class="text-xs text-slate-500 font-medium">Terkirim</div>
        <div class="mt-1 text-2xl font-extrabold text-emerald-600">{{ $stats['delivered'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
        <div class="text-xs text-slate-500 font-medium">Terlambat (&ge; {{ $thresholdHours }}j)</div>
        <div class="mt-1 text-2xl font-extrabold text-rose-600">{{ $stats['delayed'] }}</div>
        <div class="text-[11px] text-slate-400">Rasio: {{ $stats['delay_rate'] }}%</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
        <div class="text-xs text-slate-500 font-medium">Exception Aktif</div>
        <div class="mt-1 text-2xl font-extrabold text-amber-600">{{ $stats['open_exceptions'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
        <div class="text-xs text-slate-500 font-medium">Ketepatan Waktu</div>
        <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ $stats['on_time_delivery_rate'] }}%</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-800 mb-4">Pengiriman Berdasarkan Status</h2>
        <div class="h-64">
            <canvas id="statusChart"></canvas>
        </div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-800 mb-4">Pengiriman Berdasarkan Kurir</h2>
        <div class="h-64">
            <canvas id="carrierChart"></canvas>
        </div>
    </div>
</div>

@if(auth()->user()->hasRole('admin', 'operator'))
<div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-semibold text-slate-800">Peta Posisi Paket Aktif</h2>
            <p class="text-xs text-slate-400">Menampilkan pengiriman yang sedang berjalan (paket selesai ada di menu Riwayat Selesai)</p>
        </div>
        <div class="flex items-center gap-3 text-[11px] font-medium text-slate-600">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-zinc-900"></span> Normal</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span> Terlambat</span>
        </div>
    </div>
    <div id="dashboardMap" class="w-full h-80 rounded-xl border border-slate-200 z-0"></div>
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">Pengiriman Terbaru</h2>
            <a href="{{ route('shipments.index') }}" class="text-xs text-rose-600 hover:underline font-semibold">Lihat semua &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nomor</th>
                        <th class="px-4 py-3">Rute</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">ETA / Keterlambatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentShipments as $shipment)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">
                                <a href="{{ route('shipments.show', $shipment) }}" class="text-rose-600 hover:underline font-semibold">{{ $shipment->shipment_number }}</a>
                                <div class="text-xs text-slate-400">{{ $shipment->carrier->name }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $shipment->originLocation->code }} &rarr; {{ $shipment->destinationLocation->code }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 text-xs rounded-full font-medium bg-slate-100 text-slate-700">{{ $shipment->current_status }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @if($shipment->is_delayed)
                                    <span class="px-2.5 py-0.5 text-xs rounded-full bg-rose-100 text-rose-700 font-medium">Terlambat +{{ $shipment->delay_hours }}j ({{ $shipment->delay_severity }})</span>
                                @else
                                    <span class="px-2.5 py-0.5 text-xs rounded-full bg-emerald-100 text-emerald-700 font-medium">Tepat Waktu</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada data pengiriman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-sm font-semibold text-slate-800">Exception Aktif</h2>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($openExceptions as $ex)
                <div class="p-4 space-y-1">
                    <div class="flex items-center justify-between">
                        <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="text-xs font-semibold text-rose-600 hover:underline">{{ $ex->shipment->shipment_number }}</a>
                        <span class="px-2 py-0.5 text-[11px] rounded-full font-semibold {{ $ex->severity === 'HIGH' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700' }}">{{ $ex->severity }}</span>
                    </div>
                    <div class="text-sm font-medium text-slate-800">{{ $ex->title }}</div>
                    <div class="text-xs text-slate-500">{{ $ex->exception_type }} &bull; {{ $ex->status }}</div>
                </div>
            @empty
                <div class="p-6 text-center text-sm text-slate-400">Tidak ada exception aktif.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const statusData = @json($stats['by_status']);
    const carrierData = @json($stats['by_carrier']);

    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(statusData),
            datasets: [{
                data: Object.values(statusData),
                backgroundColor: ['#18181b', '#e11d48', '#f59e0b', '#10b981', '#64748b', '#9f1239']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new Chart(document.getElementById('carrierChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(carrierData),
            datasets: [{
                label: 'Jumlah Pengiriman',
                data: Object.values(carrierData),
                backgroundColor: '#e11d48',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    @if(auth()->user()->hasRole('admin', 'operator'))
    const mapShipments = @json($mapShipments);
    const dashMap = L.map('dashboardMap').setView([20, 20], 2);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(dashMap);

    const dashBounds = [];
    mapShipments.forEach(s => {
        const color = s.is_delayed ? '#e11d48' : (s.status === 'DELIVERED' ? '#10b981' : '#18181b');
        const delayText = s.is_delayed ? `<div style="color:#e11d48;font-weight:600">Terlambat +${s.delay_hours}j</div>` : '';
        L.circleMarker([s.lat, s.lng], {
            radius: 8,
            color: '#ffffff',
            weight: 2,
            fillColor: color,
            fillOpacity: 0.95
        })
        .addTo(dashMap)
        .bindPopup(`
            <div style="font-size:12px;line-height:1.4">
                <a href="${s.url}" style="color:#e11d48;font-weight:700;text-decoration:underline">${s.shipment_number}</a>
                <div><strong>${s.status}</strong> &bull; ${s.carrier}</div>
                <div>${s.location_name}</div>
                ${delayText}
            </div>
        `);
        dashBounds.push([s.lat, s.lng]);
    });

    if (dashBounds.length > 0) {
        dashMap.fitBounds(dashBounds, { padding: [35, 35], maxZoom: 6 });
    }
    @endif
</script>
@endpush
