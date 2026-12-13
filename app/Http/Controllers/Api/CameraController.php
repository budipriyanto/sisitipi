<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Camera;
use App\Services\VendorStreamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class CameraController extends Controller
{
    public function index(): JsonResponse
    {
        $cameras = Camera::with('user')->get();

        $cameras->each(function ($cam) {
            $cam->loadPing();
            $cam->append(['ping_ms', 'ping_ok', 'ping_checked_at']);
        });

        return response()->json($cameras);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:HLS,YOUTUBE,URL',
            'url' => 'required|string',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
            'status' => 'nullable|in:ONLINE,DEGRADED,OFFLINE',
            'kecamatan' => 'nullable|string|max:255',
        ]);

        $validated = $this->normalizeVendorStream($validated, null);

        $camera = Camera::create($validated + ['user_id' => $request->user()->id]);

        return response()->json($camera, 201);
    }

    public function show(Camera $camera): JsonResponse
    {
        $camera->load('user');
        $camera->loadPing();
        $camera->append(['ping_ms', 'ping_ok', 'ping_checked_at']);

        return response()->json($camera);
    }

    public function update(Request $request, Camera $camera): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:HLS,YOUTUBE,URL',
            'url' => 'sometimes|string',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
            'status' => 'nullable|in:ONLINE,DEGRADED,OFFLINE',
            'kecamatan' => 'nullable|string|max:255',
        ]);

        $validated = $this->normalizeVendorStream($validated, $camera);

        $camera->update($validated);

        return response()->json($camera);
    }

    /**
     * Resolve vendor /livestream/iOS/{token} URLs into the real .m3u8 stream.
     * If the vendor is unreachable the camera is saved as pending (OFFLINE)
     * and the keep-alive worker retries later.
     */
    private function normalizeVendorStream(array $data, ?Camera $camera): array
    {
        $service = app(VendorStreamService::class);
        $type = $data['type'] ?? $camera?->type;

        if ($type !== 'URL') {
            if ($camera && $camera->type === 'URL') {
                $data['stream_token'] = null;
                $data['stream_id'] = null;
            }

            return $data;
        }

        if (! array_key_exists('url', $data)) {
            return $data;
        }

        $url = trim((string) $data['url']);
        $token = $service->extractToken($url);

        if ($token === null) {
            if ($camera && $camera->stream_token && $service->isVendorStreamUrl($url)) {
                $data['stream_token'] = $camera->stream_token;
                $data['stream_id'] = $camera->stream_id ?: $service->streamIdFromUrl($url);

                return $data;
            }

            throw ValidationException::withMessages([
                'url' => 'Format link vendor tidak valid. Tempel link /livestream/iOS/{token}.',
            ]);
        }

        if ($camera && $camera->type === 'URL' && $camera->stream_token === $token
            && $camera->stream_id && ! $service->isPlayerUrl($camera->url)) {
            $data['stream_token'] = $token;
            $data['stream_id'] = $camera->stream_id;
            $data['url'] = $camera->url;

            return $data;
        }

        $resolved = $service->start($token);

        $data['stream_token'] = $token;

        if ($resolved) {
            $data['url'] = $resolved['hls_url'];
            $data['stream_id'] = $resolved['stream_id'];

            if (($data['status'] ?? null) === null) {
                $data['status'] = 'ONLINE';
            }
        } else {
            $data['url'] = $url;
            $data['stream_id'] = null;
            $data['status'] = 'OFFLINE';
        }

        return $data;
    }

    public function destroy(Camera $camera): JsonResponse
    {
        $camera->update(['status' => 'DEGRADED']);

        return response()->json(['message' => 'Camera set to DEGRADED']);
    }

    public function search(Request $request): JsonResponse
    {
        $q = $request->query('q', '');
        $user = $request->user();
        $cameras = Camera::visibleTo($user)
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('kecamatan', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->get();

        $cameras->each(fn ($cam) => $cam->loadPing());

        return response()->json($cameras->map(function ($cam) use ($user) {
            return [
                'id' => $cam->id,
                'name' => $cam->name,
                'type' => $cam->type,
                'url' => $cam->url,
                'status' => $cam->status,
                'kecamatan' => $cam->kecamatan,
                'lat' => $cam->lat,
                'lng' => $cam->lng,
                'ping_url' => $cam->ping_url,
                'ping_ms' => $cam->ping_ms,
                'ping_ok' => $cam->ping_ok,
                'ping_checked_at' => $cam->ping_checked_at,
                'owned' => $cam->user_id === $user->id,
            ];
        }));
    }

    public function ping(Camera $camera): JsonResponse
    {
        Cache::forget('cam-ping-'.$camera->id);
        $camera->loadPing(
            25,
            (int) config('cameras.ping_attempts', 3),
            (int) config('cameras.ping_retry_delay_ms', 300)
        );

        return response()->json([
            'ping_ms' => $camera->ping_ms,
            'ping_ok' => $camera->ping_ok,
            'ping_url' => $camera->ping_url,
            'ping_checked_at' => $camera->ping_checked_at,
        ]);
    }
}
