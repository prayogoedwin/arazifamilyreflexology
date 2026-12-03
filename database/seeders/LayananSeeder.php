<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LayananSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            // Refleksi category
            [
                'name' => "Refleksi 60'",
                'harga' => 70000,
                'poin' => 7,
                'layanan_kategori_id' => 1
            ],
            [
                'name' => "Refleksi 90'",
                'harga' => 110000,
                'poin' => 11,
                'layanan_kategori_id' => 1
            ],
            [
                'name' => "Tambahan Waktu 30'",
                'harga' => 40000,
                'poin' => 4,
                'layanan_kategori_id' => 1
            ],

            // Full Body Massage category
            [
                'name' => "Full Body Massage 60'",
                'harga' => 95000,
                'poin' => 9,
                'layanan_kategori_id' => 2
            ],
            [
                'name' => "Full Body Massage 90'",
                'harga' => 125000,
                'poin' => 12,
                'layanan_kategori_id' => 2
            ],
            [
                'name' => "Full Body Massage 120'",
                'harga' => 170000,
                'poin' => 17,
                'layanan_kategori_id' => 2
            ],

            // Traditional & Other category
            [
                'name' => "Ear Candle + Head Massage 30'",
                'harga' => 50000,
                'poin' => 5,
                'layanan_kategori_id' => 3
            ],
            [
                'name' => "Totok Wajah 30'",
                'harga' => 50000,
                'poin' => 5,
                'layanan_kategori_id' => 3
            ],
            [
                'name' => "Back Massage 30'",
                'harga' => 50000,
                'poin' => 5,
                'layanan_kategori_id' => 3
            ],
            [
                'name' => "Kop Angin / Kerik 30'",
                'harga' => 50000,
                'poin' => 5,
                'layanan_kategori_id' => 3
            ],
            [
                'name' => "Thai Massage 60'",
                'harga' => 90000,
                'poin' => 9,
                'layanan_kategori_id' => 3
            ],
            [
                'name' => "Thai Massage 90'",
                'harga' => 120000,
                'poin' => 12,
                'layanan_kategori_id' => 3
            ],
            [
                'name' => "Bekam",
                'harga' => 100000,
                'poin' => 10,
                'layanan_kategori_id' => 3
            ],

            // Package category
            [
                'name' => "Sehat 60'",
                'harga' => 100000,
                'poin' => 10,
                'layanan_kategori_id' => 4,
                'keterangan' => 
                "Refleksi 30'
                Body Massage 30'"
            ],
            [
                'name' => "Bugar 90'",
                'harga' => 110000,
                'poin' => 11,
                'layanan_kategori_id' => 4,
                'keterangan' => 
                "Refleksi 60'
                Totok Wajah 30'"
            ],
            [
                'name' => "Kuat 90'",
                'harga' => 120000,
                'poin' => 12,
                'layanan_kategori_id' => 4,
                'keterangan' => 
                "Refleksi 60'
                Body Massage 30'"
            ],
            [
                'name' => "Tangguh 90'",
                'harga' => 125000,
                'poin' => 12,
                'layanan_kategori_id' => 4,
                'keterangan' => 
                "Refleksi 30'
                Body Massage 60'"
            ],
            [
                'name' => "Prima 120'",
                'harga' => 160000,
                'poin' => 16,
                'layanan_kategori_id' => 4,
                'keterangan' => 
                "Refleksi 60'
                Body Massage 60'"
            ],
            [
                'name' => "fresh 120'",
                'harga' => 160000,
                'poin' => 16,
                'layanan_kategori_id' => 4,
                'keterangan' => 
                "Refleksi 30'
                Body Massage 60'
                Totok Wajah 30'"
            ]
        ];

        // add created_by and updated_by fields
        $userId = 1;
        foreach ($data as &$d) {
            $d['created_by'] = $userId;
            $d['updated_by'] = $userId;
        }



        foreach ($data as $item) {
            \App\Models\Layanan\Layanan::create($item);
        }
    }
}
