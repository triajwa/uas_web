<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIFTRA Logistics — Platform Visibilitas & Pelacakan Pengiriman Global</title>
    <link rel="icon" type="image/png" href="{{ asset('images/siftra-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased">

<!-- Navbar -->
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200/80">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
        <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
            <img src="{{ asset('images/siftra-logo.png') }}" alt="SIFTRA Logistics" class="h-10 w-auto object-contain">
        </a>

        <nav class="hidden md:flex items-center gap-7 text-xs font-medium text-slate-600 uppercase tracking-wider">
            <a href="#tentang" class="hover:text-rose-600 transition">Tentang</a>
            <a href="#fitur" class="hover:text-rose-600 transition">Fitur</a>
            <a href="#alur" class="hover:text-rose-600 transition">Alur Proses</a>
            <a href="#mitra" class="hover:text-rose-600 transition">Kurir & Data</a>
        </nav>

        <div class="flex items-center gap-2.5">
            @auth
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold uppercase tracking-wide shadow-sm transition">
                    Buka Dasbor
                </a>
            @else
                <a href="{{ route('register') }}" class="hidden sm:inline-block px-3.5 py-2 text-xs font-semibold text-slate-700 hover:text-rose-600 transition">
                    Daftar
                </a>
                <a href="{{ route('login') }}" class="px-4 sm:px-5 py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold uppercase tracking-wide shadow-sm transition">
                    Masuk
                </a>
            @endauth
            <button type="button" onclick="document.getElementById('mobileLandingNav').classList.toggle('hidden')"
                    class="md:hidden p-2 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100" aria-label="Menu">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </div>
    </div>
    <!-- Mobile Nav -->
    <div id="mobileLandingNav" class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-2 text-xs font-semibold text-slate-700 uppercase tracking-wider">
        <a href="#tentang" onclick="document.getElementById('mobileLandingNav').classList.add('hidden')" class="block py-1.5 hover:text-rose-600">Tentang</a>
        <a href="#fitur" onclick="document.getElementById('mobileLandingNav').classList.add('hidden')" class="block py-1.5 hover:text-rose-600">Fitur</a>
        <a href="#alur" onclick="document.getElementById('mobileLandingNav').classList.add('hidden')" class="block py-1.5 hover:text-rose-600">Alur Proses</a>
        <a href="#mitra" onclick="document.getElementById('mobileLandingNav').classList.add('hidden')" class="block py-1.5 hover:text-rose-600">Kurir & Data</a>
        @guest
            <a href="{{ route('register') }}" class="block py-1.5 text-rose-600">Daftar Akun Pelanggan</a>
        @endguest
    </div>
</header>

