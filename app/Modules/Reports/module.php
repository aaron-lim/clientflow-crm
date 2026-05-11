<?php

return [
    'key' => 'reports',
    'name' => 'Reports',
    'description' => 'Show CRM reporting summaries and pipeline metrics.',
    'version' => '1.0.0',
    'enabled_by_default' => false,
    'navigation' => [
        [
            'label' => 'Reports',
            'route' => '/reports',
            'icon' => 'chart-column',
            'permission' => 'reports.view',
        ],
    ],
];
