<?php

namespace App\Http\Controllers;

use App\Models\Camera;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->isOperator()) {
            $cameras = Camera::all();
            $cameraCount = Camera::count();
            $onlineCount = Camera::where('status', 'ONLINE')->count();
            $degradedCount = Camera::where('status', 'DEGRADED')->count();
            $offlineCount = Camera::where('status', 'OFFLINE')->count();
        } else {
            $cameras = Camera::where('user_id', $user->id)->get();
            $cameraCount = $cameras->count();
            $onlineCount = $cameras->where('status', 'ONLINE')->count();
            $degradedCount = $cameras->where('status', 'DEGRADED')->count();
            $offlineCount = $cameras->where('status', 'OFFLINE')->count();
        }

        return view('dashboard.index', compact(
            'cameras', 'cameraCount', 'onlineCount', 'degradedCount', 'offlineCount'
        ));
    }

    public function matrix()
    {
        abort_unless(auth()->user()->isOperator(), 403);

        $user = auth()->user();
        $cameras = Camera::visibleTo($user)->get()->map(function ($c) {
            $c->makeHidden('url');

            return $c;
        });

        return view('dashboard.matrix', compact('cameras'));
    }
}
