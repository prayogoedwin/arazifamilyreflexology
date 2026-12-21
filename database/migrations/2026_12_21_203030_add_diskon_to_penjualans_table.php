<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->foreignId('diskon_id')->nullable()->after('pelanggan_id')->constrained('diskons')->nullOnDelete();
            $table->string('diskon_nama')->nullable()->after('diskon_id');
            $table->string('diskon_tipe')->nullable()->after('diskon_nama');
            $table->decimal('diskon_nilai', 12, 2)->nullable()->after('diskon_tipe');
            $table->decimal('diskon_nominal', 12, 2)->default(0)->after('diskon_nilai');
        });
    }

    public function down(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diskon_id');
            $table->dropColumn(['diskon_nama', 'diskon_tipe', 'diskon_nilai', 'diskon_nominal']);
        });
    }
};
