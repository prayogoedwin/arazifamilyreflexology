<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // pivot table cabang_terapis
        Schema::create('cabang_terapis', function (Blueprint $table) {
            $table->primary(['cabang_id', 'terapis_id']);
            $table->foreignId('cabang_id')->constrained()->onDelete('cascade');
            $table->foreignId('terapis_id')->constrained()->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cabang_terapis');
    }
};
