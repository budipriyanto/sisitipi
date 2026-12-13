@extends('layouts.dashboard')

@section('title', 'NVR View')

@section('dashboard-content')
<div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">NVR View</h2>
    <p class="text-gray-500 text-sm mt-1">Live CCTV monitoring grid</p>
</div>

<div class="mb-4 flex flex-wrap gap-4 items-center">
    <button onclick="openCameraSelector()" class="text-sm bg-blue-600 hover:bg-blue-500 text-white rounded-lg px-4 py-2 font-medium transition-colors">
        Pilih Kamera
    </button>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Grid Size</label>
        <select id="grid-size" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
            <option value="2">2x2 (4)</option>
            <option value="3">3x3 (9)</option>
            <option value="4" selected>4x4 (16)</option>
            <option value="5">5x5 (25)</option>
            <option value="6">6x6 (36)</option>
            <option value="8">8x8 (64)</option>
            <option value="10">10x10 (100)</option>
        </select>
    </div>
    <div class="text-sm text-gray-500">
        Showing <span id="cell-count">0</span> cameras
    </div>
</div>

{{-- Camera Selector Modal --}}
<div id="selector-modal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-lg max-h-[80vh] flex flex-col">
        <div class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Pilih Kamera</h3>
            <button onclick="closeCameraSelector()" class="text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-400 text-xl leading-none">&times;</button>
        </div>
        <div class="overflow-y-auto p-4 space-y-2 flex-1" id="camera-checklist">
            @foreach($cameras as $camera)
            <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer">
                <input type="checkbox" value="{{ $camera->id }}" data-name="{{ $camera->name }}" data-type="{{ $camera->type }}" data-status="{{ $camera->status }}"
                    class="rounded border-gray-300 dark:border-gray-600 text-blue-600 focus:ring-blue-500">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $camera->name }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $camera->type }} · {{ $camera->status }}</p>
                </div>
            </label>
            @endforeach
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-2">
            <button onclick="closeCameraSelector()" class="px-4 py-2 text-sm text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">Cancel</button>
            <button onclick="applySelection()" class="px-4 py-2 text-sm text-white bg-blue-600 rounded-lg hover:bg-blue-500">Tampilkan</button>
        </div>
    </div>
</div>

<div id="matrix-grid" class="grid gap-2" style="grid-template-columns: repeat(4, 1fr);">
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const players = [];
    const grid = document.getElementById('matrix-grid');
    const sizeSelect = document.getElementById('grid-size');
    const countEl = document.getElementById('cell-count');
    const allCameras = @json($cameras);

    var selectedCameraIds = [];

    window.openCameraSelector = function() {
        document.getElementById('selector-modal').classList.remove('hidden');
        var checkboxes = document.querySelectorAll('#camera-checklist input[type="checkbox"]');
        var selectedSet = new Set(selectedCameraIds);
        checkboxes.forEach(function(cb) { cb.checked = selectedSet.has(cb.value); });
    };

    window.closeCameraSelector = function() {
        document.getElementById('selector-modal').classList.add('hidden');
    };

    window.applySelection = function() {
        var checked = document.querySelectorAll('#camera-checklist input:checked');
        selectedCameraIds = Array.from(checked).map(function(cb) { return cb.value; });
        closeCameraSelector();
        destroyAll();
        createGrid(parseInt(sizeSelect.value));
    };

    function destroyAll() {
        players.forEach(p => { try { p.destroy(); } catch(e) {} });
        players.length = 0;
    }

    function createGrid(size) {
        grid.style.gridTemplateColumns = 'repeat(' + size + ', 1fr)';

        if (selectedCameraIds.length === 0) {
            countEl.textContent = '0';
            grid.innerHTML = '<div class="col-span-full flex items-center justify-center h-48 text-gray-500 text-sm">Pilih kamera terlebih dahulu</div>';
            return;
        }

        var selectedCameras = allCameras.filter(function(c) { return selectedCameraIds.indexOf(c.id) !== -1; });
        var totalCells = size * size;
        countEl.textContent = totalCells;
        grid.innerHTML = '';

        var VP = window.VideoPlayer;

        for (var i = 0; i < totalCells; i++) {
            var cell = document.createElement('div');
            cell.className = 'aspect-video bg-gray-900 rounded-lg overflow-hidden relative';
            grid.appendChild(cell);

            var cam = selectedCameras[i] || null;

            if (cam) {
                cell.setAttribute('data-camera-id', cam.id);
                if (cam.ping_url) cell.setAttribute('data-camera-ping', cam.ping_url);

                var label = document.createElement('div');
                label.className = 'absolute bottom-2 left-2 bg-black/60 text-white text-xs px-2 py-1 rounded z-10';
                label.innerHTML = '<span>' + cam.name + '</span>' +
                    (cam.ping_url ? ' <span data-ping-indicator class="font-mono text-emerald-300"></span>' : '');
                cell.appendChild(label);

                if (VP && cam.status === 'ONLINE') {
                    players.push(new VP(cell, {
                        url: '/api/proxy/stream/' + cam.id,
                        type: cam.type,
                        pingUrl: cam.ping_url || null,
                        muted: true,
                        autoplay: true,
                    }));
                } else if (cam) {
                    cell.innerHTML += '<div class="flex items-center justify-center h-full text-gray-500 text-xs">' + cam.status + '</div>';
                }
            } else {
                cell.innerHTML = '<div class="flex items-center justify-center h-full text-gray-500 text-xs">Empty</div>';
            }
        }

        if (window.CameraHealth) window.CameraHealth.checkAll(grid, true);
    }

    sizeSelect.addEventListener('change', function() {
        destroyAll();
        createGrid(parseInt(sizeSelect.value));
    });

    openCameraSelector();
});
</script>
@endpush
