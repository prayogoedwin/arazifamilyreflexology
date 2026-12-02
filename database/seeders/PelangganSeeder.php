<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Pelanggan\Pelanggan;

class PelangganSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     */

    // 'name',
    //     'no_telp',
    //     'email',
    //     'is_member',
    //     'kab_kota_id',
    public function run(): void
    {
        $data = [
            [
                'name' => 'Agus Setiawan',
                'no_telp' => '08123456789',
                'email' => 'agus@example.com',
                'is_member' => false,
                'kab_kota_id' => rand(1, 500),
            ],
            [
                'name' => 'Budi Santoso',
                'no_telp' => '08198765432',
                'email' => 'budi@example.com',
                'is_member' => true,
                'kab_kota_id' => rand(1, 500),
            ],
            [
                'name' => 'Citra Dewi',
                'no_telp' => '0812341234',
                'email' => 'citra@example.com',
                'is_member' => false,
                'kab_kota_id' => rand(1, 500),
            ],
            [
                'name' => 'Dewi Lestari',
                'no_telp' => '08123456780',
                'email' => 'dewi@example.com',
                'is_member' => true,
                'kab_kota_id' => rand(1, 500),
            ]
        ];

        // add created_by and updated_by fields
        $userId = 1;
        foreach ($data as &$d) {
            $d['created_by'] = $userId;
            $d['updated_by'] = $userId;
        }
        
        foreach ($data as $item) {
            Pelanggan::create($item);
        }
    }
}
