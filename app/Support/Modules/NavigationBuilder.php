<?php

namespace App\Support\Modules;

use App\Models\User;

class NavigationBuilder
{
    public function __construct(private readonly ModuleManager $modules) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function build(?User $user = null): array
    {
        $items = [];

        foreach ($this->modules->all() as $module) {
            if (! $module['enabled']) {
                continue;
            }

            foreach ($module['navigation'] as $item) {
                $permission = $item['permission'] ?? null;

                if (! $this->canSee($user, $permission)) {
                    continue;
                }

                $items[] = [
                    'module_key' => $module['key'],
                    'label' => $item['label'],
                    'route' => $item['route'],
                    'icon' => $item['icon'],
                    'permission' => $permission,
                ];
            }
        }

        return $items;
    }

    private function canSee(?User $user, ?string $permission): bool
    {
        if (! $permission) {
            return true;
        }

        return match ($permission) {
            'modules.manage' => (bool) $user?->canManageModules(),
            'crm.view', 'lead-intake.view', 'reports.view' => (bool) $user?->canViewCrmData(),
            default => false,
        };
    }
}
