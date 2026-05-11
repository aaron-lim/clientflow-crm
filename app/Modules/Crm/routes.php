<?php

use App\Modules\Crm\Controllers\ActivityController;
use App\Modules\Crm\Controllers\CompanyController;
use App\Modules\Crm\Controllers\ContactController;
use App\Modules\Crm\Controllers\DashboardController;
use App\Modules\Crm\Controllers\DealController;
use App\Modules\Crm\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['web', 'auth', 'module.enabled:crm'])
    ->group(function (): void {
        Route::get('dashboard', DashboardController::class);
        Route::get('activities', [ActivityController::class, 'index']);
        Route::apiResource('companies', CompanyController::class);
        Route::apiResource('contacts', ContactController::class);
        Route::patch('deals/{deal}/stage', [DealController::class, 'updateStage']);
        Route::apiResource('deals', DealController::class);
        Route::patch('tasks/{task}/complete', [TaskController::class, 'complete']);
        Route::apiResource('tasks', TaskController::class);
    });
