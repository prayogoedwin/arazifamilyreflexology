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
                'latitude' => -6.962964281883818,
                'longitude' => 109.13189754065311,
                'link_google_maps' => 'https://maps.app.goo.gl/Mwxbrdh4GpoBe6C77',
                'kode_cabang' => 'TRAY',
                
            ],
            [
                'name' => 'Arazi Tegal',
                'no_telp' => '087727190937',
                'kota' => 'Tegal',
                'alamat' => 'Jl. Kompol Suprapto, Taman Sejahtera, Tegal',
                'latitude' => -6.874637399951733,
                'longitude' => 109.12531127190569,
                'link_google_maps' => 'https://maps.app.goo.gl/3o7rHnNNo5phbdcy6',
                'kode_cabang' => 'TEGAL',
            ],
            [
                'name' => 'Arazi Slawi',
                'no_telp' => '081945350584',
                'kota' => 'Slawi',
                'alamat' => 'Jl. RA Kartini, Slawi, dari lampu merah Brigif 4 Dewa Ratna ke Selatan +- 30m',
                'latitude' => -6.996037797101245,
                'longitude' => 109.13491942049357,
                'link_google_maps' => 'https://maps.app.goo.gl/4SiYgGENTmFy267CA',
                'kode_cabang' => 'SLAWI',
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
