<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CameraViewController;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\ChangePasswordController;
use App\Http\Controllers\ControlTowerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverViewController;
use App\Http\Controllers\MapViewController;
use App\Http\Controllers\StreamProxyController;
use App\Models\Camera;
use App\Models\EmergencyLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $cameras = Camera::whereIn('status', ['ONLINE', 'OFFLINE'])->get()->map(function ($c) {
        $c->makeHidden('url');

        return $c;
    });

    return view('welcome', compact('cameras'));
});

Route::get('/nvr', function () {
    $cameras = Camera::all()->map(function ($c) {
        if (! in_array($c->type, ['YOUTUBE', 'EMBED'])) {
            $c->makeHidden('url');
        }

        return $c;
    });

    return view('nvr', compact('cameras'));
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth');
Route::get('/captcha', [CaptchaController::class, 'image']);

Route::get('/api/proxy/stream/{camera}/{path?}', StreamProxyController::class)->where('path', '.*');

Route::get('/api/public/cameras', function (Request $request) {
    $query = Camera::orderBy('id');

    if ($request->has('limit')) {
        $query->take(max(1, min(5, (int) $request->input('limit'))));
    } elseif ($request->has('page')) {
        $page = max(1, (int) $request->input('page'));
        $query->skip(($page - 1) * 5)->take(5);
    }

    return $query->get()->map(function ($c) {
        if (! in_array($c->type, ['YOUTUBE', 'EMBED'])) {
            $c->makeHidden('url');
        }

        return $c;
    });
});

Route::post('/api/emergency/call-112', function (Request $request) {
    $validated = $request->validate([
        'lat' => 'required|numeric',
        'lng' => 'required|numeric',
    ]);

    $location = EmergencyLog::reverseGeocode(
        (float) $validated['lat'], (float) $validated['lng']
    );

    $log = EmergencyLog::create([
        'vehicle_id' => null,
        'user_id' => auth()->id(),
        'lat' => $validated['lat'],
        'lng' => $validated['lng'],
        'desa' => $location['desa'],
        'kecamatan' => $location['kecamatan'],
        'road' => $location['road'],
        'status' => 'PENDING',
        'source' => 'web_112',
        'description' => 'Emergency call 112 from website',
        'captured_at' => now(),
    ]);

    return response()->json($log, 201);
});

Route::get('/api/control-tower/health', [ControlTowerController::class, 'health'])->middleware('auth');
Route::get('/api/control-tower/active-users', [ControlTowerController::class, 'activeUsers'])->middleware('auth');
Route::delete('/api/control-tower/active-users/{session}', [ControlTowerController::class, 'destroySession'])->middleware('auth');
Route::get('/api/control-tower/camera-health', [ControlTowerController::class, 'cameraHealth'])->middleware('auth');
Route::get('/api/control-tower/camera-counts', [ControlTowerController::class, 'cameraCounts'])->middleware('auth');
Route::get('/api/control-tower/emergency-logs', [ControlTowerController::class, 'emergencyLogs'])->middleware('auth');
Route::put('/api/control-tower/emergency-logs/{id}', [ControlTowerController::class, 'updateEmergencyStatus'])->middleware('auth');

Route::middleware('auth')->prefix('dashboard')->group(function () {
    Route::get('/', [DashboardController::class, 'index']);
    Route::get('/matrix', [DashboardController::class, 'matrix']);
    Route::get('/cameras', [CameraViewController::class, 'index']);
    Route::get('/map', [MapViewController::class, 'index']);
    Route::get('/control-tower', [ControlTowerController::class, 'index']);
    Route::get('/driver', [DriverViewController::class, 'index']);

    Route::get('/change-password', [ChangePasswordController::class, 'index']);
    Route::post('/change-password', [ChangePasswordController::class, 'update']);

    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);

        Route::get('/clear-stream-cache', function () {
            Artisan::call('stream-cache:clear');

            return redirect()->back()->with('success', 'Stream cache cleared: '.Artisan::output());
        });
    });
});
