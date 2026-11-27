<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LayananKategoriSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            ['name' => 'REFLEXOLOGY'],
            ['name' => 'MASSAGE'],
            ['name' => 'OTHER SERVICES'],
            ['name' => 'PACKAGES'],
        ];

        // add created_by and updated_by fields
        $userId = 1;
        foreach ($data as &$d) {
            $d['created_by'] = $userId;
            $d['updated_by'] = $userId;
        }


        foreach ($data as $item) {
            \App\Models\Layanan\LayananKategori::create($item);
        }
    }
}
