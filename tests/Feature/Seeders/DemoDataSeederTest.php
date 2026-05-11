<?php

namespace Tests\Feature\Seeders;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\InstalledModule;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_realistic_demo_data_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::query()->count());
        $this->assertSame(8, Company::query()->count());
        $this->assertSame(15, Contact::query()->count());
        $this->assertSame(12, Deal::query()->count());
        $this->assertSame(20, Task::query()->count());
        $this->assertGreaterThanOrEqual(8, Activity::query()->count());

        $this->assertDatabaseHas('installed_modules', [
            'module_key' => 'core',
            'enabled' => true,
        ]);
        $this->assertDatabaseHas('installed_modules', [
            'module_key' => 'crm',
            'enabled' => true,
        ]);
        $this->assertDatabaseHas('installed_modules', [
            'module_key' => 'lead-intake',
            'enabled' => true,
        ]);
        $this->assertDatabaseHas('installed_modules', [
            'module_key' => 'reports',
            'enabled' => false,
        ]);

        $this->assertSame(4, InstalledModule::query()->count());
    }
}
