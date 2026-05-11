<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_users_with_expected_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@example.com')->first();
        $sales = User::query()->where('email', 'sales@example.com')->first();
        $viewer = User::query()->where('email', 'viewer@example.com')->first();

        $this->assertSame('admin', $admin?->role);
        $this->assertSame('sales', $sales?->role);
        $this->assertSame('viewer', $viewer?->role);

        $this->assertTrue(Hash::check('secretPwd123', $admin->password));
        $this->assertTrue(Hash::check('password', $sales->password));
        $this->assertTrue(Hash::check('password', $viewer->password));
    }
}
