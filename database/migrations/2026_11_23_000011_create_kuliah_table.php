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
        Schema::create('kuliah', function (Blueprint $table) {
            $table->increments('id_kuliah');
            $table->unsignedInteger('id_kelas');
            $table->unsignedInteger('id_mhs');
            $table->string('semester', 20);
            $table->string('status_krs', 15)->default('submitted');

            $table->foreign('id_kelas')->references('id_kelas')->on('kelas');
            $table->foreign('id_mhs')->references('id_mhs')->on('mahasiswa');

            $table->index(['id_kelas', 'id_mhs']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kuliah');
    }
};
