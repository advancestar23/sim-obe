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
        Schema::create('kelas', function (Blueprint $table) {
            $table->increments('id_kelas');
            $table->string('kode_mk', 15);
            $table->unsignedInteger('id_dosen');
            $table->string('nama_kls', 15);
            $table->string('ruangan', 15)->nullable();
            $table->string('hari', 50);
            $table->dateTime('jam_mulai');
            $table->dateTime('jam_selesai');

            $table->foreign('kode_mk')->references('kode_mk')->on('matakuliah');
            $table->foreign('id_dosen')->references('id_dosen')->on('dosen');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
