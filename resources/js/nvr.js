document.addEventListener('DOMContentLoaded', function () {
    const players = [];
    const grid = document.getElementById('nvr-grid');
    const sizeSelect = document.getElementById('grid-size');
    const countEl = document.getElementById('cell-count');
    const allCameras = window.__NVR_CAMERAS || [];
    const statusColors = { ONLINE: '#22c55e', DEGRADED: '#f59e0b', OFFLINE: '#ef4444' };

    var selectedCameraIds = [];

    function destroyAll() {
        players.forEach(p => { try { p.destroy(); } catch(e) {} });
        players.length = 0;
    }

    var availableCameras = allCameras.filter(function(c) { return c.status !== 'DEGRADED'; });
    var searchInput = document.getElementById('camera-search-input');
    var checklist = document.getElementById('camera-checklist');

    function renderChecklist(filter) {
        var q = (filter || '').toLowerCase();
        var html = '';
        availableCameras.forEach(function(cam) {
            if (q && cam.name.toLowerCase().indexOf(q) === -1) return;
            var checked = selectedCameraIds.indexOf(cam.id) !== -1 ? ' checked' : '';
            html += '<label class="cam-label flex items-center gap-3 p-2 rounded-lg hover:bg-gray-800 cursor-pointer">' +
                '<input type="checkbox" value="' + cam.id + '"' + checked +
                ' class="rounded border-gray-600 bg-gray-800 text-blue-600 focus:ring-blue-500">' +
                '<div class="flex-1 min-w-0">' +
                '<p class="cam-name text-sm font-medium text-white truncate">' + cam.name + '</p>' +
                '<p class="cam-meta text-xs text-gray-400">' + cam.type + ' · ' + cam.status + '</p>' +
                '</div></label>';
        });
        if (!html) {
            html = '<p class="text-gray-500 text-sm text-center py-8">Tidak ada kamera</p>';
        }
        checklist.innerHTML = html;
    }

    function debounce(fn, delay) {
        var timer;
        return function() {
            clearTimeout(timer);
            timer = setTimeout(fn, delay);
        };
    }

    searchInput.addEventListener('input', debounce(function() {
        renderChecklist(searchInput.value);
    }, 200));

    window.openCameraSelector = function() {
        renderChecklist(searchInput.value);
        document.getElementById('selector-modal').classList.remove('hidden');
    };

    window.closeCameraSelector = function() {
        document.getElementById('selector-modal').classList.add('hidden');
    };

    window.applySelection = function() {
        var checked = document.querySelectorAll('#camera-checklist input:checked');
        selectedCameraIds = Array.from(checked).map(function(cb) { return cb.value; });
        closeCameraSelector();
        createGrid(parseInt(sizeSelect.value));
    };

    function createGrid(size) {
        grid.style.gridTemplateColumns = 'repeat(' + size + ', 1fr)';
        destroyAll();
        grid.innerHTML = '';

        if (selectedCameraIds.length === 0) {
            countEl.textContent = '0';
            grid.innerHTML = '<div class="col-span-full flex items-center justify-center text-gray-500 text-sm">Pilih kamera terlebih dahulu</div>';
            return;
        }

        var selectedCameras = allCameras.filter(function(c) { return selectedCameraIds.indexOf(c.id) !== -1; });
        var totalCells = size * size;
        countEl.textContent = totalCells;
        var VP = window.VideoPlayer;

        var loadQueue = [];
        var spinnerHtml = '<div class="nvr-loading absolute inset-0 flex flex-col items-center justify-center bg-gray-900/80 z-5">' +
            '<svg class="w-6 h-6 text-blue-400 animate-spin mb-1" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>' +
            '<span class="text-[10px] text-gray-400">Loading...</span></div>';

        function appendOverlay(cell, cam) {
            if (cell.querySelector('.nvr-badge')) return;
            var color = statusColors[cam.status] || '#9ca3af';
            var isLive = cam.status === 'ONLINE';
            var badge = document.createElement('div');
            badge.className = 'nvr-badge';
            badge.innerHTML = '<span class="inline-flex items-center gap-0.5 px-1 py-0.5 rounded text-[9px] font-bold text-white shadow-sm" style="background:' + color + '">' +
                '<span class="w-1 h-1 rounded-full bg-white ' + (isLive ? 'animate-pulse' : '') + '"></span>' +
                cam.status + '</span>';
            cell.appendChild(badge);
            var info = document.createElement('div');
            info.className = 'nvr-info';
            info.innerHTML = '<span>' + cam.name + '</span>' +
                (cam.ping_url ? '<span data-ping-indicator class="text-[9px] font-mono text-green-400 ml-1"></span>' : '');
            cell.appendChild(info);
        }

        for (var i = 0; i < totalCells; i++) {
            var cell = document.createElement('div');
            cell.className = 'nvr-cell relative bg-black rounded-xl overflow-hidden group';
            grid.appendChild(cell);

            var cam = selectedCameras[i] || null;

            if (cam) {
                cell.setAttribute('data-camera-id', cam.id);
                if (cam.ping_url) cell.setAttribute('data-camera-ping', cam.ping_url);
                var isLive = cam.status === 'ONLINE';

                if (isLive) {
                    cell.insertAdjacentHTML('beforeend', spinnerHtml);
                    loadQueue.push({ cell: cell, cam: cam });
                } else if (VP) {
                    var statusStyles = {
                        DEGRADED: { bg: '#f59e0b', label: 'Device Degraded' },
                        OFFLINE: { bg: '#ef4444', label: 'Device Offline' },
                        UNREACHABLE: { bg: '#f97316', label: 'Device Unreachable' },
                    };
                    var ss = statusStyles[cam.status] || { bg: '#6b7280', label: cam.status };
                    var nameHtml = cam.name ? '<span class="mt-1 opacity-80">' + cam.name + '</span>' : '';
                    cell.innerHTML += '<div class="flex flex-col items-center justify-center h-full text-xs p-2 text-center" style="background:' + ss.bg + '1a;color:' + ss.bg + '">' +
                        '<span class="font-semibold">' + ss.label + '</span>' + nameHtml +
                    '</div>';
                }

                appendOverlay(cell, cam);
            } else {
                cell.innerHTML = '<div class="flex items-center justify-center h-full text-gray-500 text-xs">Empty</div>';
            }
        }

        function processQueue(idx) {
            if (idx >= loadQueue.length) return;
            var item = loadQueue[idx];
            var spinner = item.cell.querySelector('.nvr-loading');
            if (spinner) spinner.remove();

            var cam = item.cam;
            var playerUrl = (cam.type === 'YOUTUBE') ? cam.url : '/api/proxy/stream/' + cam.id;
            var vp = new VP(item.cell, {
                url: playerUrl,
                type: cam.type,
                pingUrl: cam.ping_url || null,
                muted: true,
                autoplay: true,
                onReady: function() {
                    appendOverlay(item.cell, cam);
                    processQueue(idx + 1);
                },
            });
            players.push(vp);
        }

        if (window.CameraHealth) window.CameraHealth.checkAll(grid, true);

        if (loadQueue.length > 0) {
            processQueue(0);
        }
    }

    var container = document.getElementById('nvr-container');
    var fsBtn = document.getElementById('fs-toggle');
    fsBtn.addEventListener('click', async function() {
        try {
            if (document.fullscreenElement) {
                await document.exitFullscreen();
            } else {
                await container.requestFullscreen();
            }
        } catch (e) {}
    });
    document.addEventListener('fullscreenchange', function() {
        fsBtn.innerHTML = document.fullscreenElement
            ? '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25"/></svg>'
            : '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>';
    });

    sizeSelect.addEventListener('change', function() { createGrid(parseInt(sizeSelect.value)); });

    openCameraSelector();
});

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
