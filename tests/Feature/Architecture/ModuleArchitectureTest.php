<?php

namespace Tests\Feature\Architecture;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class ModuleArchitectureTest extends TestCase
{
    public function test_expected_internal_modules_have_manifests_and_route_files(): void
    {
        foreach ($this->expectedModules() as $directory => $expected) {
            $modulePath = app_path("Modules/{$directory}");
            $manifestPath = "{$modulePath}/module.php";
            $routesPath = "{$modulePath}/routes.php";

            $this->assertDirectoryExists($modulePath);
            $this->assertFileExists($manifestPath);
            $this->assertFileExists($routesPath);

            $manifest = require $manifestPath;

            $this->assertSame($expected['key'], $manifest['key']);
            $this->assertSame($expected['enabled_by_default'], $manifest['enabled_by_default']);
            $this->assertIsString($manifest['name']);
            $this->assertIsString($manifest['description']);
            $this->assertIsString($manifest['version']);
            $this->assertIsArray($manifest['navigation']);
        }
    }

    public function test_shared_architecture_directories_exist(): void
    {
        foreach ([
            app_path('Domain/Crm/Actions'),
            app_path('Domain/Crm/Events'),
            app_path('Domain/Crm/Services'),
            app_path('Support/Modules'),
        ] as $path) {
            $this->assertDirectoryExists($path);
        }
    }

    public function test_modules_do_not_reference_other_module_namespaces(): void
    {
        $moduleNames = array_keys($this->expectedModules());

        foreach ($moduleNames as $moduleName) {
            $modulePath = app_path("Modules/{$moduleName}");

            if (! is_dir($modulePath)) {
                continue;
            }

            foreach ($this->phpFiles($modulePath) as $filePath) {
                $contents = file_get_contents($filePath);

                foreach (array_diff($moduleNames, [$moduleName]) as $otherModuleName) {
                    $forbiddenNamespace = "App\\Modules\\{$otherModuleName}\\";

                    $this->assertStringNotContainsString(
                        $forbiddenNamespace,
                        $contents,
                        "{$filePath} must not depend on {$forbiddenNamespace}; move shared behavior into app/Domain, app/Models, or app/Support."
                    );
                }
            }
        }
    }

    /**
     * @return array<string, array{key: string, enabled_by_default: bool}>
     */
    private function expectedModules(): array
    {
        return [
            'Core' => ['key' => 'core', 'enabled_by_default' => true],
            'Crm' => ['key' => 'crm', 'enabled_by_default' => true],
            'LeadIntake' => ['key' => 'lead-intake', 'enabled_by_default' => true],
            'Reports' => ['key' => 'reports', 'enabled_by_default' => false],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function phpFiles(string $path): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
