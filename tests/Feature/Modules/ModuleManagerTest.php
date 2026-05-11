<?php

namespace Tests\Feature\Modules;

use App\Models\InstalledModule;
use App\Support\Modules\CannotDisableCoreModule;
use App\Support\Modules\ModuleManager;
use App\Support\Modules\UnknownModule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_installs_default_modules_without_installing_reports(): void
    {
        $manager = app(ModuleManager::class);

        $manager->syncDefaults();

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
        $this->assertDatabaseMissing('installed_modules', [
            'module_key' => 'reports',
        ]);
    }

    public function test_it_lists_discovered_modules_with_install_state(): void
    {
        $modules = app(ModuleManager::class)->all();

        $reports = collect($modules)->firstWhere('key', 'reports');
        $crm = collect($modules)->firstWhere('key', 'crm');

        $this->assertTrue($crm['installed']);
        $this->assertTrue($crm['enabled']);
        $this->assertFalse($reports['installed']);
        $this->assertFalse($reports['enabled']);
    }

    public function test_it_can_install_enable_and_disable_reports(): void
    {
        $manager = app(ModuleManager::class);

        $installed = $manager->install('reports');

        $this->assertSame('reports', $installed->module_key);
        $this->assertFalse($installed->enabled);

        $enabled = $manager->enable('reports');

        $this->assertTrue($enabled->enabled);

        $disabled = $manager->disable('reports');

        $this->assertFalse($disabled->enabled);
    }

    public function test_enable_auto_installs_a_discovered_module(): void
    {
        $manager = app(ModuleManager::class);

        $enabled = $manager->enable('reports');

        $this->assertSame('reports', $enabled->module_key);
        $this->assertTrue($enabled->enabled);
        $this->assertNotNull($enabled->installed_at);
    }

    public function test_core_cannot_be_disabled(): void
    {
        $this->expectException(CannotDisableCoreModule::class);

        app(ModuleManager::class)->disable('core');
    }

    public function test_unknown_modules_are_rejected(): void
    {
        $this->expectException(UnknownModule::class);

        app(ModuleManager::class)->enable('billing');
    }

    public function test_sync_defaults_repairs_core_if_it_is_ever_disabled(): void
    {
        InstalledModule::query()->create([
            'module_key' => 'core',
            'enabled' => false,
            'installed_at' => now(),
        ]);

        app(ModuleManager::class)->syncDefaults();

        $this->assertDatabaseHas('installed_modules', [
            'module_key' => 'core',
            'enabled' => true,
        ]);
    }
}
