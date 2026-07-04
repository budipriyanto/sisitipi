<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use App\Models\EmergencyLog;
use App\Models\Vehicle;
use Illuminate\View\View;

class MapViewController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $cameras = Camera::select('id', 'name', 'lat', 'lng', 'status', 'type', 'url', 'kecamatan')->visibleTo($user)->get();
        $vehicles = Vehicle::select('id', 'name', 'lat', 'lng', 'status', 'plate_number', 'driver_name')->get();

        $emergencyLogs = collect();
        if ($user->isCallTaker() || $user->isAdmin()) {
            $emergencyLogs = EmergencyLog::select('id', 'lat', 'lng', 'status', 'source', 'captured_at')
                ->whereNotNull('lat')->whereNotNull('lng')->get();
        }

        return view('dashboard.map', compact('cameras', 'vehicles', 'emergencyLogs'));
    }
}
