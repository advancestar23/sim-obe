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
        Schema::create('cpmk', function (Blueprint $table) {
            $table->string('kode_cpmk', 15)->primary();
            $table->string('kode_mk', 15);
            $table->string('kode_cpl', 15);
            $table->text('deskripsi_cpmk');
            $table->softDeletes();

            $table->foreign('kode_mk')->references('kode_mk')->on('matakuliah');
            $table->foreign('kode_cpl')->references('kode_cpl')->on('cpl');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cpmk');
    }
};
