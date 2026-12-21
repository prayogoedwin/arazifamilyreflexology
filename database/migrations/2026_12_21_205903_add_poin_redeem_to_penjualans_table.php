<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->unsignedInteger('poin_digunakan')->default(0)->after('diskon_nominal');
            $table->decimal('nilai_poin', 12, 2)->nullable()->after('poin_digunakan');
            $table->decimal('poin_nominal', 12, 2)->default(0)->after('nilai_poin');
        });
    }

    public function down(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->dropColumn(['poin_digunakan', 'nilai_poin', 'poin_nominal']);
        });
    }
};
