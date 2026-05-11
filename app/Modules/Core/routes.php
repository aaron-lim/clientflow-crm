<?php

use App\Modules\Core\Controllers\AuthController;
use App\Modules\Core\Controllers\ModuleController;
use App\Modules\Core\Controllers\NavigationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('web')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth');
    Route::get('/auth/user', [AuthController::class, 'user'])->middleware('auth');

    Route::get('/navigation', NavigationController::class)->middleware('auth');

    Route::middleware(['auth', 'role:admin'])->group(function (): void {
        Route::get('/modules', [ModuleController::class, 'index']);
        Route::post('/modules/{moduleKey}/install', [ModuleController::class, 'install']);
        Route::post('/modules/{moduleKey}/enable', [ModuleController::class, 'enable']);
        Route::post('/modules/{moduleKey}/disable', [ModuleController::class, 'disable']);
    });
});
