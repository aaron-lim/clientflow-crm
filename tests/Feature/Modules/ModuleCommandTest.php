<?php

namespace Tests\Feature\Modules;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_commands_manage_module_state(): void
    {
        $this->artisan('module:list')
            ->assertSuccessful();

        $this->artisan('module:install', ['moduleKey' => 'reports'])
            ->expectsOutputToContain('Installed module [reports].')
            ->assertSuccessful();

        $this->artisan('module:enable', ['moduleKey' => 'reports'])
            ->expectsOutputToContain('Enabled module [reports].')
            ->assertSuccessful();

        $this->assertDatabaseHas('installed_modules', [
            'module_key' => 'reports',
            'enabled' => true,
        ]);

        $this->artisan('module:disable', ['moduleKey' => 'reports'])
            ->expectsOutputToContain('Disabled module [reports].')
            ->assertSuccessful();

        $this->assertDatabaseHas('installed_modules', [
            'module_key' => 'reports',
            'enabled' => false,
        ]);
    }
}
