<?php

return [
    'key' => 'lead-intake',
    'name' => 'Lead Intake',
    'description' => 'Accept external lead payloads and turn them into CRM records.',
    'version' => '1.0.0',
    'enabled_by_default' => true,
    'navigation' => [
        [
            'label' => 'Lead Intake',
            'route' => '/lead-intake',
            'icon' => 'inbox',
            'permission' => 'lead-intake.view',
        ],
    ],
];
