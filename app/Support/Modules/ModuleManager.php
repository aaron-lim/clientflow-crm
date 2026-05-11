<?php

namespace App\Support\Modules;

use App\Models\InstalledModule;

class ModuleManager
{
    public function __construct(private readonly ModuleRegistry $registry) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $this->syncDefaults();

        $installedModules = InstalledModule::query()
            ->get()
            ->keyBy('module_key');

        return array_map(
            fn (array $module): array => $this->withState($module, $installedModules->get($module['key'])),
            $this->registry->all()
        );
    }

    public function install(string $moduleKey): InstalledModule
    {
        $this->registry->get($moduleKey);
        $this->syncDefaults();

        return InstalledModule::query()->firstOrCreate(
            ['module_key' => $moduleKey],
            [
                'enabled' => false,
                'installed_at' => now(),
            ]
        );
    }

    public function enable(string $moduleKey): InstalledModule
    {
        $this->registry->get($moduleKey);
        $this->syncDefaults();

        $installedModule = InstalledModule::query()->firstOrCreate(
            ['module_key' => $moduleKey],
            [
                'enabled' => true,
                'installed_at' => now(),
            ]
        );

        if (! $installedModule->enabled) {
            $installedModule->forceFill(['enabled' => true])->save();
        }

        return $installedModule->refresh();
    }

    public function disable(string $moduleKey): InstalledModule
    {
        $this->registry->get($moduleKey);

        if ($moduleKey === 'core') {
            throw CannotDisableCoreModule::make();
        }

        $this->syncDefaults();

        $installedModule = InstalledModule::query()->firstOrCreate(
            ['module_key' => $moduleKey],
            [
                'enabled' => false,
                'installed_at' => now(),
            ]
        );

        if ($installedModule->enabled) {
            $installedModule->forceFill(['enabled' => false])->save();
        }

        return $installedModule->refresh();
    }

    public function isEnabled(string $moduleKey): bool
    {
        if (! $this->registry->find($moduleKey)) {
            return false;
        }

        $this->syncDefaults();

        return InstalledModule::query()
            ->where('module_key', $moduleKey)
            ->where('enabled', true)
            ->exists();
    }

    public function syncDefaults(): void
    {
        foreach ($this->registry->all() as $module) {
            if (! $module['enabled_by_default']) {
                continue;
            }

            $installedModule = InstalledModule::query()->firstOrCreate(
                ['module_key' => $module['key']],
                [
                    'enabled' => true,
                    'installed_at' => now(),
                ]
            );

            if ($module['key'] === 'core' && ! $installedModule->enabled) {
                $installedModule->forceFill(['enabled' => true])->save();
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function findWithState(string $moduleKey): array
    {
        $module = $this->registry->get($moduleKey);

        return $this->withState(
            $module,
            InstalledModule::query()->where('module_key', $moduleKey)->first()
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function withState(array $module, ?InstalledModule $installedModule): array
    {
        return [
            'key' => $module['key'],
            'name' => $module['name'],
            'description' => $module['description'],
            'version' => $module['version'],
            'enabled_by_default' => $module['enabled_by_default'],
            'navigation' => $module['navigation'],
            'installed' => $installedModule !== null,
            'enabled' => (bool) $installedModule?->enabled,
            'installed_at' => $installedModule?->installed_at?->toISOString(),
        ];
    }
}
