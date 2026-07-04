<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Camera;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CameraController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Camera::with('user')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:HLS,YOUTUBE',
            'url' => 'required|string',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
            'status' => 'nullable|in:ONLINE,DEGRADED,OFFLINE',
            'kecamatan' => 'nullable|string|max:255',
        ]);

        $camera = Camera::create($validated + ['user_id' => $request->user()->id]);

        return response()->json($camera, 201);
    }

    public function show(Camera $camera): JsonResponse
    {
        return response()->json($camera->load('user'));
    }

    public function update(Request $request, Camera $camera): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:HLS,YOUTUBE',
            'url' => 'sometimes|string',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
            'status' => 'nullable|in:ONLINE,DEGRADED,OFFLINE',
            'kecamatan' => 'nullable|string|max:255',
        ]);

        $camera->update($validated);

        return response()->json($camera);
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

        $cameras->each(fn ($cam) => $cam->status === 'DEGRADED' ? null : $cam->loadPing());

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
                'ping_ms' => $cam->ping_ms,
                'ping_ok' => $cam->ping_ok,
                'owned' => $cam->user_id === $user->id,
            ];
        }));
    }

    public function ping(Camera $camera): JsonResponse
    {
        if ($camera->status === 'DEGRADED') {
            return response()->json([
                'ping_ms' => $camera->ping_ms,
                'ping_ok' => $camera->ping_ok,
            ]);
        }
        Cache::forget('cam-ping-' . $camera->id);
        $camera->loadPing();

        return response()->json([
            'ping_ms' => $camera->ping_ms,
            'ping_ok' => $camera->ping_ok,
        ]);
    }
}
