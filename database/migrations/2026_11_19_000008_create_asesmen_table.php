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
        Schema::create('asesmen', function (Blueprint $table) {
            $table->increments('id_asesmen');
            $table->string('kode_cpmk', 15);
            $table->enum('teknik_penilaian', ['tugas', 'quiz', 'uts', 'uas']);
            $table->float('bobot_persentase', 10, 2);
            $table->softDeletes();

            $table->foreign('kode_cpmk')->references('kode_cpmk')->on('cpmk');
            $table->unique(['kode_cpmk', 'teknik_penilaian']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asesmen');
    }
};
