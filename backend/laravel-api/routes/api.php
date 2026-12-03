<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

\Illuminate\Support\Facades\Route::prefix('v1')
    ->middleware('auth:sanctum')
    ->group(function (): void {
        \Illuminate\Support\Facades\Route::apiResource(
            'monitors',
            \App\Http\Controllers\Api\V1\MonitorController::class
        );

        \Illuminate\Support\Facades\Route::post(
            'monitors/{monitor}/pause',
            [\App\Http\Controllers\Api\V1\MonitorController::class, 'pause']
        )->name('monitors.pause');

        \Illuminate\Support\Facades\Route::post(
            'monitors/{monitor}/activate',
            [\App\Http\Controllers\Api\V1\MonitorController::class, 'activate']
        )->name('monitors.activate');

        \Illuminate\Support\Facades\Route::apiResource(
            'monitor-groups',
            \App\Http\Controllers\Api\V1\MonitorGroupController::class
        );
    });
