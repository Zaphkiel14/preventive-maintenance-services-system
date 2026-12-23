<?php

/*
|--------------------------------------------------------------------------
| Navigation Map
|--------------------------------------------------------------------------
|
| Drives the breadcrumbs in the app header. Each section lists its pages as
| route name => label. The section crumb becomes a dropdown of these pages
| for quick navigation. Add new pages here when you add new routes.
|
*/

return [

    'home' => ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],

    /*
    | Detail pages that take a route parameter, so they can't sit in a section dropdown. Each shows
    | Dashboard > parent > label. `from` => [route parameter, attribute] uses that model attribute as the label.
    */
    'details' => [
        'devices.show' => ['parent' => 'devices.index', 'parent_label' => 'Devices', 'label' => 'Device', 'from' => ['device', 'description']],
        'maintenance-logs.create' => ['parent' => 'devices.index', 'parent_label' => 'Devices', 'label' => 'Log maintenance'],
        'maintenance-logs.edit' => ['parent' => 'maintenance-logs.index', 'parent_label' => 'Records', 'label' => 'Maintenance'],
        'maintenance-logs.show' => ['parent' => 'maintenance-logs.index', 'parent_label' => 'Records', 'label' => 'Maintenance log'],
        'checklist-templates.show' => ['parent' => 'checklist-templates.index', 'parent_label' => 'Checklists', 'label' => 'Checklist', 'from' => ['template', 'name']],
    ],

    'sections' => [

        'devices' => [
            'label' => 'Devices',
            'pages' => [
                'devices.index' => 'Devices',
            ],
        ],

        'work' => [
            'label' => 'Maintenance',
            'pages' => [
                'maintenance.index' => 'Maintenance',
                'schedule.index' => 'Schedule',
                'maintenance-logs.index' => 'Records',
                'problems.index' => 'Problems',
                'reports.index' => 'Reports',
            ],
        ],

        'maintenance' => [
            'label' => 'Maintenance setup',
            'pages' => [
                'equipment-types.index' => 'Equipment types',
                'ims-item-mappings.index' => 'IMS item mapping',
                'checklist-templates.index' => 'Checklists',
                'document-settings.index' => 'Document settings',
            ],
        ],

        'administration' => [
            'label' => 'Administration',
            'pages' => [
                'users.index' => 'Users',
            ],
        ],

        'settings' => [
            'label' => 'Settings',
            'pages' => [
                'profile.edit' => 'Profile',
                'appearance.edit' => 'Appearance',
                'security.edit' => 'Security',
            ],
        ],

    ],

];
