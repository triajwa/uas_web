<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIFTRA Logistics') — Platform Pelacakan Pengiriman Global</title>
    <link rel="icon" type="image/png" href="{{ asset('images/siftra-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
@php $unreadCount = auth()->user()->userNotifications()->whereNull('read_at')->count(); @endphp

<div class="min-h-screen flex flex-col md:flex-row">
    <!-- Mobile Topbar -->
    <div class="md:hidden bg-zinc-900 text-white px-4 py-3 flex items-center justify-between sticky top-0 z-40 border-b border-zinc-800">
        <a href="{{ route('landing') }}" class="bg-white rounded-lg px-2.5 py-1 flex items-center">
            <img src="{{ asset('images/siftra-logo.png') }}" alt="SIFTRA Logistics" class="h-7 w-auto object-contain">
        </a>
        <div class="flex items-center gap-2">
            @if(auth()->user()->hasRole('admin', 'operator'))
                <a href="{{ route('shipments.create') }}" class="px-3 py-1.5 rounded-full bg-rose-600 text-white text-xs font-semibold">
                    + Baru
                </a>
            @endif
            <button type="button" onclick="toggleMobileSidebar()" class="p-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-100" aria-label="Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Mobile Backdrop -->
    <div id="mobileBackdrop" onclick="toggleMobileSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

    <!-- Sidebar (Drawer on mobile, Sticky on desktop) -->
    <aside id="appSidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-zinc-900 text-zinc-100 flex-shrink-0 flex flex-col transform -translate-x-full transition-transform duration-200 md:translate-x-0 md:sticky md:top-0 md:h-screen">
        <a href="{{ route('landing') }}" class="px-4 py-4 border-b border-zinc-800 block hover:bg-zinc-800/40 transition">
            <div class="bg-white rounded-xl px-3 py-2 flex items-center justify-center shadow-sm">
                <img src="{{ asset('images/siftra-logo.png') }}" alt="SIFTRA Logistics" class="h-9 w-auto object-contain">
            </div>
        </a>

        <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('dashboard') ? 'bg-rose-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-zinc-800' }} transition">
                <span>Dasbor</span>
            </a>
            <a href="{{ route('shipments.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('shipments.*') && !request()->routeIs('shipments.history') ? 'bg-rose-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-zinc-800' }} transition">
                <span>Pengiriman</span>
            </a>
            <a href="{{ route('shipments.history') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('shipments.history') ? 'bg-rose-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-zinc-800' }} transition">
                <span>Riwayat Selesai</span>
            </a>
            <a href="{{ route('carriers.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('carriers.*') ? 'bg-rose-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-zinc-800' }} transition">
                <span>Kurir / Carrier</span>
            </a>
            <a href="{{ route('locations.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('locations.*') ? 'bg-rose-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-zinc-800' }} transition">
                <span>Lokasi & Hub</span>
            </a>
            <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl {{ request()->routeIs('notifications.*') ? 'bg-rose-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-zinc-800' }} transition">
                <span>Notifikasi</span>
                @if($unreadCount > 0)
                    <span class="px-2 py-0.5 text-xs rounded-full bg-rose-500 text-white font-semibold">{{ $unreadCount }}</span>
                @endif
            </a>

            @if(auth()->user()->isAdmin())
                <div class="pt-5 pb-1 px-3.5 text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Administrasi</div>
                <a href="{{ route('admin.users') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('admin.users') ? 'bg-rose-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-zinc-800' }} transition">
                    <span>Pengguna & Peran</span>
                </a>
                <a href="{{ route('admin.audit-logs') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('admin.audit-logs') ? 'bg-rose-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-zinc-800' }} transition">
                    <span>Log Audit</span>
                </a>
                <a href="{{ route('admin.settings') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('admin.settings') ? 'bg-rose-600 text-white font-semibold shadow-sm' : 'text-zinc-300 hover:bg-zinc-800' }} transition">
                    <span>Pengaturan Keterlambatan</span>
                </a>
            @endif
        </nav>

        <div class="p-4 border-t border-zinc-800 text-xs text-zinc-400">
            <div class="font-medium text-zinc-100 truncate">{{ auth()->user()->name }}</div>
            <div class="mt-0.5 uppercase tracking-wide text-rose-400 font-semibold">{{ auth()->user()->role }}</div>
            <div class="mt-3 flex gap-2">
                <a href="{{ route('landing') }}" class="px-3 py-1.5 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 transition">
                    Beranda
                </a>
                <form method="POST" action="{{ route('logout') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="w-full py-1.5 px-3 rounded-lg bg-zinc-800 hover:bg-rose-600 text-zinc-200 hover:text-white text-center transition">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white/95 backdrop-blur border-b border-slate-200/80 px-4 sm:px-6 py-3.5 sm:py-4 flex items-center justify-between md:sticky md:top-0 z-30">
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 truncate">@yield('header', 'Dasbor')</h1>
            <div class="hidden md:flex items-center gap-3">
                @if(auth()->user()->hasRole('admin', 'operator'))
                    <a href="{{ route('shipments.create') }}" class="inline-flex items-center px-4 py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold uppercase tracking-wide shadow-sm transition">
                        + Buat Pengiriman
                    </a>
                @endif
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 space-y-5 sm:space-y-6">
            @if(session('success'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                    <div class="font-semibold mb-1">Mohon periksa kembali input berikut:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<script>
    function toggleMobileSidebar() {
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('mobileBackdrop');
        sidebar.classList.toggle('-translate-x-full');
        backdrop.classList.toggle('hidden');
    }
</script>
@stack('scripts')
</body>
</html>
