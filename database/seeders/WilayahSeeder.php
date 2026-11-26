<?php

namespace Database\Seeders;

use App\Models\Master\Provinsi;
use App\Models\Master\KabKota;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WilayahSeeder extends Seeder
{
    /**
     * Run the database seeds. load from public/wilayah.json
     */
    public function run(): void
    {
        $wilayahs = json_decode(file_get_contents(public_path('wilayah.json')), true);

        $currentProvinsiId = null;
        $currentKabupatenId = null;
        $currentKecamatanId = null;

        DB::beginTransaction();

        try {
            foreach ($wilayahs as $item) {
                $code = $item['kode'];
                $name = $item['nama'];
                $parts = explode('.', $code);
                $length = count($parts);


                switch ($length) {
                    case 1:
                        $provinsi = Provinsi::create(['name' => $name]);
                        $currentProvinsiId = $provinsi->id;
                        break;
                    case 2:
                        $kabupaten = KabKota::create(['provinsi_id' => $currentProvinsiId,'name' => $name]);
                        $currentKabupatenId = $kabupaten->id;
                        break;
                    
                }
            }

            DB::commit(); // Kirim semua data sekaligus ke DB
        } catch (\Exception $e) {
            DB::rollBack(); // Batalkan jika ada error di tengah jalan
            throw $e;
        }
    }
}
