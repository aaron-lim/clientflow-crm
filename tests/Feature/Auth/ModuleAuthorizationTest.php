<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_module_management(): void
    {
        $this->getJson('/api/v1/modules')
            ->assertUnauthorized();

        $this->postJson('/api/v1/modules/reports/enable')
            ->assertUnauthorized();
    }

    public function test_admin_can_manage_modules(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson('/api/v1/modules')
            ->assertOk()
            ->assertJsonPath('data.3.key', 'reports');

        $this->actingAs($admin)
            ->postJson('/api/v1/modules/reports/enable')
            ->assertOk()
            ->assertJsonPath('data.key', 'reports')
            ->assertJsonPath('data.enabled', true);
    }

    public function test_sales_and_viewer_cannot_manage_modules(): void
    {
        foreach (['sales', 'viewer'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->getJson('/api/v1/modules')
                ->assertForbidden();

            $this->actingAs($user)
                ->postJson('/api/v1/modules/reports/enable')
                ->assertForbidden();
        }
    }

    public function test_navigation_requires_authenticated_user_but_not_admin_role(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->getJson('/api/v1/navigation')
            ->assertUnauthorized();

        $this->actingAs($viewer)
            ->getJson('/api/v1/navigation')
            ->assertOk()
            ->assertJsonPath('data.0.route', '/dashboard');
    }
}
