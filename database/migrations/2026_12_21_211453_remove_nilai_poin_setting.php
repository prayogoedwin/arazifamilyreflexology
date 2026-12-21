<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('key', 'nilai_poin')->delete();

        DB::table('penjualans')->update([
            'nilai_poin' => null,
            'poin_nominal' => 0,
        ]);
    }

    public function down(): void
    {
        $exists = DB::table('settings')->where('key', 'nilai_poin')->exists();

        if ($exists) {
            return;
        }

        DB::table('settings')->insert([
            'key' => 'nilai_poin',
            'value' => '1000',
            'type' => 'number',
            'group' => 'poin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
