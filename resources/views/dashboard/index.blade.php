@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('dashboard-content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Dashboard</h2>
    <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Overview of your Pantau Lampung Timur system</p>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 md:p-5">
        <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400">Total Cameras</p>
        <p class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ $cameraCount }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 md:p-5">
        <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400">Online</p>
        <p class="text-2xl md:text-3xl font-bold text-green-600 mt-1">{{ $onlineCount }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 md:p-5">
        <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400">Degraded</p>
        <p class="text-2xl md:text-3xl font-bold text-yellow-500 mt-1">{{ $degradedCount }}</p>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 md:p-5">
        <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400">Offline</p>
        <p class="text-2xl md:text-3xl font-bold text-red-500 mt-1">{{ $offlineCount }}</p>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-4 mb-6">
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Camera Locations</h3>
            <span class="text-xs text-gray-500 dark:text-gray-400">{{ $cameras->where('lat')->count() }} with coordinates</span>
        </div>
        <div id="dash-map" class="w-full" style="height: 260px;"></div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">Status Distribution</h3>
        @php $total = max($cameraCount, 1); @endphp
        <div class="space-y-3">
            <div>
                <div class="flex justify-between text-xs text-gray-600 mb-1">
                    <span>Online</span>
                    <span>{{ $onlineCount }} ({{ round($onlineCount / $total * 100) }}%)</span>
                </div>
                <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full bg-green-500 rounded-full" style="width: {{ $onlineCount / $total * 100 }}%"></div>
                </div>
            </div>
            <div>
                <div class="flex justify-between text-xs text-gray-600 mb-1">
                    <span>Degraded</span>
                    <span>{{ $degradedCount }} ({{ round($degradedCount / $total * 100) }}%)</span>
                </div>
                <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full bg-yellow-500 rounded-full" style="width: {{ $degradedCount / $total * 100 }}%"></div>
                </div>
            </div>
            <div>
                <div class="flex justify-between text-xs text-gray-600 mb-1">
                    <span>Offline</span>
                    <span>{{ $offlineCount }} ({{ round($offlineCount / $total * 100) }}%)</span>
                </div>
                <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div class="h-full bg-red-500 rounded-full" style="width: {{ $offlineCount / $total * 100 }}%"></div>
                </div>
            </div>
        </div>
    </div>
</div>


@endsection

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const cameras = @json($cameras);

const statusColors = { ONLINE: 'green', DEGRADED: 'orange', OFFLINE: 'red' };

function initMap() {
    const map = L.map('dash-map', { zoomControl: false }).setView([-2.5, 118], 4);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18, attribution: '&copy; OpenStreetMap'
    }).addTo(map);
    const withCoords = cameras.filter(c => c.lat && c.lng);
    withCoords.forEach(c => {
        const color = statusColors[c.status] || 'gray';
        L.marker([c.lat, c.lng], {
            icon: L.divIcon({
                html: `<div style="width:14px;height:14px;background:${color};border:2px solid white;border-radius:50%;box-shadow:0 1px 3px rgba(0,0,0,.3);"></div>`,
                iconSize: [14, 14], iconAnchor: [7, 7], className: '',
            })
        }).addTo(map).bindPopup(`<b>${c.name}</b><br>${c.type} · ${c.status}${c.kecamatan ? '<br>Kec. ' + c.kecamatan : ''}`)
    });
    if (withCoords.length > 0) {
        map.fitBounds(withCoords.map(c => [c.lat, c.lng]), { padding: [20, 20] });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    initMap();
});
</script>
@endpush