<!-- Hero Section -->
<section id="tentang" class="relative overflow-hidden bg-white pt-8 sm:pt-10 pb-12 sm:pb-14">
    <!-- Background Image + Left White Fade Overlay (matching reference style) -->
    <div class="absolute inset-0 z-0">
        <img src="{{ asset('images/hero-port.jpg') }}" alt="Pelabuhan Kontainer CargoTrace"
             class="w-full h-full object-cover object-center lg:object-right">
        <div class="absolute inset-0 bg-gradient-to-b sm:bg-gradient-to-r from-white/95 via-white/90 sm:via-45% to-white/40 sm:to-white/10"></div>
        <div class="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-slate-100 to-transparent"></div>
    </div>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center min-h-[420px]">
            <!-- Left Copy -->
            <div class="lg:col-span-6 space-y-5">
                <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900 leading-[1.12]">
                    Pelacakan Pengiriman Global Tanpa
                    <span class="text-rose-600">Keterlambatan</span>
                    atau <span class="text-rose-600">Kehilangan Jejak</span>
                </h1>
                <p class="text-sm sm:text-base text-slate-600 max-w-lg leading-relaxed">
                    Kendali penuh di setiap tahap perjalanan kargo. Pantau status pengiriman, peta rute pelabuhan dunia, evaluasi ETA otomatis, dan penanganan exception dalam satu platform terpusat.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold uppercase tracking-wider shadow-md shadow-rose-600/20 transition">
                            Masuk ke Dasbor &rarr;
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold uppercase tracking-wider shadow-md shadow-rose-600/20 transition">
                            Mulai Lacak Sekarang &rarr;
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-white/90 backdrop-blur border border-slate-300 hover:border-slate-400 text-slate-800 text-xs font-semibold transition">
                            Daftar Pelanggan
                        </a>
                    @endauth
                </div>
            </div>

            <!-- Right Floating Badges over Port Photo -->
            <div class="lg:col-span-6 flex flex-col items-end justify-between gap-6 py-4">
                <div class="bg-white/95 backdrop-blur rounded-2xl p-4 shadow-xl border border-white/60 text-center min-w-[140px]">
                    <div class="text-rose-600 font-extrabold text-xl">{{ number_format($stats['locations']) }}+</div>
                    <div class="text-[11px] font-medium text-slate-600 leading-tight mt-0.5">Pelabuhan & Hub<br>Terdaftar Global</div>
                </div>

                <div class="flex items-center gap-3 bg-white/90 backdrop-blur rounded-full pl-4 pr-2 py-2 shadow-xl border border-white/60">
                    <div class="text-xs text-slate-700">
                        <span class="font-bold text-slate-900">Live Tracking</span> &bull; Threshold {{ $stats['threshold'] }}j
                    </div>
                    <a href="{{ route('login') }}" class="w-10 h-10 rounded-full bg-rose-600 hover:bg-rose-500 flex items-center justify-center text-white font-bold shadow transition" title="Buka Pelacakan">
                        &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- 3-Card Bento Strip Overlapping Bottom Hero -->
        <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-zinc-900 text-white p-6 shadow-lg flex flex-col justify-between">
                <div class="text-3xl font-extrabold">{{ number_format($stats['locations']) }}+</div>
                <div class="mt-2 text-sm font-semibold">Pelabuhan & Hub Terdaftar</div>
                <p class="mt-1 text-xs text-zinc-400">Didukung koordinat WGS84 resmi World Port Index & OpenStreetMap.</p>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-slate-800">Standar Rekayasa Sistem:</span>
                    <span class="w-7 h-7 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center text-xs font-bold">&#10003;</span>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 text-xs font-medium text-slate-600 flex flex-wrap gap-2">
                    <span>RBAC</span> &bull;
                    <span>Sanctum API</span> &bull;
                    <span>Audit Trail</span> &bull;
                    <span>PHPUnit</span>
                </div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between text-[11px] font-semibold">
                    <span class="text-rose-600">Created</span>
                    <span class="flex-1 mx-2 h-px bg-rose-200"></span>
                    <span class="text-slate-500">In Transit</span>
                    <span class="flex-1 mx-2 h-px bg-slate-200"></span>
                    <span class="text-emerald-600">Delivered</span>
                </div>
                <div class="mt-4 text-sm font-semibold text-slate-800">
                    Kontrol end-to-end di setiap tahap pengiriman kargo.
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Partner / Carrier Strip -->
<section id="mitra" class="bg-white border-y border-slate-200/80 py-6">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-wrap items-center justify-between gap-6">
        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Ekosistem & Kurir</span>
        <div class="flex flex-wrap items-center gap-8 text-sm font-bold text-slate-500 tracking-tight">
            <span>MAERSK LINE</span>
            <span>SINGAPORE AIRLINES CARGO</span>
            <span>DHL GLOBAL</span>
            <span>OPENSTREETMAP</span>
            <span>OPEN-METEO</span>
        </div>
    </div>
</section>

<!-- Smart Visibility Section -->
<section id="fitur" class="py-16 bg-white">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-10">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-center">
            <div class="lg:col-span-2 space-y-4">
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 leading-tight">
                    Visibilitas Cerdas<br>untuk Bisnis Logistik Anda
                </h2>
                <div>
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                        Coba Demo Aplikasi +
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-xs space-y-2">
                <div class="text-slate-400">Parameter Skenario Aktif</div>
                <div class="flex items-center justify-between font-bold text-slate-900 text-sm">
                    <span>Threshold Keterlambatan</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700">{{ $stats['threshold'] }} Jam</span>
                </div>
                <div class="text-slate-500">Severity: 0–6j LOW &bull; &gt;6–24j MEDIUM &bull; &gt;24j HIGH</div>
                <div class="pt-2 border-t border-slate-100 text-slate-600">
                    Pemantauan real-time dengan validasi aturan bisnis di server.
                </div>
            </div>
        </div>

        <!-- 4 Feature Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">01</div>
                <h3 class="font-semibold text-sm text-slate-900">Peta Rute & Pelabuhan</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Visualisasi Leaflet.js + OpenStreetMap dari pelabuhan asal, checkpoint transit, hingga tujuan.</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">02</div>
                <h3 class="font-semibold text-sm text-slate-900">Timeline Historis</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Tracking event bersifat append-only dengan validasi urutan waktu dan transisi status.</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">03</div>
                <h3 class="font-semibold text-sm text-slate-900">Deteksi Delay & Cuaca</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Evaluasi ETA deterministik terhadap target tiba serta informasi cuaca lokasi via Open-Meteo.</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">04</div>
                <h3 class="font-semibold text-sm text-slate-900">Manajemen Exception</h3>
                <p class="text-xs text-slate-500 leading-relaxed">Pencatatan kendala (Customs Hold, Weather Delay, dll.) dari status OPEN hingga RESOLVED.</p>
            </div>
        </div>

        <!-- Additional Services Pills -->
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="text-slate-500 font-medium mr-2">Kemampuan Tambahan:</span>
            <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-slate-700">REST API (Sanctum)</span>
            <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-slate-700">Auto-Geocode Nominatim</span>
            <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-slate-700">Kurs Mata Uang (Frankfurter)</span>
            <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-slate-700">Berita Logistik (News RSS)</span>
            <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-slate-700">Audit Log Sistem</span>
            <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-slate-700">Notifikasi Pelanggan</span>
        </div>
    </div>
