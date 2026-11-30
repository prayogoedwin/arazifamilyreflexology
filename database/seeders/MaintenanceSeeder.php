<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MaintenanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            'status' => 'maintenance',
            //13 january 2027 10:00
            'perkiraan_selesai' => '2027-01-13 10:00:00',
        ];
        \App\Models\Maintenance::create($data);
    }
}
