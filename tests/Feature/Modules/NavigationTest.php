<?php

namespace Tests\Feature\Modules;

use App\Models\User;
use App\Support\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_comes_from_enabled_modules_only(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'viewer']))
            ->getJson('/api/v1/navigation');

        $response->assertOk();

        $routes = collect($response->json('data'))->pluck('route');

        $this->assertTrue($routes->contains('/dashboard'));
        $this->assertTrue($routes->contains('/companies'));
        $this->assertTrue($routes->contains('/lead-intake'));
        $this->assertFalse($routes->contains('/admin/modules'));
        $this->assertFalse($routes->contains('/reports'));
    }

    public function test_admin_navigation_includes_module_manager(): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson('/api/v1/navigation');

        $response->assertOk();

        $routes = collect($response->json('data'))->pluck('route');

        $this->assertTrue($routes->contains('/admin/modules'));
    }

    public function test_reports_navigation_appears_when_reports_is_enabled(): void
    {
        app(ModuleManager::class)->enable('reports');

        $response = $this->actingAs(User::factory()->create(['role' => 'viewer']))
            ->getJson('/api/v1/navigation');

        $response->assertOk();

        $routes = collect($response->json('data'))->pluck('route');

        $this->assertTrue($routes->contains('/reports'));
    }

    public function test_navigation_removes_items_from_disabled_modules(): void
    {
        app(ModuleManager::class)->disable('crm');

        $response = $this->actingAs(User::factory()->create(['role' => 'viewer']))
            ->getJson('/api/v1/navigation');

        $response->assertOk();

        $routes = collect($response->json('data'))->pluck('route');

        $this->assertFalse($routes->contains('/dashboard'));
        $this->assertFalse($routes->contains('/companies'));
        $this->assertFalse($routes->contains('/contacts'));
        $this->assertFalse($routes->contains('/deals'));
        $this->assertFalse($routes->contains('/tasks'));
        $this->assertFalse($routes->contains('/activities'));
        $this->assertTrue($routes->contains('/lead-intake'));
    }
}
