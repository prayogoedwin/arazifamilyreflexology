<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualan_pembayarans', function (Blueprint $table) {
            $table->string('metode')->default('cash')->after('nominal');
        });
    }

    public function down(): void
    {
        Schema::table('penjualan_pembayarans', function (Blueprint $table) {
            $table->dropColumn('metode');
        });
    }
};
