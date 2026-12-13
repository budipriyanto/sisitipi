function showStatusModal(id, name) {
    document.getElementById('status-modal-title').textContent = 'Change Status';
    document.getElementById('status-modal-camera').textContent = name;
    document.getElementById('status-modal-id').value = id;
    document.getElementById('status-modal').classList.remove('hidden');
}

function closeStatusModal() {
    document.getElementById('status-modal').classList.add('hidden');
}

async function changeStatusBtn(status) {
    var id = document.getElementById('status-modal-id').value;
    try {
        await window.api.put('/api/cameras/' + id, { status: status });
        closeStatusModal();
        location.reload();
    } catch (e) {
        console.error('Status update error:', e);
        alert('Gagal update status');
    }
}

let pickerMap, pickerMarker;
let editPickerMap, editPickerMarker;

window.editCamera = async function(id) {
    try {
        const cam = await window.api.get('/api/cameras/' + id);
        document.getElementById('editCameraId').value = cam.id;
        document.getElementById('editName').value = cam.name;
        document.getElementById('editType').value = cam.type;
        document.getElementById('editUrl').value = cam.stream_source_url || cam.url;
        document.getElementById('editKecamatan').value = cam.kecamatan || '';
        document.getElementById('editLat').value = cam.lat || '';
        document.getElementById('editLng').value = cam.lng || '';
        document.getElementById('editModal').classList.remove('hidden');
        setTimeout(initEditPickerMap, 100);
    } catch (e) {
        alert('Error loading camera: ' + e.message);
    }
};

function hideEditModal() {
    document.getElementById('editModal').classList.add('hidden');
    if (editPickerMap) { editPickerMap.remove(); editPickerMap = null; editPickerMarker = null; }
}

function initEditPickerMap() {
    if (editPickerMap) return;
    editPickerMap = L.map('editPickerMap', { zoomControl: false }).setView([-2.5, 118], 4);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18, attribution: '&copy; OpenStreetMap'
    }).addTo(editPickerMap);
    var lat = parseFloat(document.getElementById('editLat').value);
    var lng = parseFloat(document.getElementById('editLng').value);
    if (!isNaN(lat) && !isNaN(lng)) {
        editPickerMap.setView([lat, lng], 13);
        editPickerMarker = L.marker([lat, lng]).addTo(editPickerMap);
    }
    editPickerMap.on('click', function (e) {
        var lat = e.latlng.lat.toFixed(6);
        var lng = e.latlng.lng.toFixed(6);
        document.getElementById('editLat').value = lat;
        document.getElementById('editLng').value = lng;
        if (editPickerMarker) editPickerMarker.setLatLng(e.latlng);
        else editPickerMarker = L.marker(e.latlng).addTo(editPickerMap);
    });
    setTimeout(function() { if (editPickerMap) editPickerMap.invalidateSize(); }, 200);
}

async function submitEditCamera(e) {
    e.preventDefault();
    var id = document.getElementById('editCameraId').value;
    var data = {
        name: document.getElementById('editName').value,
        type: document.getElementById('editType').value,
        url: document.getElementById('editUrl').value,
        kecamatan: document.getElementById('editKecamatan').value || null,
        lat: document.getElementById('editLat').value || null,
        lng: document.getElementById('editLng').value || null,
    };
    var btn = e.target.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = 'Saving...';
    try {
        await window.api.put('/api/cameras/' + id, data);
        location.reload();
    } catch (err) {
        alert('Error: ' + err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Save Changes';
    }
}

function showAddModal() {
    document.getElementById('addModal').classList.remove('hidden');
    setTimeout(initPickerMap, 100);
}

function hideAddModal() {
    document.getElementById('addModal').classList.add('hidden');
    if (pickerMap) { pickerMap.remove(); pickerMap = null; pickerMarker = null; }
}

function initPickerMap() {
    if (pickerMap) return;
    pickerMap = L.map('pickerMap', { zoomControl: false }).setView([-2.5, 118], 4);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18, attribution: '&copy; OpenStreetMap'
    }).addTo(pickerMap);
    pickerMap.on('click', function (e) {
        const lat = e.latlng.lat.toFixed(6);
        const lng = e.latlng.lng.toFixed(6);
        document.getElementById('camLat').value = lat;
        document.getElementById('camLng').value = lng;
        if (pickerMarker) pickerMarker.setLatLng(e.latlng);
        else pickerMarker = L.marker(e.latlng).addTo(pickerMap);
    });
    setTimeout(() => pickerMap.invalidateSize(), 200);
}

