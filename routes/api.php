<?php

declare(strict_types=1);

use App\Http\Controllers\Api\MonitorController as ApiMonitorController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::apiResource('monitors', ApiMonitorController::class)->names('api.monitors');
});
