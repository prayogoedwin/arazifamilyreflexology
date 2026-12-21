<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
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

    public function down(): void
    {
        DB::table('settings')->where('key', 'nilai_poin')->delete();
    }
};
