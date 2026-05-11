<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_helpers_match_stage_three_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sales = User::factory()->create(['role' => 'sales']);
        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->assertTrue($admin->canManageModules());
        $this->assertTrue($admin->canManageCrmData());
        $this->assertTrue($admin->canViewCrmData());

        $this->assertFalse($sales->canManageModules());
        $this->assertTrue($sales->canManageCrmData());
        $this->assertTrue($sales->canViewCrmData());

        $this->assertFalse($viewer->canManageModules());
        $this->assertFalse($viewer->canManageCrmData());
        $this->assertTrue($viewer->canViewCrmData());
    }
}
