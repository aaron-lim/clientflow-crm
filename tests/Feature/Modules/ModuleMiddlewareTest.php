<?php

namespace Tests\Feature\Modules;

use App\Support\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ModuleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_modules_return_a_clear_403_response(): void
    {
        Route::middleware('module.enabled:reports')->get('/api/__test/reports', fn () => response()->json([
            'ok' => true,
        ]));

        $this->getJson('/api/__test/reports')
            ->assertForbidden()
            ->assertJsonPath('message', 'The [reports] module is disabled.')
            ->assertJsonPath('error.code', 'module_disabled')
            ->assertJsonPath('error.module_key', 'reports');

        app(ModuleManager::class)->enable('reports');

        $this->getJson('/api/__test/reports')
            ->assertOk()
            ->assertJsonPath('ok', true);
    }
}
