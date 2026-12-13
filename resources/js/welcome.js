import 'leaflet/dist/leaflet.css';
import L from 'leaflet';
window.L = L;
import 'leaflet.markercluster';
import 'leaflet.markercluster/dist/MarkerCluster.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';
import '../css/welcome.css';

var cameras = [];
var statusColors = { ONLINE: '#22c55e', DEGRADED: '#f59e0b', OFFLINE: '#ef4444' };
var savedPosition = null;

document.getElementById('nav-toggle')?.addEventListener('click', function () {
    var menu = document.getElementById('nav-mobile');
    var open = document.getElementById('nav-icon-open');
    var close = document.getElementById('nav-icon-close');
    var isHidden = menu.classList.contains('hidden');
    menu.classList.toggle('hidden', !isHidden);
    open.classList.toggle('hidden', isHidden);
    close.classList.toggle('hidden', !isHidden);
});

window.closeNav = function () {
    document.getElementById('nav-mobile')?.classList.add('hidden');
    document.getElementById('nav-icon-open')?.classList.remove('hidden');
    document.getElementById('nav-icon-close')?.classList.add('hidden');
};

(function getLocation() {
    var dot = document.getElementById('loc-dot');
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function (pos) {
            savedPosition = { lat: pos.coords.latitude, lng: pos.coords.longitude };
            if (dot) dot.className = 'w-2 h-2 bg-green-400 rounded-full';
        }, function () {
            fallbackIP();
        }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 300000 });
    } else {
        fallbackIP();
    }
    function fallbackIP() {
        fetch('https://ip-api.com/json/?fields=lat,lon')
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.lat && d.lon) {
                    savedPosition = { lat: d.lat, lng: d.lon };
                    if (dot) dot.className = 'w-2 h-2 bg-green-400 rounded-full';
                }
            })
            .catch(function () { });
    }
})();

window.requestLocation = function () {
    document.getElementById('loc-banner').classList.add('hidden');
};

window.dismissLocationBanner = function () {
    document.getElementById('loc-banner').classList.add('hidden');
};

function cameraIcon(status, isLive) {
    var colors = {
        ONLINE: { bg: '#10b981', dark: '#059669' },
        DEGRADED: { bg: '#f59e0b', dark: '#d97706' },
        OFFLINE: { bg: '#6b7280', dark: '#4b5563' },
    };
    var c = colors[status] || colors.OFFLINE;
    var svg = isLive
        ? '<path d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>'
        : '<path d="M6 6l12 12M6 18L18 6" stroke="white" stroke-width="3" stroke-linecap="round"/>';
    return L.divIcon({
        className: '',
        html: '<div style="position:relative;width:44px;height:44px;cursor:pointer;transition:transform 0.15s;" onmouseover="this.style.transform=\'scale(1.2)\'" onmouseout="this.style.transform=\'scale(1)\'">' +
            '<div style="width:44px;height:44px;background:linear-gradient(135deg,' + c.bg + ' 0%,' + c.dark + ' 100%);border:3px solid white;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 4px 10px rgba(0,0,0,0.4);display:flex;align-items:center;justify-content:center;">' +
            '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" style="transform:rotate(45deg);">' + svg + '</svg>' +
            '</div></div>',
        iconSize: [44, 44],
        iconAnchor: [22, 44],
    });
}

