<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Terapis;
use App\Models\Cabang;
class TerapisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */

    // 'cabang_id',
    //     'name',
    //     'nik',
    //     'alamat',
    //     'kode_terapis',
    //     'status',
    //     'keterangan',
    //     'foto_url',
    public function run(): void
    {
        $cabangOptions = Cabang::pluck('id')->toArray();

        $data = [
            [
                'cabang_id' => $cabangOptions[array_rand($cabangOptions)],
                'name' => 'Andi Saputra',
                'nik' => '1234567890123456',
                'alamat' => 'Jl. Contoh Alamat No. 1',
                'status' => 'Ready',
                // 'keterangan' => 'Terapis berpengalaman',
            ],
            [
                'cabang_id' => $cabangOptions[array_rand($cabangOptions)],
                'name' => 'Bima Pratama',
                'nik' => '1234567890123457',
                'alamat' => 'Jl. Contoh Alamat No. 2',
                'status' => 'Ready',
            ],
            [
                'cabang_id' => $cabangOptions[array_rand($cabangOptions)],
                'name' => 'Candra Wijaya',
                'nik' => '1234567890123458',
                'alamat' => 'Jl. Contoh Alamat No. 3',
                'status' => 'Ready',
            ]
        ];

        // add created_by and updated_by fields
        $userId = 1;
        foreach ($data as &$d) {
            $d['created_by'] = $userId;
            $d['updated_by'] = $userId;
        }


        foreach ($data as $item) {
            Terapis::create($item);
        }
    }
}
