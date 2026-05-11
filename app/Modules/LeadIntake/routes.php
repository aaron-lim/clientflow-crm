<?php

use App\Modules\LeadIntake\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware('module.enabled:lead-intake')
    ->group(function (): void {
        Route::post('lead-intake/leads', [LeadController::class, 'store']);
    });
