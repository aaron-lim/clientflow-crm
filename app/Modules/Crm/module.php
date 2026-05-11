<?php

return [
    'key' => 'crm',
    'name' => 'CRM',
    'description' => 'Manage companies, contacts, deals, tasks, and activity history.',
    'version' => '1.0.0',
    'enabled_by_default' => true,
    'navigation' => [
        [
            'label' => 'Dashboard',
            'route' => '/dashboard',
            'icon' => 'layout-dashboard',
            'permission' => 'crm.view',
        ],
        [
            'label' => 'Companies',
            'route' => '/companies',
            'icon' => 'building',
            'permission' => 'crm.view',
        ],
        [
            'label' => 'Contacts',
            'route' => '/contacts',
            'icon' => 'users',
            'permission' => 'crm.view',
        ],
        [
            'label' => 'Deals',
            'route' => '/deals',
            'icon' => 'badge-dollar-sign',
            'permission' => 'crm.view',
        ],
        [
            'label' => 'Tasks',
            'route' => '/tasks',
            'icon' => 'check-square',
            'permission' => 'crm.view',
        ],
        [
            'label' => 'Activity',
            'route' => '/activities',
            'icon' => 'activity',
            'permission' => 'crm.view',
        ],
    ],
];
