<?php

namespace Tests\Feature\Modules;

use App\Support\Modules\ModuleRegistry;
use Tests\TestCase;

class ModuleRegistryTest extends TestCase
{
    public function test_it_discovers_module_manifests(): void
    {
        $modules = app(ModuleRegistry::class)->all();

        $this->assertSame(['core', 'crm', 'lead-intake', 'reports'], array_column($modules, 'key'));
        $this->assertSame('Core', $modules[0]['name']);
        $this->assertSame('CRM', $modules[1]['name']);
        $this->assertSame('Lead Intake', $modules[2]['name']);
        $this->assertSame('Reports', $modules[3]['name']);
    }

    public function test_it_can_find_a_module_by_key(): void
    {
        $module = app(ModuleRegistry::class)->find('reports');

        $this->assertSame('reports', $module['key']);
        $this->assertFalse($module['enabled_by_default']);
        $this->assertSame('/reports', $module['navigation'][0]['route']);
    }
}
