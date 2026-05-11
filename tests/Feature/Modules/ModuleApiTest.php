<?php

namespace Tests\Feature\Modules;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_modules(): void
    {
        $response = $this->actingAsAdmin()->getJson('/api/v1/modules');

        $response->assertOk()
            ->assertJsonPath('data.0.key', 'core')
            ->assertJsonPath('data.1.key', 'crm')
            ->assertJsonPath('data.2.key', 'lead-intake')
            ->assertJsonPath('data.3.key', 'reports')
            ->assertJsonPath('data.3.installed', false)
            ->assertJsonPath('data.3.enabled', false);
    }

    public function test_it_installs_enables_and_disables_reports(): void
    {
        $this->actingAsAdmin()
            ->postJson('/api/v1/modules/reports/install')
            ->assertOk()
            ->assertJsonPath('message', 'Module [reports] installed.')
            ->assertJsonPath('data.key', 'reports')
            ->assertJsonPath('data.installed', true)
            ->assertJsonPath('data.enabled', false);

        $this->actingAsAdmin()
            ->postJson('/api/v1/modules/reports/enable')
            ->assertOk()
            ->assertJsonPath('message', 'Module [reports] enabled.')
            ->assertJsonPath('data.key', 'reports')
            ->assertJsonPath('data.enabled', true);

        $this->actingAsAdmin()
            ->postJson('/api/v1/modules/reports/disable')
            ->assertOk()
            ->assertJsonPath('message', 'Module [reports] disabled.')
            ->assertJsonPath('data.key', 'reports')
            ->assertJsonPath('data.enabled', false);
    }

    public function test_it_returns_validation_errors_for_protected_or_unknown_modules(): void
    {
        $this->actingAsAdmin()
            ->postJson('/api/v1/modules/core/disable')
            ->assertStatus(422)
            ->assertJsonPath('message', 'The core module cannot be disabled.');

        $this->actingAsAdmin()
            ->postJson('/api/v1/modules/billing/enable')
            ->assertNotFound()
            ->assertJsonPath('message', 'Module [billing] was not found.');
    }

    private function actingAsAdmin(): self
    {
        return $this->actingAs(User::factory()->create(['role' => 'admin']));
    }
}
