<?php

return [
    'key' => 'core',
    'name' => 'Core',
    'description' => 'Core application services, navigation, authentication, and module administration.',
    'version' => '1.0.0',
    'enabled_by_default' => true,
    'navigation' => [
        [
            'label' => 'Modules',
            'route' => '/admin/modules',
            'icon' => 'boxes',
            'permission' => 'modules.manage',
        ],
    ],
];
