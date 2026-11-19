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
        Schema::create('mk_cpl', function (Blueprint $table) {
            $table->increments('id_mk_cpl');
            $table->string('kode_mk', 15);
            $table->string('kode_cpl', 15);

            $table->foreign('kode_mk')->references('kode_mk')->on('matakuliah')->cascadeOnDelete();
            $table->foreign('kode_cpl')->references('kode_cpl')->on('cpl')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mk_cpl');
    }
};
