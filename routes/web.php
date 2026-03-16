<?php

declare(strict_types=1);

use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\MonitorGroupController;
use App\Http\Controllers\PublicStatusPageController;
use App\Http\Controllers\StatusPageController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('status/{slug}', [PublicStatusPageController::class, 'show'])->name('status.show');

Route::middleware('guest')->group(function (): void {
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
    Route::get('register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
});

Route::post('logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function (): void {
    Route::get('dashboard', function () {
        return redirect()->route('monitors.index');
    })->name('dashboard');
    Route::get('monitors/{monitor}/export-checks', [MonitorController::class, 'exportChecks'])->name('monitors.export-checks');
    Route::get('monitors/{monitor}/downtime', [MonitorController::class, 'downtime'])->name('monitors.downtime');
    Route::resource('monitors', MonitorController::class);
    Route::resource('monitor-groups', MonitorGroupController::class)->parameters(['monitor-groups' => 'monitor_group']);
    Route::resource('tags', TagController::class);
    Route::resource('status-pages', StatusPageController::class);
    Route::get('api-docs', function () {
        return view('api-docs.index');
    })->name('api-docs.index');
    Route::get('api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
    Route::delete('api-tokens/{tokenId}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');
});
