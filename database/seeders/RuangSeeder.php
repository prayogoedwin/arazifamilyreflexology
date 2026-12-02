<?php

namespace Database\Seeders;

use App\Models\Cabang;
use App\Models\Ruang;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RuangSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */

    //'cabang_id',
        // 'name',
        // 'kelas', ['vip', 'biasa']
    public function run(): void
    {
        $kelasOptions = ['vip', 'biasa'];
        $cabangOptions = Cabang::pluck('id')->toArray();

        $data = [];

        $counter = 1;
        for ($i = 0; $i < 10; $i++) {
            $data[] = [
                'cabang_id' => $cabangOptions[array_rand($cabangOptions)],
                'name' => 'Ruang ' . $counter++,
                'kelas' => $kelasOptions[array_rand($kelasOptions)],
            ];
        }

        // add created_by and updated_by fields
        $userId = 1;
        foreach ($data as &$d) {
            $d['created_by'] = $userId;
            $d['updated_by'] = $userId;
        }

        foreach ($data as $item) {
            Ruang::create($item);
        }
    }
}
