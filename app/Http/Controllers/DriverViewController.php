<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\View\View;

class DriverViewController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $vehicles = Vehicle::select('id', 'name', 'plate_number', 'driver_name', 'lat', 'lng', 'status')->get();

        return view('dashboard.driver', compact('vehicles'));
    }
}
