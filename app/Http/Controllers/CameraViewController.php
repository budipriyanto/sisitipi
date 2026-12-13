<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use Illuminate\View\View;

class CameraViewController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $cameras = Camera::visibleTo($user)->orderBy('name')->paginate(4);

        $cameras->each(fn ($cam) => $cam->loadPing());

        return view('dashboard.cameras', compact('cameras'));
    }
}
