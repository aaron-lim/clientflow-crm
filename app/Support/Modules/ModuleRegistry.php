<?php

namespace App\Support\Modules;

use UnexpectedValueException;

class ModuleRegistry
{
    /**
     * @var array<int, string>
     */
    private const array REQUIRED_MANIFEST_KEYS = [
        'key',
        'name',
        'description',
        'version',
        'enabled_by_default',
    ];

    /**
     * @var array<int, string>
     */
    private const array REQUIRED_NAVIGATION_KEYS = [
        'label',
        'route',
        'icon',
        'permission',
    ];

    /**
     * @var array<int, array<string, mixed>>|null
     */
    private ?array $modules = null;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->modules ??= array_map(
            fn (string $path): array => $this->normalize($path),
            $this->manifestPaths()
        );
    }

    /**
     * @return array<int, string>
     */
    private function manifestPaths(): array
    {
        $manifestPaths = glob(app_path('Modules/*/module.php')) ?: [];
        sort($manifestPaths, SORT_NATURAL | SORT_FLAG_CASE);

        return $manifestPaths;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $moduleKey): ?array
    {
        foreach ($this->all() as $module) {
            if ($module['key'] === $moduleKey) {
                return $module;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $moduleKey): array
    {
        return $this->find($moduleKey) ?? throw UnknownModule::forKey($moduleKey);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalize(string $manifestPath): array
    {
        $manifest = $this->loadManifest($manifestPath);

        return [
            'key' => $manifest['key'],
            'name' => $manifest['name'],
            'description' => $manifest['description'],
            'version' => $manifest['version'],
            'enabled_by_default' => (bool) $manifest['enabled_by_default'],
            'navigation' => $this->normalizeNavigation($manifest['navigation'] ?? [], $manifestPath),
            'path' => dirname($manifestPath),
            'routes_path' => dirname($manifestPath).'/routes.php',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadManifest(string $manifestPath): array
    {
        $manifest = require $manifestPath;

        foreach (self::REQUIRED_MANIFEST_KEYS as $key) {
            if (! array_key_exists($key, $manifest)) {
                throw new UnexpectedValueException("Module manifest [{$manifestPath}] is missing [{$key}].");
            }
        }

        return $manifest;
    }

    /**
     * @param  array<int, array<string, mixed>>  $navigation
     * @return array<int, array<string, string>>
     */
    private function normalizeNavigation(array $navigation, string $manifestPath): array
    {
        return array_values(array_map(function (array $item) use ($manifestPath): array {
            foreach (self::REQUIRED_NAVIGATION_KEYS as $key) {
                if (! array_key_exists($key, $item)) {
                    throw new UnexpectedValueException("Navigation item in [{$manifestPath}] is missing [{$key}].");
                }
            }

            return [
                'label' => $item['label'],
                'route' => $item['route'],
                'icon' => $item['icon'],
                'permission' => $item['permission'],
            ];
        }, $navigation));
    }
}
