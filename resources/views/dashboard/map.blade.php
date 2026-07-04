@extends('layouts.dashboard')

@section('title', 'Map')

@section('dashboard-content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Map</h2>
        <p class="text-gray-500 text-sm mt-1">
            {{ $cameras->count() }} cameras · {{ $vehicles->count() }} vehicles{{ $emergencyLogs->count() ? ' · '.$emergencyLogs->count().' emergencies' : '' }}
        </p>
    </div>
</div>

@if($emergencyLogs->count())
<div class="flex gap-1 mb-3 p-1 bg-gray-100 dark:bg-gray-800 rounded-lg w-fit">
    <button id="tab-cameras" class="tab-btn px-4 py-1.5 text-sm font-medium rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm">Cameras ({{ $cameras->count() }})</button>
    <button id="tab-emergencies" class="tab-btn px-4 py-1.5 text-sm font-medium rounded-md text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300">Emergencies ({{ $emergencyLogs->count() }})</button>
</div>
@endif

<div id="map" class="w-full rounded-xl border border-gray-200 z-0" style="height: 70vh;"></div>

<div id="map-player-backdrop" class="hidden fixed inset-0 z-40 bg-black/60 backdrop-blur-sm" onclick="closeMapPlayer()"></div>

<div id="map-player-panel" class="fixed top-0 right-0 z-50 w-full max-w-lg h-full bg-white border-l border-gray-200 shadow-2xl translate-x-full transition-transform duration-300 ease-in-out">
    <div class="flex flex-col h-full">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-2 h-2 rounded-full shrink-0" id="map-player-dot"></span>
                <h3 class="text-sm font-semibold text-gray-900 truncate" id="map-player-name"></h3>
                <span id="map-player-status" class="text-xs px-2 py-0.5 rounded-full font-medium"></span>
            </div>
            <button onclick="closeMapPlayer()" class="text-gray-400 hover:text-gray-600 transition-colors p-1">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="flex-1 bg-black relative">
            <div id="map-player-container" class="absolute inset-0"></div>
        </div>
        <div class="px-5 py-3 border-t border-gray-200 flex items-center justify-between text-xs text-gray-500">
            <span id="map-player-type"></span>
            <span id="map-player-kecamatan"></span>
            <span id="map-player-coords"></span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const cameras = @json($cameras);
    const vehicles = @json($vehicles);
    const emergencyLogs = @json($emergencyLogs);
    const VP = window.VideoPlayer;
    let mapPlayer = null;

    const statusColors = {
        ONLINE: '#22c55e', DEGRADED: '#f59e0b', OFFLINE: '#ef4444',
    };

    function cameraIcon(status) {
        var colors = { ONLINE: { bg: '#10b981', dark: '#059669' }, DEGRADED: { bg: '#f59e0b', dark: '#d97706' }, OFFLINE: { bg: '#6b7280', dark: '#4b5563' } };
        var c = colors[status] || colors.OFFLINE;
        var svg = status === 'ONLINE'
            ? '<path d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>'
            : '<path d="M6 6l12 12M6 18L18 6" stroke="white" stroke-width="3" stroke-linecap="round"/>';
        return L.divIcon({
            className: '',
            html: '<div style="position:relative;width:36px;height:36px;cursor:pointer;">' +
                '<div style="width:36px;height:36px;background:linear-gradient(135deg,' + c.bg + ' 0%,' + c.dark + ' 100%);border:2px solid white;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 2px 6px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;">' +
                '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" style="transform:rotate(45deg);">' + svg + '</svg>' +
                '</div></div>',
            iconSize: [36, 36],
            iconAnchor: [18, 36],
        });
    }

    window.closeMapPlayer = function () {
        var panel = document.getElementById('map-player-panel');
        var backdrop = document.getElementById('map-player-backdrop');
        panel.classList.add('translate-x-full');
        backdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (mapPlayer) { try { mapPlayer.destroy(); } catch (e) { } mapPlayer = null; }
    };

    function openMapPlayer(cam) {
        closeMapPlayer();
        document.getElementById('map-player-name').textContent = cam.name;
        document.getElementById('map-player-dot').style.background = statusColors[cam.status] || '#9ca3af';
        var statusEl = document.getElementById('map-player-status');
        statusEl.textContent = cam.status;
        statusEl.className = 'text-xs px-2 py-0.5 rounded-full font-medium ' +
            (cam.status === 'ONLINE' ? 'bg-green-100 text-green-700' :
                cam.status === 'DEGRADED' ? 'bg-yellow-100 text-yellow-700' :
                    'bg-red-100 text-red-700');
        document.getElementById('map-player-type').textContent = cam.type;
        document.getElementById('map-player-kecamatan').textContent = cam.kecamatan ? 'Kec. ' + cam.kecamatan : '';
        document.getElementById('map-player-coords').textContent = (cam.lat && cam.lng) ? cam.lat.toFixed(4) + ', ' + cam.lng.toFixed(4) : '';
        var container = document.getElementById('map-player-container');
        container.innerHTML = '';
        var panel = document.getElementById('map-player-panel');
        var backdrop = document.getElementById('map-player-backdrop');
        panel.classList.remove('translate-x-full');
        backdrop.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (cam.status === 'ONLINE') {
            setTimeout(function () {
                if (VP) {
                    var playerUrl = (cam.type === 'YOUTUBE') ? cam.url : '/api/proxy/stream/' + cam.id;
                    mapPlayer = new VP(container, { url: playerUrl, type: cam.type, muted: true, autoplay: true });
                }
            }, 100);
        } else {
            container.innerHTML = '<div class="flex items-center justify-center h-full text-gray-500 text-xs">Camera ' + cam.status + '</div>';
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeMapPlayer();
    });

    // --- Map ---
    const map = L.map('map').setView([-2.5, 118], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors', maxZoom: 18,
    }).addTo(map);

    // Camera marker cluster
    var mcg = L.markerClusterGroup({
        chunkedLoading: true,
        spiderfyOnMaxZoom: true,
        showCoverageOnHover: false,
        zoomToBoundsOnClick: true,
        maxClusterRadius: 50,
        disableClusteringAtZoom: 18,
        iconCreateFunction: function (cluster) {
            var markers = cluster.getAllChildMarkers();
            var count = markers.length;
            var hasOnline = markers.some(function (m) { return m.camStatus === 'ONLINE'; });
            var allOffline = markers.every(function (m) { return m.camStatus === 'OFFLINE'; });
            var bg = allOffline ? '#6b7280' : hasOnline ? '#10b981' : '#f59e0b';
            var dark = allOffline ? '#4b5563' : hasOnline ? '#059669' : '#d97706';
            var size = count > 99 ? 50 : 44;
            var fs = count > 99 ? 16 : 19;
            return L.divIcon({
                className: '',
                html: '<div style="position:relative;width:' + size + 'px;height:' + size + 'px;cursor:pointer;">' +
                    '<div style="width:' + size + 'px;height:' + size + 'px;background:linear-gradient(135deg,' + bg + ' 0%,' + dark + ' 100%);border:2px solid rgba(255,255,255,0.9);border-radius:14px;box-shadow:0 4px 12px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:' + fs + 'px;color:white;text-shadow:0 1px 2px rgba(0,0,0,0.2);">' +
                    '<span style="position:relative;z-index:1;">' + count + '</span></div></div>',
                iconSize: [size, size],
                iconAnchor: [size / 2, size / 2],
            });
        }
    });

    cameras.forEach(function (c) {
        if (!c.lat || !c.lng) return;
        var m = L.marker([c.lat, c.lng], { icon: cameraIcon(c.status) });
        m.camStatus = c.status;
        m.bindTooltip(c.name, { direction: 'top', offset: [0, -20] });
        m.on('click', function () { openMapPlayer(c); });
        mcg.addLayer(m);
    });

    map.addLayer(mcg);

    // Vehicle markers (not clustered)
    var vehicleLayer = L.layerGroup();
    vehicles.forEach(function (v) {
        if (!v.lat || !v.lng) return;
        var color = statusColors[v.status] || 'gray';
        L.marker([v.lat, v.lng], {
            icon: L.divIcon({
                html: '<div style="width:20px;height:20px;background:' + color + ';border:2px solid white;border-radius:4px;transform:rotate(45deg);box-shadow:0 1px 3px rgba(0,0,0,.3);"></div>',
                iconSize: [20, 20], iconAnchor: [10, 10], className: '',
            })
        }).addTo(vehicleLayer).bindPopup('<b>' + v.name + '</h4></b><br>' + (v.plate_number || '') + '<br>Driver: ' + (v.driver_name || 'N/A') + '<br>Status: ' + v.status);
    });
    map.addLayer(vehicleLayer);

    // Emergency log markers (call taker only, clustered)
    var elColors = { PENDING: '#ef4444', RESPONDED: '#f59e0b', RESOLVED: '#22c55e' };
    var elCluster = L.markerClusterGroup({
        chunkedLoading: true,
        spiderfyOnMaxZoom: true,
        showCoverageOnHover: false,
        zoomToBoundsOnClick: true,
        maxClusterRadius: 50,
        disableClusteringAtZoom: 18,
        iconCreateFunction: function (cluster) {
            var markers = cluster.getAllChildMarkers();
            var count = markers.length;
            return L.divIcon({
                className: '',
                html: '<div style="position:relative;width:44px;height:44px;cursor:pointer;">' +
                    '<div style="width:44px;height:44px;background:linear-gradient(135deg,#ef4444 0%,#dc2626 100%);border:2px solid rgba(255,255,255,0.9);border-radius:14px;box-shadow:0 4px 12px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:19px;color:white;text-shadow:0 1px 2px rgba(0,0,0,0.2);">' +
                    '<span style="position:relative;z-index:1;">' + count + '</span></div></div>',
                iconSize: [44, 44],
                iconAnchor: [22, 22],
            });
        }
    });
    emergencyLogs.forEach(function (e) {
        if (!e.lat || !e.lng) return;
        var color = elColors[e.status] || '#9ca3af';
        var m = L.marker([e.lat, e.lng], {
            icon: L.divIcon({
                html: '<div style="width:18px;height:18px;background:' + color + ';border:2px solid white;border-radius:50%;box-shadow:0 2px 6px rgba(0,0,0,0.4);display:flex;align-items:center;justify-content:center;"><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="3" stroke-linecap="round"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4"/></svg></div>',
                iconSize: [18, 18], iconAnchor: [9, 9], className: '',
            })
        });
        m.bindPopup('<b>Emergency #' + e.id + '</b><br>Status: ' + e.status + '<br>Source: ' + (e.source || 'N/A') + '<br>' + new Date(e.captured_at).toLocaleString('id-ID'));
        elCluster.addLayer(m);
    });
    // Don't add elCluster yet — Cameras tab is default
    // map.addLayer(elCluster);

    var allCoords = [];
    cameras.forEach(function (c) { if (c.lat && c.lng) allCoords.push([c.lat, c.lng]); });
    vehicles.forEach(function (v) { if (v.lat && v.lng) allCoords.push([v.lat, v.lng]); });
    if (allCoords.length > 0) map.fitBounds(allCoords, { padding: [30, 30] });

    // Tab switching
    var tabCameras = document.getElementById('tab-cameras');
    var tabEmergencies = document.getElementById('tab-emergencies');
    if (tabCameras && tabEmergencies) {
        function showCameras() {
            map.addLayer(mcg);
            map.addLayer(vehicleLayer);
            map.removeLayer(elCluster);
            tabCameras.className = 'tab-btn px-4 py-1.5 text-sm font-medium rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm';
            tabEmergencies.className = 'tab-btn px-4 py-1.5 text-sm font-medium rounded-md text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300';
            if (allCoords.length > 0) map.fitBounds(allCoords, { padding: [30, 30] });
        }
        function showEmergencies() {
            map.removeLayer(mcg);
            map.removeLayer(vehicleLayer);
            map.addLayer(elCluster);
            tabEmergencies.className = 'tab-btn px-4 py-1.5 text-sm font-medium rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm';
            tabCameras.className = 'tab-btn px-4 py-1.5 text-sm font-medium rounded-md text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300';
            var ecoords = [];
            emergencyLogs.forEach(function (e) { if (e.lat && e.lng) ecoords.push([e.lat, e.lng]); });
            if (ecoords.length > 0) map.fitBounds(ecoords, { padding: [30, 30] });
        }
        tabCameras.addEventListener('click', showCameras);
        tabEmergencies.addEventListener('click', showEmergencies);
    }
});
</script>
@endpush