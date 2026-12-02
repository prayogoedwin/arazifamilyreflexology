<?php

return [
    [
        'title' => 'Dashboard',
        'icon' => 'fas-house',
        'route' => 'dashboard',
        'active' => 'dashboard*',
        'permission' => null, // Bebas diakses semua user terautentikasi
    ],
    [
        'title' => 'User Management',
        'icon' => 'fas-users',
        'active' => ['users*', 'roles*', 'permissions*'],
        'permission' => ['view-users', 'view-roles', 'view-permissions'], // Parent muncul jika punya salah satu
        'children' => [
            [
                'title' => 'Users',
                'icon' => 'fas-user',
                'route' => 'users.index',
                'active' => 'users*',
                'permission' => 'view-users',
            ],
            [
                'title' => 'Roles',
                'icon' => 'fas-shield',
                'route' => 'roles.index',
                'active' => 'roles*',
                'permission' => 'view-roles',
            ],
            [
                'title' => 'Permissions',
                'icon' => 'fas-key',
                'route' => 'permissions.index',
                'active' => 'permissions*',
                'permission' => 'view-permissions',
            ],
        ],
    ],
    [
        'title' => 'Cabang Management',
        'icon' => 'fas-building',
        'route' => 'cabangs.index',
        'active' => 'cabangs*',
        'permission' => 'view-cabangs',
    ],
    [
        'title' => 'Ruang Management',
        'icon' => 'fas-door-closed',
        'route' => 'ruangs.index',
        'active' => 'ruangs*',
        'permission' => 'view-ruangs',
    ],
    [
        'title' => 'Terapis Management',
        'icon' => 'fas-user-md',
        'route' => 'terapis.index',
        'active' => 'terapis*',
        'permission' => 'view-terapis',
    ],
    [
        'title' => 'Pelanggan Management',
        'icon' => 'fas-user',
        'active' => ['pelanggans*', 'pelanggan-poins*'],
        'permission' => ['view-pelanggans', 'view-pelanggan-poins'],
        'children' => [
            [
                'title' => 'Pelanggan',
                'icon' => 'fas-user',
                'route' => 'pelanggans.index',
                'active' => 'pelanggans*',
                'permission' => 'view-pelanggans',
            ],
            [
                'title' => 'Pelanggan Poin',
                'icon' => 'fas-coins',
                'route' => 'pelanggan-poins.index',
                'active' => 'pelanggan-poins*',
                'permission' => 'view-pelanggan-poins',
            ],
        ]
    ],

    [
        'title' => 'Layanan Management',
        'icon' => 'fas-concierge-bell',
        'active' => ['layanans*', 'layanan-kategoris*'],
        'permission' => ['view-layanans', 'view-layanan-kategoris'],
        'children' => [
            [
                'title' => 'Layanan',
                'icon' => 'fas-concierge-bell',
                'route' => 'layanans.index',
                'active' => 'layanans*',
                'permission' => 'view-layanans',
            ],
            [
                'title' => 'Kategori Layanan',
                'icon' => 'fas-list',
                'route' => 'layanan-kategoris.index',
                'active' => 'layanan-kategoris*',
                'permission' => 'view-layanan-kategoris',
            ],
        ]
    ],
    [
        'title' => 'Order',
        'icon' => 'fas-shopping-cart',
        'active' => ['penjualans*'],
        'permission' => ['view-penjualans'],
        'route' => 'penjualans.index',
    ],
    [
        'title' => 'Task Management',
        'icon' => 'fas-tasks',
        'active' => 'tasks*',
        'permission' => 'view-tasksdd',
        'children' => [
            [
                'title' => 'Dashboard',
                'icon' => 'fas-tachometer-alt',
                'route' => 'tasks-dashboard',
                'active' => 'tasks-dashboard*',
                'permission' => 'view-tasks',
            ],
            [
                'title' => 'Tasks',
                'icon' => 'fas-tasks',
                'route' => 'tasks.index',
                'active' => 'tasks.*',
                'permission' => 'view-tasks',
            ]
        ]
    ],
    [
        'title' => 'Settings',
        'icon' => 'fas-cog',
        'route' => 'settings.index',
        'active' => 'settings*',
        'permission' => 'view-settings',
    ],
    [
        'title' => 'Maintenance',
        'icon' => 'fas-tools',
        'route' => 'maintenances.index',
        'active' => 'maintenances*',
        'permission' => 'view-maintenances',
    ]
    
];