<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2563eb">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="PantauLamtim">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/images/logo-lamtim.png">
    <title>NVR View — Pantau Lampung Timur</title>
    @vite(['resources/css/app.css', 'resources/css/nvr.css', 'resources/js/app.js', 'resources/js/nvr.js'])
</head>
<body class="bg-gray-950 text-white">
    <script>window.__NVR_CAMERAS = @json($cameras);</script>
    <div id="nvr-container" class="fixed inset-0 z-50 flex flex-col">
        {{-- Header --}}
        <div class="nvr-header shrink-0 flex items-center justify-between px-2 sm:px-4 h-14 sm:h-16 bg-gray-900/90 backdrop-blur-sm border-b border-white/10 safe-area-top">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <a href="/" class="flex items-center gap-2 shrink-0">
                    <img src="{{ asset('images/logo-lamtim.png') }}" alt="Logo" class="h-6 w-6 sm:h-7 sm:w-7 object-contain">
                    <span class="text-sm font-bold hidden sm:inline">Pantau Lampung Timur</span>
                </a>
                <span class="text-gray-600 text-xs hidden sm:inline">|</span>
                <span class="text-xs text-gray-400">NVR</span>
                <span class="text-xs text-gray-500 ml-1" id="cell-count">0</span>
            </div>
            <span id="live-clock" class="text-xs font-mono font-semibold text-gray-300 tabular-nums tracking-wider shrink-0 mx-1 sm:mx-2">--:--:--</span>
            <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                <button onclick="toggleTheme()" class="btn-icon p-1.5 hover:bg-gray-800 rounded-lg text-gray-400 hover:text-white transition-colors" aria-label="Toggle theme">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 theme-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 theme-icon hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                </button>
                <button onclick="openCameraSelector()" class="text-xs bg-blue-600 hover:bg-blue-500 text-white rounded-lg px-2 sm:px-3 py-1.5 font-medium transition-colors">
                    <span class="hidden sm:inline">Pilih Kamera</span>
                    <svg class="w-4 h-4 sm:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                </button>
                <select id="grid-size" class="text-xs bg-gray-800 border border-white/10 text-white rounded-lg px-1.5 sm:px-2.5 py-1.5 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <option value="1">1×1</option>
                    <option value="2">2×2</option>
                    <option value="3">3×3</option>
                    <option value="4" selected>4×4</option>
                    <option value="5">5×5</option>
                    <option value="6">6×6</option>
                    <option value="8">8×8</option>
                    <option value="10">10×10</option>
                </select>
                <a href="/" class="btn-icon p-1.5 hover:bg-gray-800 rounded-lg text-gray-400 hover:text-white transition-colors" title="Beranda">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                </a>
                <button id="fs-toggle" class="btn-icon p-1.5 hover:bg-gray-800 rounded-lg text-gray-400 hover:text-white transition-colors" title="Fullscreen">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                </button>
            </div>
        </div>

        {{-- Camera Selector Modal --}}
        <div id="selector-modal" class="fixed inset-0 z-50 hidden bg-black/70 flex items-center justify-center p-4">
            <div class="modal-card bg-gray-900 rounded-xl shadow-2xl w-full max-w-lg max-h-[80vh] flex flex-col border border-white/10">
                <div class="flex items-center justify-between p-4 border-b border-white/10">
                    <h3 class="text-sm font-semibold text-white">Pilih Kamera</h3>
                    <button onclick="closeCameraSelector()" class="close-btn text-gray-400 hover:text-white text-xl leading-none">&times;</button>
                </div>
                <div class="px-4 pt-3 pb-1">
                    <input type="text" id="camera-search-input" placeholder="Cari kamera..."
                        class="w-full text-sm bg-gray-800 border border-white/10 text-white rounded-lg px-3 py-1.5 placeholder-gray-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                </div>
                <div class="overflow-y-auto p-4 space-y-2 flex-1" id="camera-checklist">
                </div>
                <div class="p-4 border-t border-white/10 flex justify-end gap-2">
                    <button onclick="closeCameraSelector()" class="btn-cancel px-4 py-2 text-sm text-gray-300 border border-gray-600 rounded-lg hover:bg-gray-800">Cancel</button>
                    <button onclick="applySelection()" class="px-4 py-2 text-sm text-white bg-blue-600 rounded-lg hover:bg-blue-500">Tampilkan</button>
                </div>
            </div>
        </div>

        {{-- Grid --}}
        <div class="nvr-grid-area flex-1 p-2 sm:p-3 min-h-0 overflow-hidden">
            <div id="nvr-grid" class="h-full grid gap-2 sm:gap-3 auto-rows-fr"></div>
        </div>
    </div>
</body>
</html>