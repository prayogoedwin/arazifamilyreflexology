<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'view-users',
            'show-users',
            'create-users',
            'edit-users',
            'download-users',
            'delete-users',
            'view-roles',
            'show-roles',
            'create-roles',
            'edit-roles',
            'download-roles',
            'delete-roles',
            'view-permissions',
            'show-permissions',
            'create-permissions',
            'edit-permissions',
            'download-permissions',
            'delete-permissions',

            // cabang permissions
            'view-cabangs',
            'show-cabangs',
            'create-cabangs',
            'edit-cabangs',
            'delete-cabangs',

            // ruang permissions
            'view-ruangs',
            'show-ruangs',
            'create-ruangs',
            'edit-ruangs',
            'delete-ruangs',

            // terapis permissions
            'view-terapis',
            'show-terapis',
            'create-terapis',
            'edit-terapis',
            'delete-terapis',

            // pelanggan permissions
            'view-pelanggans',
            'show-pelanggans',
            'create-pelanggans',
            'edit-pelanggans',
            'download-pelanggans',
            'delete-pelanggans',

            // pelanggan poin permissions
            'view-pelanggan-poins',
            'show-pelanggan-poins',
            'create-pelanggan-poins',
            'edit-pelanggan-poins',
            'delete-pelanggan-poins',

            // layanan kategori permissions
            'view-layanan-kategoris',
            'show-layanan-kategoris',
            'create-layanan-kategoris',
            'edit-layanan-kategoris',
            'delete-layanan-kategoris',

            // layanan permissions
            'view-layanans',
            'show-layanans',
            'create-layanans',
            'edit-layanans',
            'delete-layanans',

            // penjualan permissions
            'view-penjualans',
            'show-penjualans',
            'create-penjualans',
            'edit-penjualans',
            'delete-penjualans',

            // settings permissions
            'view-settings',
            'show-settings',
            'create-settings',
            'edit-settings',
            'delete-settings',

            // maintenance permissions
            'view-maintenances',
            'show-maintenances',
            'create-maintenances',
            'edit-maintenances',
            'delete-maintenances',

            // task permissions
            'view-tasks',
            'show-tasks',
            'create-tasks',
            'edit-tasks',
            'delete-tasks',

            // dashboard permissions
            'view-dashboard',

            // tutup kasir permissions
            'view-tutup-kasir',
            'edit-tutup-kasir',

            // diskon permissions
            'view-diskons',
            'show-diskons',
            'create-diskons',
            'edit-diskons',
            'delete-diskons',
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName]);
        }

        $superAdminRole = Role::firstOrCreate(['name' => 'super-admin']);
        $ownerRole = Role::firstOrCreate(['name' => 'owner']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $kasirRole = Role::firstOrCreate(['name' => 'kasir']);
        $terapisRole = Role::firstOrCreate(['name' => 'terapis']);
        $customerRole = Role::firstOrCreate(['name' => 'customer']);

        $superAdminRole->permissions()->sync(Permission::all());
        $ownerRole->permissions()->sync(Permission::all());

        // orders only
        $adminRole->permissions()->sync(
            Permission::whereIn('name', [
                // penjualan permissions
                'view-penjualans',
                'show-penjualans',
                'create-penjualans',
                'edit-penjualans',
                'delete-penjualans',

                // pelanggan permissions
                'view-pelanggans',
                'show-pelanggans',
                'create-pelanggans',
                'edit-pelanggans',
                'delete-pelanggans',

                // task permissions
                'view-tasks',
                'show-tasks',
                'create-tasks',
                'edit-tasks',
                'delete-tasks',

                //terapis permissions
                'view-terapis',
                'show-terapis',
                // 'create-terapis',
                'edit-terapis',
                // 'delete-terapis',

                // dashboard permissions
                'view-dashboard',

                // tutup kasir permissions
                'view-tutup-kasir',
                'edit-tutup-kasir',

            ])->pluck('id')
        );

        $kasirRole->permissions()->sync(
            Permission::whereIn('name', [
                // penjualan permissions
                'view-penjualans',
                'show-penjualans',
                'create-penjualans',
                'edit-penjualans',
                'delete-penjualans',

                // pelanggan permissions
                'view-pelanggans',
                'show-pelanggans',
                'create-pelanggans',
                'edit-pelanggans',
                'delete-pelanggans',

                // task permissions
                'view-tasks',
                'show-tasks',
                'create-tasks',
                'edit-tasks',
                'delete-tasks',

                //terapis permissions
                'view-terapis',
                'show-terapis',
                // 'create-terapis',
                'edit-terapis',
                // 'delete-terapis',

                // dashboard permissions
                'view-dashboard',

                // tutup kasir permissions
                'view-tutup-kasir',
                'edit-tutup-kasir',
            ])->pluck('id')
        );

        $terapisRole->permissions()->sync(
            Permission::whereIn('name', [
                'show-terapis',
            ])->pluck('id')
        );

        $customerRole->permissions()->sync(
            Permission::whereIn('name', [
                'show-pelanggans',
            ])->pluck('id')
        );

        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
            ]
        );

        $superAdmin->roles()->sync([$superAdminRole->id]);

        $owner = User::firstOrCreate(
            ['email' => 'owner@example.com'],
            [
                'name' => 'Owner',
                'password' => Hash::make('password'),
            ]
        );
        $owner->roles()->sync([$ownerRole->id]);

        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
            ]
        );
        $admin->roles()->sync([$adminRole->id]);

        $kasirCabangA = User::firstOrCreate(
            ['email' => 'kasircabanga@example.com'],
            [
                'name' => 'Kasir Cabang A',
                'password' => Hash::make('password'),
            ]
        );
        $kasirCabangA->roles()->sync([$kasirRole->id]);

        $kasirCabangB = User::firstOrCreate(
            ['email' => 'kasircabangb@example.com'],
            [
                'name' => 'Kasir Cabang B',
                'password' => Hash::make('password'),
            ]
        );
        $kasirCabangB->roles()->sync([$kasirRole->id]);

        $kasirCabangC = User::firstOrCreate(
            ['email' => 'kasircabangc@example.com'],
            [
                'name' => 'Kasir Cabang C',
                'password' => Hash::make('password'),
            ]
        );
        $kasirCabangC->roles()->sync([$kasirRole->id]);

        $terapis = User::firstOrCreate(
            ['email' => 'terapis@example.com'],
            [
                'name' => 'Terapis',
                'password' => Hash::make('password'),
            ]
        );
        $terapis->roles()->sync([$terapisRole->id]);

        $customer = User::firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Customer',
                'password' => Hash::make('password'),
            ]
        );
        $customer->roles()->sync([$customerRole->id]);
    }
}
