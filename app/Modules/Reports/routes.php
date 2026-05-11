<?php

use App\Modules\Reports\Controllers\SummaryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['web', 'auth', 'module.enabled:reports'])
    ->group(function (): void {
        Route::get('reports/summary', SummaryController::class);
    });
