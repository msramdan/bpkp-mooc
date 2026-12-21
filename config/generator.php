<?php

return [
    /**
     * If any input file(image) as default will use options below.
     */
    'image' => [
        /**
         * Path for store the image.
         *
         * Available options:
         * 1. public or storage.public
         * 2. local or storage.local
         * 3. public_path
         * 4. S3
         */
        'disk' => 'public',

        /**
         * Will be used if image is nullable and default value is null.
         */
        'default' => 'https://placehold.co/300?text=No+Image+Available',

        /**
         * Crop the uploaded image using intervention image.
         */
        'crop' => true,

        /**
         * When set to true the uploaded image aspect ratio will still original.
         */
        'aspect_ratio' => true,

        /**
         * Crop image size.
         */
        'width' => 300,
        'height' => 300,
    ],

    'format' => [
        /**
         * Will be used to first year on select, if any column type year.
         */
        'first_year' => 1970,

        /**
         * If any date column type will cast and display used this format, but for input date still will used Y-m-d format.
         *
         * another most common format:
         * - M d Y
         * - d F Y
         * - Y m d
         */
        'date' => 'Y-m-d',

        /**
         * If any input type month will cast and display used this format.
         */
        'month' => 'Y/m',

        /**
         * If any input type time will cast and display used this format.
         */
        'time' => 'H:i',

        /**
         * If any datetime column type or datetime-local on input, will cast and display used this format.
         */
        'datetime' => 'Y-m-d H:i:s',

        /**
         * Limit string on index view for any column type text or long text.
         */
        'limit_text' => 100,
    ],

    /**
     * It will be used for generator to manage and showing menus on sidebar views.
     *
     * Example:
     * [
     *   'header' => 'Main',
     *
     *   // All permissions in menus[] and submenus[]
     *   'permissions' => ['test view'],
     *
     *   menus' => [
     *       [
     *          'title' => 'Main Data',
     *          'icon' => '<i class="bi bi-collection"></i>',
     *          'route' => null,
     *
     *          // permission always null when isset submenus
     *          'permission' => null,
     *
     *          // All permissions on submenus[] and will empty[] when submenus equals to []
     *          'permissions' => ['test view'],
     *
     *          'submenus' => [
     *                 [
     *                     'title' => 'Tests',
     *                     'route' => '/tests',
     *                     'permission' => 'test view'
     *                  ]
     *               ],
     *           ],
     *       ],
     *  ],
     *
     * This code below always changes when you use a generator, and maybe you must format the code.
     */
    'sidebars' => [
        [
            'header' => 'MOOC',
            'permissions' => ['course view'],
            'menus' => [
                [
                    'title' => 'Kursus',
                    'icon' => '<i class="bi bi-mortarboard"></i>',
                    'route' => 'courses',
                    'permission' => 'course view',
                    'permissions' => ['course view'],
                    'submenus' => [],
                ],
                [
                    'title' => 'File Manager',
                    'icon' => '<i class="bi bi-folder2-open"></i>',
                    'route' => '/media-files',
                    'permission' => 'course edit',
                    'permissions' => [],
                    'submenus' => [],
                ],
            ],
        ],
        [
            'header' => 'Utama',
            'permissions' => ['learning category view', 'survey view'],
            'menus' => [
                [
                    'title' => 'Data Utama',
                    'icon' => '<i class="bi bi-collection"></i>',
                    'route' => null,
                    'permission' => null,
                    'permissions' => ['learning category view', 'survey view'],
                    'submenus' => [
                        [
                            'title' => 'Learning Categories',
                            'route' => '/learning-categories',
                            'permission' => 'learning category view',
                        ],
                        [
                            'title' => 'Tag Kompetensi',
                            'route' => '/kompetensi-tags',
                            'permission' => 'learning category view',
                        ],
                        [
                            'title' => 'Template Sertifikat',
                            'route' => '/certificate-templates',
                            'permission' => 'learning category view',
                        ],
                    ],
                ],
                [
                    'title' => 'Bank Soal / Kuesioner',
                    'icon' => '<i class="bi bi-ui-radios"></i>',
                    'route' => '/surveys',
                    'permission' => 'survey view',
                    'permissions' => [],
                    'submenus' => [],
                ],
            ],
        ],
        [
            'header' => 'Informasi',
            'permissions' => ['announcement manage'],
            'menus' => [
                [
                    'title' => 'Pengumuman',
                    'icon' => '<i class="bi bi-megaphone"></i>',
                    'route' => '/announcements',
                    'permission' => 'announcement manage',
                    'permissions' => [],
                    'submenus' => [],
                ],
            ],
        ],
        [
            'header' => 'Integrasi',
            'permissions' => ['integration manage', 'course order view', 'finance report view'],
            'menus' => [
                [
                    'title' => 'Integrasi',
                    'icon' => '<i class="bi bi-plug"></i>',
                    'route' => null,
                    'permission' => null,
                    'permissions' => ['integration manage'],
                    'submenus' => [
                        [
                            'title' => 'Payment Gateway',
                            'route' => '/payment-gateways',
                            'permission' => 'integration manage',
                        ],
                        [
                            'title' => 'WA Gateway',
                            'route' => '/wa-gateways',
                            'permission' => 'integration manage',
                        ],
                        [
                            'title' => 'Keamanan Login',
                            'route' => '/login-security',
                            'permission' => 'integration manage',
                        ],
                    ],
                ],
                [
                    'title' => 'Pembelian Kursus',
                    'icon' => '<i class="bi bi-receipt"></i>',
                    'route' => '/course-orders',
                    'permission' => 'course order view',
                    'permissions' => [],
                    'submenus' => [],
                ],
                [
                    'title' => 'Laporan Keuangan',
                    'icon' => '<i class="bi bi-graph-up-arrow"></i>',
                    'route' => '/financial-reports',
                    'permission' => 'finance report view',
                    'permissions' => [],
                    'submenus' => [],
                ],
            ],
        ],
        [
            'header' => 'AI Assistant',
            'permissions' => ['ai assistant monitor view', 'ai assistant setting manage'],
            'menus' => [
                [
                    'title' => 'AI Assistant',
                    'icon' => '<i class="bi bi-stars"></i>',
                    'route' => null,
                    'permission' => null,
                    'permissions' => ['ai assistant monitor view', 'ai assistant setting manage'],
                    'submenus' => [
                        [
                            'title' => 'Monitoring AI',
                            'route' => '/ai-assistant-logs',
                            'permission' => 'ai assistant monitor view',
                        ],
                        [
                            'title' => 'AI Assistant Settings',
                            'route' => '/ai-assistant-settings',
                            'permission' => 'ai assistant setting manage',
                        ],
                    ],
                ],
            ],
        ],
        [
            'header' => 'Utilities',
            'permissions' => ['user view', 'role & permission view', 'database backup view', 'activity log view'],
            'menus' => [
                [
                    'title' => 'Utilities',
                    'icon' => '<i class="bi bi-gear"></i>',
                    'route' => null,
                    'permission' => null,
                    'permissions' => ['user view', 'role & permission view', 'database backup view', 'activity log view'],
                    'submenus' => [
                        [
                            'title' => 'Users',
                            'route' => '/users',
                            'permission' => 'user view',
                        ],
                        [
                            'title' => 'Peran & izin',
                            'route' => '/roles',
                            'permission' => 'role & permission view',
                        ],
                        [
                            'title' => 'Log Aktivitas',
                            'route' => '/activity-logs',
                            'permission' => 'activity log view',
                        ],
                        [
                            'title' => 'Backup Database',
                            'route' => '/database-backups',
                            'permission' => 'database backup view',
                        ],
                    ],
                ],
            ],
        ],
    ],
];
