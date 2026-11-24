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
        Schema::create('nilai_asesmen', function (Blueprint $table) {
            $table->increments('id_nilai');
            $table->unsignedInteger('id_asesmen');
            $table->unsignedInteger('id_kuliah');
            $table->float('nilai_angka', 10, 2);

            $table->foreign('id_asesmen')->references('id_asesmen')->on('asesmen');
            $table->foreign('id_kuliah')->references('id_kuliah')->on('kuliah');

            $table->unique(['id_asesmen', 'id_kuliah']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nilai_asesmen');
    }
};
