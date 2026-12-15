<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\PhotoController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\TrackController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('ping', fn () => ['ok' => true, 'time' => now()->toIso8601String()]);

    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/password', [AuthController::class, 'changePassword']);

        Route::post('sync/pull', [SyncController::class, 'pull'])->middleware('throttle:sync');
        Route::post('sync/push', [SyncController::class, 'push'])->middleware('throttle:sync');

        Route::post('photos/{uuid}/file', [PhotoController::class, 'upload'])->middleware('throttle:photos');
        Route::get('photos/{uuid}/url', [PhotoController::class, 'url'])->middleware('throttle:photos');

        Route::post('tracks', [TrackController::class, 'store'])->middleware('throttle:sync');
    });
});
