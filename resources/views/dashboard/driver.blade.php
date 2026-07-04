@extends('layouts.dashboard')

@section('title', 'Driver Console')

@section('dashboard-content')
<div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Driver Console</h2>
    <p class="text-gray-500 text-sm mt-1">Fleet management and emergency response</p>
</div>

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700 mb-1">Select Vehicle</label>
    <select id="vehicle-select" class="rounded-lg border border-gray-300 px-3 py-2 text-sm w-full max-w-sm">
        <option value="">-- Select Vehicle --</option>
        @foreach($vehicles as $v)
        <option value="{{ $v->id }}" data-lat="{{ $v->lat }}" data-lng="{{ $v->lng }}">{{ $v->name }} ({{ $v->plate_number ?? 'N/A' }})</option>
        @endforeach
    </select>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="space-y-4">
        <div class="bg-white rounded-xl border border-gray-200 p-6 text-center">
            <p class="text-sm text-gray-500 mb-4">Panic Button</p>
            <button id="sos-button"
                class="w-32 h-32 rounded-full bg-red-600 text-white text-xl font-bold shadow-lg hover:bg-red-700 active:scale-95 transition-transform disabled:opacity-50 disabled:cursor-not-allowed"
                disabled>
                SOS
            </button>
            <p id="sos-status" class="text-sm text-gray-500 mt-3">Select a vehicle to enable</p>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 p-6">
            <p class="text-sm text-gray-500 mb-2">GPS Tracking</p>
            <div class="space-y-1 text-sm">
                <p>Latitude: <span id="gps-lat" class="font-mono text-gray-900">--</span></p>
                <p>Longitude: <span id="gps-lng" class="font-mono text-gray-900">--</span></p>
                <p>Accuracy: <span id="gps-acc" class="font-mono text-gray-900">--</span></p>
            </div>
            <div class="mt-2 flex gap-2">
                <button id="gps-start" class="text-xs bg-blue-600 text-white px-3 py-1.5 rounded-lg hover:bg-blue-700">Start GPS</button>
                <button id="gps-stop" class="text-xs border border-gray-300 text-gray-700 px-3 py-1.5 rounded-lg hover:bg-gray-50" disabled>Stop</button>
            </div>
        </div>
    </div>

    <div>
        <div class="bg-white rounded-xl border border-gray-200 p-6">
            <p class="text-sm text-gray-500 mb-2">Camera Capture</p>
            <div id="camera-preview" class="aspect-video bg-gray-100 rounded-lg flex items-center justify-center text-gray-400 text-sm mb-3">
                Camera preview
            </div>
            <div class="flex gap-2">
                <button id="cam-start" class="text-xs bg-blue-600 text-white px-3 py-1.5 rounded-lg hover:bg-blue-700">Open Camera</button>
                <button id="cam-capture" class="text-xs border border-gray-300 text-gray-700 px-3 py-1.5 rounded-lg hover:bg-gray-50" disabled>Capture</button>
            </div>
            <div id="captured-photo" class="mt-3 hidden">
                <p class="text-xs text-gray-500 mb-1">Captured photo:</p>
                <img id="photo-preview" class="w-full rounded-lg border border-gray-200" />
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    const vehicleSelect = document.getElementById('vehicle-select');
    const sosBtn = document.getElementById('sos-button');
    const sosStatus = document.getElementById('sos-status');
    const gpsLat = document.getElementById('gps-lat');
    const gpsLng = document.getElementById('gps-lng');
    const gpsAcc = document.getElementById('gps-acc');
    const gpsStart = document.getElementById('gps-start');
    const gpsStop = document.getElementById('gps-stop');
    const camStart = document.getElementById('cam-start');
    const camCapture = document.getElementById('cam-capture');
    const cameraPreview = document.getElementById('camera-preview');
    const capturedPhoto = document.getElementById('captured-photo');
    const photoPreview = document.getElementById('photo-preview');

    let selectedVehicleId = null;
    let watchId = null;
    let mediaStream = null;
    let currentLat = null;
    let currentLng = null;
    let capturedImage = null;

    vehicleSelect.addEventListener('change', function() {
        selectedVehicleId = this.value || null;
        sosBtn.disabled = !selectedVehicleId;
        sosStatus.textContent = selectedVehicleId ? 'Press SOS for emergency' : 'Select a vehicle to enable';
    });

    // SOS Panic Button
    sosBtn.addEventListener('click', async function() {
        if (!selectedVehicleId || !currentLat || !currentLng) {
            alert('GPS is required. Start GPS tracking first.');
            return;
        }

        // Capture photo if camera is active
        if (mediaStream) {
            capturePhoto();
        }

        this.disabled = true;
        this.textContent = 'SENDING...';

        try {
            await window.api.post('/api/emergency', {
                vehicle_id: selectedVehicleId,
                lat: currentLat,
                lng: currentLng,
                photo: capturedImage || null,
                captured_at: new Date().toISOString(),
            });
            sosStatus.textContent = '✅ Emergency signal sent!';
            sosStatus.className = 'text-sm text-green-600 mt-3';
            sosBtn.textContent = 'SOS';
        } catch (e) {
            sosStatus.textContent = '❌ Failed: ' + e.message;
            sosStatus.className = 'text-sm text-red-600 mt-3';
            sosBtn.textContent = 'SOS';
        }
        sosBtn.disabled = false;
    });

    // GPS Tracking
    gpsStart.addEventListener('click', function() {
        if (!navigator.geolocation) {
            alert('Geolocation not supported');
            return;
        }

        watchId = navigator.geolocation.watchPosition(
            async (pos) => {
                currentLat = pos.coords.latitude;
                currentLng = pos.coords.longitude;
                gpsLat.textContent = currentLat.toFixed(6);
                gpsLng.textContent = currentLng.toFixed(6);
                gpsAcc.textContent = pos.coords.accuracy.toFixed(0) + ' m';

                // Send GPS log if vehicle selected
                if (selectedVehicleId) {
                    try {
                        await window.api.post('/api/gps-logs', {
                            vehicle_id: selectedVehicleId,
                            lat: currentLat,
                            lng: currentLng,
                            speed: pos.coords.speed || null,
                            captured_at: new Date().toISOString(),
                        });
                    } catch (e) {
                        // silent fail
                    }
                }
            },
            (err) => {
                gpsLat.textContent = 'Error: ' + err.message;
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );

        gpsStart.disabled = true;
        gpsStop.disabled = false;
    });

    gpsStop.addEventListener('click', function() {
        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }
        gpsStart.disabled = false;
        gpsStop.disabled = true;
    });

    // Camera Capture
    function capturePhoto() {
        const canvas = document.createElement('canvas');
        const video = cameraPreview.querySelector('video');
        if (!video) return;
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        capturedImage = canvas.toDataURL('image/jpeg', 0.8);
        photoPreview.src = capturedImage;
        capturedPhoto.classList.remove('hidden');
    }

    camStart.addEventListener('click', async function() {
        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            const video = document.createElement('video');
            video.srcObject = mediaStream;
            video.autoplay = true;
            video.playsInline = true;
            video.className = 'w-full h-full object-cover rounded-lg';
            cameraPreview.innerHTML = '';
            cameraPreview.appendChild(video);
            camStart.textContent = 'Camera Active';
            camStart.className = 'text-xs bg-green-600 text-white px-3 py-1.5 rounded-lg';
            camStart.disabled = true;
            camCapture.disabled = false;
        } catch (e) {
            alert('Camera access denied: ' + e.message);
        }
    });

    camCapture.addEventListener('click', function() {
        capturePhoto();
    });

    // Stop media stream on page unload
    window.addEventListener('beforeunload', function() {
        if (mediaStream) mediaStream.getTracks().forEach(t => t.stop());
        if (watchId !== null) navigator.geolocation.clearWatch(watchId);
    });
})();
</script>
@endpush
