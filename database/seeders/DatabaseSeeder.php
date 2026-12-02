<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call([
            RolePermissionSeeder::class,
            CabangSeeder::class,
            AssignKasirCabangSeeder::class,
            WilayahSeeder::class,
            LayananKategoriSeeder::class,
            LayananSeeder::class,
            PelangganSeeder::class,
            TerapisSeeder::class,
            RuangSeeder::class,

            SettingSeeder::class,
            MaintenanceSeeder::class,
        ]);
    }
}
