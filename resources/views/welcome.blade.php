@extends('layouts.app')

@section('title', 'Pantau Lampung Timur — Smart CCTV Monitoring')
@section('bodyClass', 'bg-gray-950 text-white')

@push('head')
    @vite(['resources/js/welcome.js'])
@endpush

@section('content')
<header class="fixed top-0 left-0 right-0 z-50 border-b border-white/10 bg-gray-950/90 backdrop-blur-md">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        <a href="/" class="flex items-center gap-2">
            <img src="{{ asset('images/logo-lamtim.png') }}" alt="Logo" class="h-8 w-8 object-contain">
            <span class="text-lg font-bold">Pantau Lampung Timur</span>
        </a>
        <div class="flex items-center gap-3">
            <span id="live-clock" class="text-sm font-mono font-semibold text-gray-300 tabular-nums tracking-wider">--:--:--</span>
            <button onclick="toggleTheme()" class="p-2 text-gray-300 hover:text-white" aria-label="Toggle theme">
                <svg class="w-5 h-5 theme-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                <svg class="w-5 h-5 theme-icon hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
            </button>
        </div>
        <div class="flex items-center gap-4">
            <button id="nav-toggle" class="lg:hidden p-2 text-gray-300 hover:text-white" aria-label="Toggle menu">
                <svg id="nav-icon-open" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg id="nav-icon-close" class="w-6 h-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <nav id="nav-menu" class="hidden lg:flex items-center gap-4">
                <a href="#map-section" class="px-4 py-2 text-sm font-medium text-gray-300 hover:text-white transition-colors">Peta</a>
                <a href="/nvr" class="px-4 py-2 text-sm font-medium text-gray-300 hover:text-white transition-colors">NVR View</a>
                @if($cameras->count() > 0)
                <a href="#live-grid" class="px-4 py-2 text-sm font-medium text-gray-300 hover:text-white transition-colors">Live</a>
                @endif
                @auth
                    <a href="{{ url('/dashboard') }}" class="px-4 py-2 text-sm font-medium text-white rounded-lg bg-blue-600 hover:bg-blue-500 transition-colors">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 text-sm font-medium text-white rounded-lg bg-blue-600 hover:bg-blue-500 transition-colors">Login</a>
                @endauth
            </nav>
        </div>
    </div>
    <div id="nav-mobile" class="hidden lg:hidden border-t border-white/10 bg-gray-950/95 backdrop-blur-md">
        <div class="px-4 py-3 space-y-1">
            <a href="#map-section" class="block px-3 py-2 rounded-lg text-sm text-gray-300 hover:text-white hover:bg-white/5" onclick="closeNav()">Peta</a>
            <a href="/nvr" class="block px-3 py-2 rounded-lg text-sm text-gray-300 hover:text-white hover:bg-white/5" onclick="closeNav()">NVR View</a>
            @if($cameras->count() > 0)
            <a href="#live-grid" class="block px-3 py-2 rounded-lg text-sm text-gray-300 hover:text-white hover:bg-white/5" onclick="closeNav()">Live</a>
            @endif
            @auth
                <a href="{{ url('/dashboard') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-white bg-blue-600 text-center" onclick="closeNav()">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-white bg-blue-600 text-center" onclick="closeNav()">Login</a>
            @endauth
        </div>
    </div>
</header>