</section>

<!-- End-to-End Process Section -->
<section id="alur" class="py-16 bg-white border-t border-slate-200/80">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-5 space-y-4">
                <h2 class="text-3xl font-extrabold text-slate-900 leading-tight">
                    Alur Logistik<br>End-to-End Terpadu
                </h2>
                <p class="text-sm text-slate-600">
                    Dirancang dengan pemisahan peran yang jelas antara <strong>Administrator</strong>, <strong>Logistics Operator</strong>, dan <strong>Pelanggan</strong>.
                </p>
                <div class="grid grid-cols-3 gap-3 pt-2">
                    <div class="rounded-xl bg-slate-900 text-white p-4 text-center">
                        <div class="text-xs text-slate-400">01</div>
                        <div class="text-xs font-bold mt-1">Admin</div>
                    </div>
                    <div class="rounded-xl bg-slate-900 text-white p-4 text-center">
                        <div class="text-xs text-slate-400">02</div>
                        <div class="text-xs font-bold mt-1">Operator</div>
                    </div>
                    <div class="rounded-xl bg-slate-900 text-white p-4 text-center">
                        <div class="text-xs text-slate-400">03</div>
                        <div class="text-xs font-bold mt-1">Pelanggan</div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7 relative overflow-hidden rounded-3xl bg-slate-50 border border-slate-200 p-7 sm:p-8">
                <div class="absolute -right-12 -bottom-12 w-48 h-48 rounded-full bg-rose-500/20 blur-2xl"></div>
                <h3 class="text-lg font-bold text-slate-900 mb-5">Proses End-to-End SIFTRA Logistics</h3>
                <ul class="space-y-4 text-sm text-slate-700 relative z-10">
                    <li class="flex items-start gap-3">
                        <span class="mt-1.5 w-2 h-2 rounded-full bg-rose-600 flex-shrink-0"></span>
                        <span><strong>Registrasi & Manifest:</strong> Operator membuat pengiriman, memilih pelabuhan asal/tujuan, dan mencatat item kargo.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-1.5 w-2 h-2 rounded-full bg-rose-600 flex-shrink-0"></span>
                        <span><strong>Update Checkpoint & Peta:</strong> Setiap perpindahan status (`BOOKED` &rarr; `PICKED_UP` &rarr; `IN_TRANSIT`) tampil di timeline & peta.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-1.5 w-2 h-2 rounded-full bg-rose-600 flex-shrink-0"></span>
                        <span><strong>Evaluasi ETA & Exception:</strong> Sistem mendeteksi keterlambatan dan mencatat kendala bea cukai atau cuaca secara transparan.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-1.5 w-2 h-2 rounded-full bg-rose-600 flex-shrink-0"></span>
                        <span><strong>Pengiriman Selesai (`DELIVERED`):</strong> Status akhir terkunci aman dan pelanggan menerima notifikasi resmi.</span>
                    </li>
                </ul>
                <div class="mt-6 flex justify-end relative z-10">
                    <a href="{{ route('login') }}" class="w-11 h-11 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center font-bold shadow-md transition">
                        &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- Bottom KPI Strip -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 pt-8 border-t border-slate-200 text-sm">
            <div>
                <div class="text-2xl font-extrabold text-slate-900">100%</div>
                <div class="text-xs text-slate-500">Validasi aturan di backend</div>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900">24/7</div>
                <div class="text-xs text-slate-500">Akses web & REST API</div>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900">{{ number_format($stats['locations']) }}+</div>
                <div class="text-xs text-slate-500">Pelabuhan & hub global</div>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900">3 Peran</div>
                <div class="text-xs text-slate-500">Admin, Operator & Pelanggan</div>
            </div>
        </div>
    </div>
</section>

<footer class="bg-slate-900 text-slate-400 py-6 text-center text-xs">
    &copy; {{ date('Y') }} SIFTRA Logistics &mdash; Global Shipment Visibility & Tracking Platform (Powered by CargoTrace)
</footer>

</body>
</html>
