<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggan_poins', function (Blueprint $table) {
            $table->foreignId('penjualan_id')->nullable()->after('pelanggan_id')->constrained('penjualans')->nullOnDelete();
            $table->string('keterangan')->nullable()->after('tanggal_dapat');
        });
    }

    public function down(): void
    {
        Schema::table('pelanggan_poins', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penjualan_id');
            $table->dropColumn('keterangan');
        });
    }
};
