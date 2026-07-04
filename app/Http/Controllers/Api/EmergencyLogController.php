<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmergencyLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmergencyLogController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(EmergencyLog::with(['vehicle', 'user'])->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|string|exists:vehicles,id',
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
            'photo' => 'nullable|string',
            'captured_at' => 'required|date',
        ]);

        $location = EmergencyLog::reverseGeocode(
            (float) $validated['lat'], (float) $validated['lng']
        );

        $log = EmergencyLog::create($validated + [
            'user_id' => $request->user()->id,
            'road' => $location['road'],
            'desa' => $location['desa'],
            'kecamatan' => $location['kecamatan'],
        ]);

        return response()->json($log, 201);
    }
}
