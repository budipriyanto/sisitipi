<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CameraController;
use App\Http\Controllers\Api\EmergencyLogController;
use App\Http\Controllers\Api\GpsLogController;
use App\Http\Controllers\Api\VehicleController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/cameras/search', [CameraController::class, 'search']);
    Route::apiResource('cameras', CameraController::class);
    Route::post('/cameras/{camera}/ping', [CameraController::class, 'ping']);

    Route::apiResource('vehicles', VehicleController::class);

    Route::post('/gps-logs', [GpsLogController::class, 'store']);

    Route::get('/emergency', [EmergencyLogController::class, 'index']);
    Route::post('/emergency', [EmergencyLogController::class, 'store']);

});