async function submitCamera(e) {
    e.preventDefault();
    const form = e.target;
    const data = Object.fromEntries(new FormData(form));
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = 'Saving...';
    try {
        await window.api.post('/api/cameras', data);
        location.reload();
    } catch (err) {
        alert('Error: ' + err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Save Camera';
    }
}

window.changeStatus = async function(cameraId, el) {
    var status = el.value;
    try {
        await window.api.put('/api/cameras/' + cameraId, { status: status });
    } catch (e) {
        alert('Failed to update status: ' + e.message);
        el.value = el.querySelector('[selected]')?.value || 'ONLINE';
    }
};

function debounce(fn, delay) {
    var timer;
    return function () {
        var ctx = this, args = arguments;
        clearTimeout(timer);
        timer = setTimeout(function () { fn.apply(ctx, args); }, delay);
    };
}

document.getElementById('camera-search').addEventListener('input', debounce(async function () {
    var q = this.value.trim();
    var grid = document.getElementById('camera-grid');
    var pagination = document.getElementById('camera-pagination');
    var searchInfo = document.getElementById('camera-search-info');

    if (!q) {
        location.reload();
        return;
    }

    try {
        if (window.destroyAllPlayers) window.destroyAllPlayers();
        var data = await window.api.get('/api/cameras/search?q=' + encodeURIComponent(q));
        grid.innerHTML = '';
        if (data.length === 0) {
            grid.innerHTML = '<p class="col-span-full text-center text-gray-500 dark:text-gray-400 py-12">No cameras found for "' + q + '"</p>';
        } else {
            data.forEach(function (cam) {
                var statusClass = cam.status === 'ONLINE' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' :
                    cam.status === 'DEGRADED' ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-300' :
                    'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300';
                var pingClass = cam.ping_ok ? 'text-green-600 dark:text-green-400' :
                    (cam.status === 'DEGRADED' ? 'text-yellow-600 dark:text-yellow-400' : 'text-red-600 dark:text-red-400');
                var pingText = cam.ping_ok ? cam.ping_ms + 'ms' : (cam.ping_ms > 0 ? cam.ping_ms + 'ms' : 'N/A');

                grid.innerHTML += '<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden" data-camera-id="' + cam.id + '"' + (cam.ping_url ? ' data-camera-ping="' + cam.ping_url + '"' : '') + '>' +
                    '<div class="aspect-video bg-gray-900 relative overflow-hidden" data-video-player="' + cam.type + ':' + (cam.type === 'YOUTUBE' ? cam.url : '/api/proxy/stream/' + cam.id) + '" data-camera-name="' + cam.name.replace(/'/g, '&#39;') + '"' + (cam.kecamatan ? ' data-camera-location="Kec. ' + cam.kecamatan.replace(/'/g, '&#39;') + '"' : '') + ' data-camera-status="' + cam.status + '">' +
                    '<div class="w-full h-full"></div>' +
                    '<div class="absolute bottom-2 left-2 bg-black/60 text-white text-xs px-2 py-1 rounded">' + cam.name + '</div>' +
                    '</div>' +
                    '<div class="p-3">' +
                    '<div class="flex items-center justify-between">' +
                    '<h3 class="text-sm font-semibold text-gray-900 dark:text-white">' + cam.name + '</h3>' +
                    '<span class="text-xs px-2 py-0.5 rounded-full ' + statusClass + '">' + cam.status + '</span>' +
                    '</div>' +
                    '<div class="flex items-center gap-2 text-xs mt-1">' +
                    '<span class="text-gray-500 dark:text-gray-400">' + cam.type + '</span>' +
                    '<span class="text-gray-300 dark:text-gray-600">|</span>' +
                    '<span data-ping-indicator class="' + pingClass + ' font-medium">' + pingText + '</span>' +
                    '</div>' +
                    (cam.kecamatan ? '<p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Kec. ' + cam.kecamatan + '</p>' : '') +
                    (cam.owned ? '<div class="mt-2 flex items-center gap-2">' +
                    '<button onclick="editCamera(\'' + cam.id + '\')" class="text-xs px-2 py-1 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700">Edit</button>' +
                    '<button onclick="showStatusModal(\'' + cam.id + '\',\'' + cam.name.replace(/'/g, '&#39;') + '\')" class="text-xs px-2 py-1 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 ml-auto">Status</button></div>' : '') +
                    '</div></div>';
            });
            grid.querySelectorAll('[data-video-player]').forEach(function (el) {
                if (window.initPlayer) window.initPlayer(el);
            });
            if (window.CameraHealth) window.CameraHealth.checkAll(grid, true);
        }
        pagination.classList.add('hidden');
        searchInfo.classList.remove('hidden');
        searchInfo.textContent = data.length + ' result(s) for "' + q + '"';
    } catch (e) {
        grid.innerHTML = '<p class="col-span-full text-center text-red-500 py-12">Search failed: ' + e.message + '</p>';
    }
}, 300));

document.getElementById('status-modal')?.addEventListener('click', function(e) {
    if (e.target === this) closeStatusModal();
});

window.showStatusModal = showStatusModal;
window.closeStatusModal = closeStatusModal;
window.changeStatusBtn = changeStatusBtn;
window.hideEditModal = hideEditModal;
window.submitEditCamera = submitEditCamera;
window.showAddModal = showAddModal;
window.hideAddModal = hideAddModal;
window.submitCamera = submitCamera;
