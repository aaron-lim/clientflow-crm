<?php

use App\Support\Modules\CannotDisableCoreModule;
use App\Support\Modules\ModuleManager;
use App\Support\Modules\UnknownModule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('module:list', function () {
    $modules = app(ModuleManager::class)->all();

    $this->table(
        ['Key', 'Name', 'Installed', 'Enabled'],
        array_map(fn (array $module): array => [
            $module['key'],
            $module['name'],
            $module['installed'] ? 'yes' : 'no',
            $module['enabled'] ? 'yes' : 'no',
        ], $modules)
    );
})->purpose('List discovered modules and their installed state');

Artisan::command('module:install {moduleKey}', function (string $moduleKey) {
    try {
        app(ModuleManager::class)->install($moduleKey);
        $this->info("Installed module [{$moduleKey}].");

        return 0;
    } catch (UnknownModule $exception) {
        $this->error($exception->getMessage());

        return 1;
    }
})->purpose('Install a discovered module');

Artisan::command('module:enable {moduleKey}', function (string $moduleKey) {
    try {
        app(ModuleManager::class)->enable($moduleKey);
        $this->info("Enabled module [{$moduleKey}].");

        return 0;
    } catch (UnknownModule $exception) {
        $this->error($exception->getMessage());

        return 1;
    }
})->purpose('Enable an installed module');

Artisan::command('module:disable {moduleKey}', function (string $moduleKey) {
    try {
        app(ModuleManager::class)->disable($moduleKey);
        $this->info("Disabled module [{$moduleKey}].");

        return 0;
    } catch (CannotDisableCoreModule|UnknownModule $exception) {
        $this->error($exception->getMessage());

        return 1;
    }
})->purpose('Disable an installed module');
