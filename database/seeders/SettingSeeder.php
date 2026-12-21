<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $settings = [
            // Brand & meta
            ['key' => 'brand_name',        'value' => 'Arazi',                             'type' => 'string',  'group' => 'brand'],
            ['key' => 'brand_sub',         'value' => 'Family Reflexology',                 'type' => 'string',  'group' => 'brand'],
            ['key' => 'site_title',        'value' => 'Arazi Family Reflexology',           'type' => 'string',  'group' => 'seo'],
            ['key' => 'site_description',  'value' => 'Arazi Family Reflexology — layanan refleksi dan pijat untuk seluruh keluarga. Reservasi mudah via WhatsApp.', 'type' => 'text', 'group' => 'seo'],

            // WhatsApp
            ['key' => 'wa_number',         'value' => '6281234567890',                      'type' => 'string',  'group' => 'contact'],
            ['key' => 'wa_message',        'value' => 'Halo Arazi Family Reflexology, saya ingin reservasi.', 'type' => 'text', 'group' => 'contact'],

            // Alamat / kontak umum (opsional)
            ['key' => 'email',             'value' => 'info@arazi.id',                      'type' => 'string',  'group' => 'contact'],
            ['key' => 'address',           'value' => 'Semarang, Jawa Tengah',              'type' => 'text',    'group' => 'contact'],

            // Social media (opsional)
            ['key' => 'instagram',         'value' => 'https://instagram.com/arazi',        'type' => 'string',  'group' => 'social'],
            ['key' => 'facebook',          'value' => 'https://facebook.com/arazi',         'type' => 'string',  'group' => 'social'],

            // Nilai tukar poin
            ['key' => 'nilai_poin', 'value' => '1000', 'type' => 'number', 'group' => 'poin'],

            // Services (JSON array)
            ['key' => 'services', 'value' => json_encode([
                ['icon' => 'i-foot',   'name' => 'Refleksi Kaki',  'desc' => 'Pijat titik refleksi pada telapak kaki untuk melancarkan peredaran darah dan meredakan lelah.'],
                ['icon' => 'i-hand',   'name' => 'Pijat Badan',    'desc' => 'Pijat seluruh tubuh untuk mengendurkan otot yang kaku dan tegang.'],
                ['icon' => 'i-family', 'name' => 'Paket Keluarga', 'desc' => 'Perawatan bersama untuk Ayah, Ibu, dan anak dalam satu kunjungan.'],
                ['icon' => 'i-home',   'name' => 'Home Service',   'desc' => 'Terapis datang ke rumah Anda. Hubungi kami untuk jadwal dan area layanan.'],
            ]), 'type' => 'json', 'group' => 'services'],
        ];

        foreach ($settings as &$s) {
            $s['created_at'] = $now;
            $s['updated_at'] = $now;
        }

        DB::table('settings')->insert($settings);
    }
}