<main>
    <section id="hero-section" class="relative py-16 sm:py-20 border-b border-white/10 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-blue-900/20 via-gray-950 to-gray-950 pointer-events-none"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-500/20 border border-blue-500/30 text-blue-400 text-xs font-medium mb-4 backdrop-blur-sm">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                Smart CCTV Platform
            </div>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold tracking-tight text-white">Pantau Lampung Timur</h1>
            <p class="mt-3 text-base text-gray-300 max-w-2xl mx-auto">Pantau seluruh wilayah Lampung Timur secara real-time.</p>
            <div class="mt-6 flex items-center justify-center gap-3">
                @auth
                    <a href="{{ url('/dashboard') }}" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-500 rounded-lg text-sm font-medium transition-colors">Dashboard</a>
                @endauth
                <a href="#map-section" class="px-5 py-2.5 bg-white/10 hover:bg-white/20 rounded-lg text-sm font-medium transition-colors">Lihat Peta</a>
            </div>
            <div class="mt-8 flex items-center justify-center gap-4 sm:gap-6">
                <div class="text-center">
                    <p class="text-2xl sm:text-3xl font-bold text-white">{{ $cameras->count() }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">Total Kamera</p>
                </div>
                <div class="w-px h-10 bg-white/10"></div>
                <div class="text-center">
                    <p class="text-2xl sm:text-3xl font-bold text-green-400">{{ $cameras->where('status', 'ONLINE')->count() }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">Online</p>
                </div>
                <div class="w-px h-10 bg-white/10"></div>
                <div class="text-center">
                    <p class="text-2xl sm:text-3xl font-bold text-red-400">{{ $cameras->where('status', 'OFFLINE')->count() }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">Offline</p>
                </div>
                <div class="w-px h-10 bg-white/10"></div>
                <div class="text-center">
                    <p class="text-2xl sm:text-3xl font-bold text-blue-400">{{ $cameras->pluck('kecamatan')->filter()->unique()->count() }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">Wilayah</p>
                </div>
            </div>
        </div>
    </section>

    <section id="map-section" class="rounded-xl overflow-hidden mx-4 sm:mx-6 lg:mx-8 my-6" style="position: relative; height: 60vh;">
        <div id="hero-map" class="absolute inset-0" style="isolation: isolate;"></div>
    </section>

    @if($cameras->count() > 0)
    <section id="live-grid" class="py-12 border-t border-white/10 mx-4 sm:mx-6 lg:mx-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-2xl font-bold">Live Cameras</h2>
                <p class="text-sm text-gray-400 mt-1">Pilih kamera untuk melihat tampilan langsung</p>
            </div>
            <div class="flex items-center gap-2 text-sm text-gray-500">
                <span class="w-2 h-2 rounded-full bg-green-500 inline-block animate-pulse"></span>
                LIVE
            </div>
        </div>
        <div class="relative">
            <div id="live-grid-container" class="flex gap-3 overflow-x-auto px-2 py-2 pb-4 snap-x snap-mandatory scroll-smooth" style="scrollbar-width: thin;"></div>
            <div class="pointer-events-none absolute inset-y-0 right-0 w-16 bg-gradient-to-l from-gray-950 to-transparent"></div>
        </div>
    </section>
    @endif
</main>

<div id="player-backdrop" class="fixed inset-0 z-40 bg-black/60 backdrop-blur-sm hidden transition-opacity" onclick="closePlayerPanel()"></div>
<div id="player-panel" class="fixed inset-0 z-50 flex items-center justify-center pointer-events-none hidden">
    <div class="w-full max-w-2xl mx-4 bg-gray-950 border border-white/10 rounded-2xl shadow-2xl pointer-events-auto scale-95 opacity-0 transition-all duration-300 ease-in-out" id="player-card">
        <div class="flex flex-col">
            <div class="flex items-center justify-between px-5 py-4 border-b border-white/10">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-2 h-2 rounded-full shrink-0" id="player-dot"></span>
                    <h3 class="text-sm font-semibold text-white truncate" id="player-name">Camera</h3>
                    <span class="text-xs px-2 py-0.5 rounded-full font-medium" id="player-status"></span>
                </div>
                <button onclick="closePlayerPanel()" class="text-gray-400 hover:text-white transition-colors p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="bg-black relative" style="aspect-ratio: 16/9;">
                <div id="player-container" class="absolute inset-0"></div>
            </div>
            <div class="px-5 py-3 border-t border-white/10 flex items-center justify-between text-xs text-gray-400">
                <span id="player-type"></span>
                <span id="player-kecamatan"></span>
                <span id="player-coords"></span>
            </div>
        </div>
    </div>
</div>

<footer class="border-t border-white/10 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-gray-500">
        <p>&copy; {{ date('Y') }} Diskominfo Lampung Timur. All rights reserved.</p>
        <div class="flex items-center gap-4">
            <span class="text-gray-600">Smart CCTV Monitoring Platform</span>
        </div>
    </div>
</footer>

<div id="loc-banner" class="fixed bottom-24 right-6 z-50 bg-gray-900 border border-white/10 rounded-xl p-4 shadow-2xl max-w-xs hidden">
    <p class="text-white text-sm font-medium">Akses Lokasi</p>
    <p class="text-gray-400 text-xs mt-1">Izinkan akses lokasi untuk mengirim posisi saat darurat.</p>
    <div class="flex gap-2 mt-3">
        <button onclick="requestLocation()" class="text-xs px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-lg font-medium">Allow</button>
        <button onclick="dismissLocationBanner()" class="text-xs px-3 py-1.5 border border-white/10 text-gray-300 hover:bg-gray-800 rounded-lg">Maybe Later</button>
    </div>
</div>

<div id="emergency-112" onclick="emergencyCall()" class="fixed bottom-6 right-6 z-50 flex items-center gap-2 bg-red-600 hover:bg-red-500 text-white rounded-full px-5 py-3 shadow-xl cursor-pointer transition-all hover:scale-105 active:scale-95" role="button" tabindex="0">
    <span class="w-3 h-3 bg-white rounded-full animate-ping opacity-75 absolute -top-1 -right-1"></span>
    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
    <span class="text-sm font-bold">Hubungi 112</span>
    <span class="w-2 h-2 bg-red-400 rounded-full animate-pulse" id="loc-dot" title="Lokasi belum diizinkan"></span>
</div>
<script>
(function() {
    var el = document.getElementById('live-clock');
    if (!el) return;
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function tick() {
        var d = new Date();
        el.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
@endsection
