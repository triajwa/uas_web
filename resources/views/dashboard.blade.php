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

<!-- Integrasi Eksternal: Kurs Mata Uang & Berita Logistik -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Widget Kurs & Konverter Mata Uang -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Kurs & Konverter Mata Uang</h2>
                <p id="currencyMeta" class="text-xs text-slate-400">Referensi nilai tukar kargo &bull; Frankfurter (ECB)</p>
            </div>
            <button type="button" onclick="loadCurrencyRates()" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-600 transition">
                Segarkan
            </button>
        </div>

        <form onsubmit="event.preventDefault(); loadCurrencyRates();" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-xs">
            <div class="sm:col-span-4">
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Jumlah</label>
                <input id="currencyAmount" type="number" step="0.01" min="0.01" value="100" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-rose-500 focus:outline-none">
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Dari</label>
                <select id="currencyBase" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                    @foreach(['USD', 'IDR', 'EUR', 'SGD', 'MYR', 'GBP', 'JPY', 'CNY', 'AUD'] as $code)
                        <option value="{{ $code }}" @selected($code === 'USD')>{{ $code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-1 flex items-end justify-center">
                <button type="button" onclick="swapCurrencies()" title="Tukar mata uang"
                        class="w-full sm:w-auto px-2.5 py-2 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 font-semibold">
                    &harr;
                </button>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-medium text-slate-500 mb-1">Ke</label>
                <select id="currencyTarget" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                    @foreach(['IDR', 'USD', 'EUR', 'SGD', 'MYR', 'GBP', 'JPY', 'CNY', 'AUD'] as $code)
                        <option value="{{ $code }}" @selected($code === 'IDR')>{{ $code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex items-end">
                <button type="submit" class="w-full py-2 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold transition">
                    Hitung
                </button>
            </div>
        </form>

        <div id="currencyResultBox" class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 text-xs text-slate-500">
            Memuat kurs mata uang terkini...
        </div>

        <div id="currencyRatesGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs"></div>
    </div>

    <!-- Widget Berita Logistik & Pelabuhan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Berita Logistik & Pelabuhan</h2>
                <p id="newsMeta" class="text-xs text-slate-400">Berita terkini rantai pasok &bull; Google News RSS</p>
            </div>
            <button type="button" onclick="loadLogisticsNews()" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-600 transition">
                Segarkan
            </button>
        </div>

        <form onsubmit="event.preventDefault(); loadLogisticsNews();" class="flex gap-2 text-xs">
            <input id="newsQueryInput" type="text" value="logistik pelabuhan pengiriman kargo" placeholder="Cari topik berita (mis. bea cukai, pelabuhan)..."
                   class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-rose-500 focus:outline-none">
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold transition">
                Cari
            </button>
        </form>

        <div class="flex flex-wrap gap-1.5 text-[11px]">
            @foreach([
                'logistik pelabuhan pengiriman kargo' => 'Logistik & Kargo',
                'pelabuhan indonesia kontainer' => 'Pelabuhan Indonesia',
                'ekspor impor perdagangan maritim' => 'Ekspor & Maritim',
                'bea cukai rantai pasok' => 'Bea Cukai',
            ] as $qVal => $qLabel)
                <button type="button" onclick="selectNewsTopic(@js($qVal))"
                        class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-rose-50 hover:text-rose-700 text-slate-600 font-medium transition">
                    {{ $qLabel }}
                </button>
            @endforeach
        </div>

        <div id="newsFeedBox" class="divide-y divide-slate-100 max-h-72 overflow-y-auto pr-1 text-xs">
            <div class="py-6 text-center text-slate-400">Memuat berita logistik terkini...</div>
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

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function swapCurrencies() {
        const baseEl = document.getElementById('currencyBase');
        const targetEl = document.getElementById('currencyTarget');
        const temp = baseEl.value;
        baseEl.value = targetEl.value;
        targetEl.value = temp;
        loadCurrencyRates();
    }

    async function loadCurrencyRates() {
        const amount = parseFloat(document.getElementById('currencyAmount').value) || 1;
        const base = document.getElementById('currencyBase').value;
        const target = document.getElementById('currencyTarget').value;
        const resultBox = document.getElementById('currencyResultBox');
        const ratesGrid = document.getElementById('currencyRatesGrid');
        const metaEl = document.getElementById('currencyMeta');

        const defaultSymbols = ['IDR', 'USD', 'EUR', 'SGD', 'MYR', 'GBP', 'JPY', 'CNY'];
        const symbols = Array.from(new Set([target, ...defaultSymbols])).filter(c => c !== base);

        resultBox.innerHTML = '<span class="text-slate-400">Memuat kurs mata uang...</span>';

        try {
            const url = `{{ route('external.currency') }}?base=${encodeURIComponent(base)}&symbols=${encodeURIComponent(symbols.join(','))}&amount=${encodeURIComponent(amount)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();

            if (!res.ok) {
                resultBox.innerHTML = `<span class="text-amber-700">${escapeHtml(json.message || 'Data kurs mata uang tidak tersedia.')}</span>`;
                ratesGrid.innerHTML = '';
                return;
            }

            const d = json.data;
            const converted = d.rates?.[target] ?? amount;
            const unitRate = d.unit_rates?.[target] ?? 1;

            metaEl.textContent = `Pembaruan kurs: ${d.date} • ${d.provider}`;
            resultBox.innerHTML = `
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <div class="text-slate-900 font-bold text-sm">
                        ${Number(d.amount).toLocaleString('id-ID', { maximumFractionDigits: 2 })} ${escapeHtml(d.base)}
                        =
                        <span class="text-rose-600">${Number(converted).toLocaleString('id-ID', { maximumFractionDigits: 2 })} ${escapeHtml(target)}</span>
                    </div>
                    <div class="text-[11px] text-slate-500 font-mono">
                        1 ${escapeHtml(d.base)} = ${Number(unitRate).toLocaleString('id-ID', { maximumFractionDigits: 4 })} ${escapeHtml(target)}
                    </div>
                </div>
            `;

            const rateEntries = Object.entries(d.unit_rates || {}).slice(0, 6);
            ratesGrid.innerHTML = rateEntries.map(([code, rate]) => `
                <div class="rounded-lg border border-slate-200/80 px-2.5 py-2 bg-white">
                    <div class="text-[11px] text-slate-400 font-medium">1 ${escapeHtml(d.base)} &rarr; ${escapeHtml(code)}</div>
                    <div class="font-bold text-slate-800 font-mono mt-0.5">${Number(rate).toLocaleString('id-ID', { maximumFractionDigits: 4 })}</div>
                </div>
            `).join('');
        } catch (err) {
            resultBox.innerHTML = '<span class="text-amber-700">Gagal terhubung ke layanan kurs mata uang.</span>';
            ratesGrid.innerHTML = '';
        }
    }

    function selectNewsTopic(topic) {
        document.getElementById('newsQueryInput').value = topic;
        loadLogisticsNews();
    }

    async function loadLogisticsNews() {
        const query = document.getElementById('newsQueryInput').value.trim();
        const feedBox = document.getElementById('newsFeedBox');
        const metaEl = document.getElementById('newsMeta');

        feedBox.innerHTML = '<div class="py-6 text-center text-slate-400">Memuat berita logistik...</div>';

        try {
            const url = `{{ route('external.news') }}?query=${encodeURIComponent(query)}&limit=6`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();

            if (!res.ok) {
                feedBox.innerHTML = `<div class="py-4 text-amber-700">${escapeHtml(json.message || 'Data berita tidak tersedia.')}</div>`;
                return;
            }

            const d = json.data;
            metaEl.textContent = `Topik: "${d.query}" • ${d.provider}`;

            feedBox.innerHTML = (d.articles || []).map(article => `
                <a href="${escapeHtml(article.url)}" target="_blank" rel="noopener noreferrer"
                   class="block py-2.5 hover:bg-slate-50 rounded-lg px-2 -mx-2 transition group">
                    <div class="font-medium text-slate-800 group-hover:text-rose-600 leading-snug line-clamp-2">
                        ${escapeHtml(article.title)}
                    </div>
                    <div class="mt-1 flex items-center justify-between text-[11px] text-slate-400">
                        <span class="font-medium text-slate-500">${escapeHtml(article.source)}</span>
                        <span>${escapeHtml(article.published_human || '')}</span>
                    </div>
                </a>
            `).join('');
        } catch (err) {
            feedBox.innerHTML = '<div class="py-4 text-amber-700">Gagal terhubung ke layanan berita.</div>';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadCurrencyRates();
        loadLogisticsNews();
    });
</script>
@endpush
