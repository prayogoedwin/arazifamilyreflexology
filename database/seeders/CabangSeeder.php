<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CabangSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'Arazi Trayeman',
                'no_telp' => '087879501118',
                'kota' => 'Trayeman',
                'alamat' => 'Jl. Anoa, Trayeman, dari lampu merah Pasar Trayeman ke Barat +- 300m',
                'latitude' => -6.200000,
                'longitude' => 106.816666,
                'link_google_maps' => 'https://maps.google.com/?q=-6.200000,106.816666',
                
            ],
            [
                'name' => 'Arazi Tegal',
                'no_telp' => '087727190937',
                'kota' => 'Tegal',
                'alamat' => 'Jl. Kompol Suprapto, Taman Sejahtera, Tegal',
                'latitude' => -6.200000,
                'longitude' => 106.816666,
                'link_google_maps' => 'https://maps.google.com/?q=-6.200000,106.816666',
                
            ],
            [
                'name' => 'Arazi Slawi',
                'no_telp' => '081945350584',
                'kota' => 'Slawi',
                'alamat' => 'Jl. RA Kartini, Slawi, dari lampu merah Brigif 4 Dewa Ratna ke Selatan +- 30m',
                'latitude' => -6.200000,
                'longitude' => 106.816666,
                'link_google_maps' => 'https://maps.google.com/?q=-6.200000,106.816666',
                
            ],
        ];

        // add created_by and updated_by fields
        $userId = 1;
        foreach ($data as &$d) {
            $d['created_by'] = $userId;
            $d['updated_by'] = $userId;
        }


        foreach ($data as $cabang) {
            DB::table('cabangs')->insert($cabang);
        }
    }
}
