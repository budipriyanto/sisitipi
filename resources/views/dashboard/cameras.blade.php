@extends('layouts.dashboard')

@section('title', 'Cameras')

@section('dashboard-content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Cameras</h2>
        <p class="text-gray-500 text-sm mt-1">Global camera catalog</p>
    </div>
    <button onclick="showAddModal()"
        class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">
        + Add Camera
    </button>
</div>

<div class="mb-4">
    <input type="text" id="camera-search" placeholder="Search by name or district..."
        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 px-4 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4" id="camera-grid">
    @forelse($cameras as $camera)
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden"
        data-camera-id="{{ $camera->id }}"
        @if($camera->ping_url) data-camera-ping="{{ $camera->ping_url }}" @endif>
        <div class="aspect-video bg-gray-900 relative overflow-hidden">
            <x-video-player :url="$camera->type === 'YOUTUBE' ? $camera->url : '/api/proxy/stream/'.$camera->id" :type="$camera->type" :label="$camera->name" :name="$camera->name" :kecamatan="$camera->kecamatan" :status="$camera->status" :ping-url="$camera->ping_url" />
        </div>
        <div class="p-3">
            <div class="flex items-center justify-between mb-1">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $camera->name }}</h3>
                <span
                    class="text-xs px-2 py-0.5 rounded-full
                    @if($camera->status === 'ONLINE') bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300
                    @elseif($camera->status === 'DEGRADED') bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-300
                    @else bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 @endif">
                    {{ $camera->status }}
                </span>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <span class="text-gray-500 dark:text-gray-400">{{ $camera->type }}</span>
                <span class="text-gray-300 dark:text-gray-600">|</span>
                <span data-ping-indicator class="{{ $camera->ping_ok ? 'text-green-600 dark:text-green-400' : ($camera->ping_ms > 0 ? 'text-orange-600 dark:text-orange-400' : 'text-gray-500 dark:text-gray-400') }} font-medium">{{ $camera->ping_ok ? $camera->ping_ms . 'ms' : ($camera->ping_ms > 0 ? $camera->ping_ms . 'ms' : 'N/A') }}</span>
            </div>
            @if($camera->kecamatan)
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Kec. {{ $camera->kecamatan }}</p>
            @endif
            @if($camera->lat && $camera->lng)
            <p class="text-xs text-gray-400 dark:text-gray-500">{{ number_format($camera->lat, 4) }}, {{ number_format($camera->lng, 4) }}</p>
            @endif
            <div class="mt-2 flex items-center gap-2">
                @if(auth()->id() === $camera->user_id)
                <button onclick="editCamera('{{ $camera->id }}')"
                    class="text-xs px-2 py-1 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700">Edit</button>
                <button onclick="showStatusModal('{{ $camera->id }}', '{{ $camera->name }}')"
                    class="text-xs px-2 py-1 rounded border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 ml-auto">Status</button>
                @else
                <span class="text-xs ml-auto px-2 py-0.5 rounded-full
                    @if($camera->status === 'ONLINE') bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300
                    @elseif($camera->status === 'DEGRADED') bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-300
                    @else bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 @endif">
                    {{ $camera->status }}
                </span>
                @endif
            </div>
        </div>
    </div>
    @empty
    <p class="col-span-full text-center text-gray-500 dark:text-gray-400 py-12">No cameras yet. Add one to get started.</p>
    @endforelse
</div>

<div class="mt-6" id="camera-pagination">
    {{ $cameras->onEachSide(1)->links() }}
</div>
<div class="mt-6 hidden text-center text-sm text-gray-500 dark:text-gray-400" id="camera-search-info"></div>

<div id="editModal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-5 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Camera</h3>
            <button onclick="hideEditModal()" class="text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="editForm" onsubmit="submitEditCamera(event)" class="p-5 space-y-4">
            <input type="hidden" name="id" id="editCameraId">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Camera Name</label>
                <input type="text" name="name" id="editName" required
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Stream Type</label>
                <select name="type" id="editType" required
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <option value="HLS">HLS (.m3u8)</option>
                    <option value="URL">URL (Vendor)</option>
                    <option value="YOUTUBE">YouTube</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Stream URL</label>
                <input type="url" name="url" id="editUrl" required placeholder="https://example.com/stream.m3u8"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">HLS: tautan .m3u8 langsung. URL (Vendor): tempel link /livestream/iOS/...</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Kecamatan</label>
                <input type="text" name="kecamatan" id="editKecamatan" placeholder="Contoh: Sukadana"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Latitude</label>
                    <input type="number" name="lat" step="any" id="editLat"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Longitude</label>
                    <input type="number" name="lng" step="any" id="editLng"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pick Location on Map</label>
                <div id="editPickerMap" class="w-full rounded-lg border border-gray-200 dark:border-gray-700" style="height: 220px;"></div>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Click on the map to set coordinates</p>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="hideEditModal()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600">Cancel</button>
                <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<div id="addModal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-5 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Add Camera</h3>
            <button onclick="hideAddModal()" class="text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="addForm" onsubmit="submitCamera(event)" class="p-5 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Camera Name</label>
                <input type="text" name="name" required
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Stream Type</label>
                <select name="type" required
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <option value="HLS">HLS (.m3u8)</option>
                    <option value="URL">URL (Vendor)</option>
                    <option value="YOUTUBE">YouTube</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Stream URL</label>
                <input type="url" name="url" required placeholder="https://example.com/stream.m3u8"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">HLS: tautan .m3u8 langsung. URL (Vendor): tempel link /livestream/iOS/...</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Kecamatan</label>
                <input type="text" name="kecamatan" placeholder="Contoh: Sukadana"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Latitude</label>
                    <input type="number" name="lat" step="any" id="camLat"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Longitude</label>
                    <input type="number" name="lng" step="any" id="camLng"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pick Location on Map</label>
                <div id="pickerMap" class="w-full rounded-lg border border-gray-200 dark:border-gray-700" style="height: 220px;"></div>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Click on the map to set coordinates</p>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="hideAddModal()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600">Cancel</button>
                <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Save Camera</button>
            </div>
        </form>
    </div>
</div>
{{-- Player Error Alerts --}}
<div id="player-alerts" class="mb-4 space-y-2"></div>

{{-- Status Change Modal --}}
<div id="status-modal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-sm">
        <div class="flex items-center justify-between p-5 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white" id="status-modal-title">Change Status</h3>
            <button onclick="closeStatusModal()" class="text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="p-5 space-y-1">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-2 text-center" id="status-modal-camera"></p>
            <input type="hidden" id="status-modal-id">
            <button onclick="changeStatusBtn('ONLINE')" class="w-full px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Online</button>
            <button onclick="changeStatusBtn('DEGRADED')" class="w-full px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Degraded</button>
            <button onclick="changeStatusBtn('OFFLINE')" class="w-full px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Offline</button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@vite('resources/js/cameras.js')
@endpush