<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GpsLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GpsLogController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|string|exists:vehicles,id',
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
            'speed' => 'nullable|numeric',
            'captured_at' => 'required|date',
        ]);

        $log = GpsLog::create($validated);

        return response()->json($log, 201);
    }
}
