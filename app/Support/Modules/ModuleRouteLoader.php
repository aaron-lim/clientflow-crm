<?php

namespace App\Support\Modules;

class ModuleRouteLoader
{
    public function __construct(private readonly ModuleRegistry $registry) {}

    public function load(): void
    {
        foreach ($this->registry->all() as $module) {
            if (is_file($module['routes_path'])) {
                require $module['routes_path'];
            }
        }
    }
}
