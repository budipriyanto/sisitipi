<div class="relative bg-gray-900 rounded-lg overflow-hidden aspect-video"
     data-video-player="{{ $type }}:{{ $url }}"
     @if(isset($name)) data-camera-name="{{ $name }}"@endif
     @if(isset($kecamatan) && $kecamatan) data-camera-location="Kec. {{ $kecamatan }}"@endif
     @if(isset($status)) data-camera-status="{{ $status }}"@endif
     @if(isset($pingUrl) && $pingUrl) data-camera-ping="{{ $pingUrl }}"@endif
     @if(isset($cameraId) && $cameraId) data-camera-id="{{ $cameraId }}"@endif>
    <div class="w-full h-full"></div>
    @if(isset($label))
    <div class="absolute bottom-2 left-2 bg-black/60 text-white text-xs px-2 py-1 rounded">{{ $label }}</div>
    @endif
</div>
