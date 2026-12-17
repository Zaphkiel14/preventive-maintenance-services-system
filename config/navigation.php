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

    'sections' => [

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