document.addEventListener('DOMContentLoaded', function () {
    fetch('/api/public/cameras').then(function (r) {
        if (!r.ok) throw new Error('API error');
        return r.json();
    }).then(function (data) {
        cameras = Array.isArray(data) ? data : [];
        initApp();
    }).catch(function () {
        cameras = [];
        initApp();
    });

    function initApp() {
        // Map
        (function () {
            var map = L.map('hero-map', { zoomControl: false }).setView([-5.4, 105.5], 10);

            var hybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', { maxZoom: 20, attribution: '&copy; Google' });
            var street = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' });

            hybrid.addTo(map);
            L.control.layers({ 'Hybrid': hybrid, 'Street': street }, null, { position: 'bottomright' }).addTo(map);
            L.control.zoom({ position: 'bottomright' }).addTo(map);

            window.openPlayerPanel = function (cam) {
                document.getElementById('player-panel').classList.remove('hidden');
                document.getElementById('player-name').textContent = cam.name;
                document.getElementById('player-type').textContent = cam.type;
                document.getElementById('player-status').textContent = cam.status;
                document.getElementById('player-status').className = 'text-xs px-2 py-0.5 rounded-full font-medium ' +
                    (cam.status === 'ONLINE' ? 'bg-green-500/20 text-green-400' :
                        cam.status === 'DEGRADED' ? 'bg-yellow-500/20 text-yellow-400' :
                            'bg-red-500/20 text-red-400');
                document.getElementById('player-dot').style.background = statusColors[cam.status] || '#9ca3af';
                document.getElementById('player-kecamatan').textContent = cam.kecamatan ? 'Kec. ' + cam.kecamatan : '';
                var coords = document.getElementById('player-coords');
                if (cam.lat && cam.lng) {
                    coords.textContent = cam.lat.toFixed(4) + ', ' + cam.lng.toFixed(4);
                    coords.classList.remove('hidden');
                } else {
                    coords.classList.add('hidden');
                }
                var container = document.getElementById('player-container');
                container.innerHTML = '';
                document.getElementById('player-card').classList.remove('scale-95', 'opacity-0');
                document.getElementById('player-card').classList.add('scale-100', 'opacity-100');
                document.getElementById('player-backdrop').classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
                if (window._currentPlayer) {
                    try { window._currentPlayer.destroy(); } catch (e) { }
                }
                if (cam.status === 'ONLINE') {
                    setTimeout(function () {
                        if (window.VideoPlayer) {
                            var playerUrl = (cam.type === 'YOUTUBE') ? cam.url : '/api/proxy/stream/' + cam.id;
                            window._currentPlayer = new window.VideoPlayer(container, {
                                url: playerUrl,
                                type: cam.type,
                                pingUrl: cam.ping_url || null,
                                muted: true,
                                autoplay: true,
                            });
                        }
                    }, 100);
                } else {
                    container.innerHTML = '<div class="flex items-center justify-center h-full text-gray-500 text-xs">Camera ' + cam.status + '</div>';
                }
            };

            window.closePlayerPanel = function () {
                document.getElementById('player-card').classList.remove('scale-100', 'opacity-100');
                document.getElementById('player-card').classList.add('scale-95', 'opacity-0');
                document.getElementById('player-backdrop').classList.add('hidden');
                document.getElementById('player-panel').classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
                if (window._currentPlayer) {
                    try { window._currentPlayer.destroy(); } catch (e) { }
                    window._currentPlayer = null;
                }
            };

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') window.closePlayerPanel();
            });

            window.emergencyCall = function () {
                var btn = document.getElementById('emergency-112');
                btn.style.pointerEvents = 'none';
                btn.querySelector('span:last-child').textContent = 'Memanggil...';

                function send(lat, lng) {
                    fetch('/api/emergency/call-112', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ lat: lat, lng: lng }),
                    }).catch(function () { });
                }

                if (savedPosition) {
                    send(savedPosition.lat, savedPosition.lng);
                } else if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        function (pos) { send(pos.coords.latitude, pos.coords.longitude); },
                        function () { send(0, 0); },
                        { enableHighAccuracy: true, timeout: 5000 }
                    );
                } else {
                    send(0, 0);
                }

                window.location.href = 'tel:112';
                setTimeout(function () {
                    btn.style.pointerEvents = '';
                    btn.querySelector('span:last-child').textContent = 'Hubungi 112';
                }, 10000);
            };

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

            var withCoords = cameras.filter(function (c) { return c.lat && c.lng && c.status !== 'DEGRADED'; });
            withCoords.forEach(function (cam) {
                var m = L.marker([cam.lat, cam.lng], { icon: cameraIcon(cam.status, cam.status === 'ONLINE') });
                m.camStatus = cam.status;
                m.bindTooltip(cam.name, { direction: 'top', offset: [0, -20], className: 'camera-tooltip' });
                m.on('click', function () { openPlayerPanel(cam); });
                mcg.addLayer(m);
            });

            map.addLayer(mcg);
            if (withCoords.length > 0) {
                map.fitBounds(withCoords.map(function (c) { return [c.lat, c.lng]; }), { padding: [40, 40], maxZoom: 11 });
            }
        })();

        // Live Grid
        (function () {
            var liveCameras = cameras.filter(function (c) { return c.status === 'ONLINE' || c.status === 'OFFLINE'; });
            if (liveCameras.length === 0) return;
            var grid = document.getElementById('live-grid-container');

            function cardWidth() {
                var vw = window.innerWidth;
                if (vw < 480) return '75vw';
                if (vw < 768) return '60vw';
                return '200px';
            }

            var cards = [];
            liveCameras.forEach(function (cam) {
                var col = document.createElement('div');
                col.className = 'bg-gray-900 rounded-xl cursor-pointer shrink-0 snap-start transition-all duration-200 hover:-translate-y-0.5';
                col.style.boxShadow = '0 4px 6px -1px rgba(0,0,0,0.1)';
                col.setAttribute('data-cam-id', cam.id);
                col.setAttribute('data-camera-id', cam.id);
                if (cam.ping_url) col.setAttribute('data-camera-ping', cam.ping_url);

                var preview = document.createElement('div');
                preview.className = 'aspect-video flex items-center justify-center relative overflow-hidden rounded-t-xl';
                var isOnline = cam.status === 'ONLINE';
                preview.innerHTML =
                    '<div class="text-center">' +
                    '<svg class="w-10 h-10 mx-auto ' + (isOnline ? 'text-green-500' : 'text-gray-600') + '" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>' +
                    '<p class="text-xs text-gray-500 mt-1">' + (isOnline ? 'Klik putar' : 'Offline') + '</p>' +
                    '</div>' +
                    '<span class="absolute top-2 right-2 text-xs px-2 py-0.5 rounded-full font-medium z-10 ' +
                    (isOnline ? 'bg-green-500/20 text-green-400' : 'bg-red-500/20 text-red-400') + '">' + cam.status + '</span>';
                col.appendChild(preview);

                var info = document.createElement('div');
                info.className = 'px-3 py-3 flex items-center justify-between';
                info.innerHTML =
                    '<span class="text-sm font-medium text-gray-200 truncate">' + cam.name + '</span>' +
                    (cam.ping_url ? '<span data-ping-indicator class="text-[10px] font-mono text-green-400 shrink-0 ml-2"></span>' : '') +
                    (cam.kecamatan ? '<span class="text-xs text-gray-500 shrink-0 ml-2">' + cam.kecamatan + '</span>' : '');
                col.appendChild(info);

                cards.push(col);
                grid.appendChild(col);
            });

            var w = cardWidth();
            cards.forEach(function (c) { c.style.width = w; });
            if (window.CameraHealth) window.CameraHealth.checkAll(grid, true);

            grid.addEventListener('click', function (e) {
                var card = e.target.closest('[data-cam-id]');
                if (!card) return;
                var id = card.getAttribute('data-cam-id');
                for (var i = 0; i < cameras.length; i++) {
                    if (cameras[i].id === id) {
                        openPlayerPanel(cameras[i]);
                        break;
                    }
                }
            });

            grid.addEventListener('mouseover', function (e) {
                var card = e.target.closest('[data-cam-id]');
                if (!card) return;
                card.style.boxShadow = '0 0 0 2px rgba(59,130,246,0.5), 0 10px 15px -3px rgba(0,0,0,0.3)';
            });

            grid.addEventListener('mouseout', function (e) {
                var card = e.target.closest('[data-cam-id]');
                if (!card) return;
                card.style.boxShadow = '0 4px 6px -1px rgba(0,0,0,0.1)';
            });

            window.addEventListener('resize', function () {
                var w2 = cardWidth();
                cards.forEach(function (c) { c.style.width = w2; });
            });
        })();
    }
});
