<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mk_cpmk', function (Blueprint $table) {
            $table->increments('id_mk_cpmk');
            $table->string('kode_mk', 15);
            $table->string('kode_cpmk', 15);
            $table->softDeletes();

            $table->foreign('kode_mk')->references('kode_mk')->on('matakuliah');
            $table->foreign('kode_cpmk')->references('kode_cpmk')->on('cpmk');
            $table->unique(['kode_mk', 'kode_cpmk']);
        });

        // Salin relasi CPMK -> MK yang sudah ada ke tabel pivot mk_cpmk
        $cpmkRows = DB::table('cpmk')
            ->select('kode_mk', 'kode_cpmk', 'deleted_at')
            ->get();

        $mkCpmkMap = [];
        foreach ($cpmkRows as $row) {
            $id = DB::table('mk_cpmk')->insertGetId([
                'kode_mk' => $row->kode_mk,
                'kode_cpmk' => $row->kode_cpmk,
                'deleted_at' => $row->deleted_at,
            ]);
            $mkCpmkMap[$row->kode_cpmk] = $id;
        }

        // Pindahkan asesmen agar berelasi ke mk_cpmk
        Schema::table('asesmen', function (Blueprint $table) {
            $table->unsignedInteger('id_mk_cpmk')->nullable()->after('id_asesmen');
        });

        $asesmenRows = DB::table('asesmen')->select('id_asesmen', 'kode_cpmk')->get();
        foreach ($asesmenRows as $asesmen) {
            if (isset($mkCpmkMap[$asesmen->kode_cpmk])) {
                DB::table('asesmen')
                    ->where('id_asesmen', $asesmen->id_asesmen)
                    ->update(['id_mk_cpmk' => $mkCpmkMap[$asesmen->kode_cpmk]]);
            }
        }

        Schema::table('asesmen', function (Blueprint $table) {
            $table->dropForeign(['kode_cpmk']);
        });

        Schema::table('asesmen', function (Blueprint $table) {
            $table->dropUnique(['kode_cpmk', 'teknik_penilaian']);
            $table->dropColumn('kode_cpmk');
        });

        Schema::table('asesmen', function (Blueprint $table) {
            $table->unsignedInteger('id_mk_cpmk')->nullable(false)->change();
            $table->foreign('id_mk_cpmk')->references('id_mk_cpmk')->on('mk_cpmk');
            $table->unique(['id_mk_cpmk', 'teknik_penilaian']);
        });

        // Pindahkan sub_cpmk agar berelasi ke mk_cpmk dengan surrogate PK id_sub_cpmk
        Schema::table('sub_cpmk', function (Blueprint $table) {
            $table->unsignedInteger('id_mk_cpmk')->nullable()->after('kode_sub_cpmk');
        });

        $subCpmkRows = DB::table('sub_cpmk')->select('kode_sub_cpmk', 'kode_cpmk')->get();
        foreach ($subCpmkRows as $sub) {
            if (isset($mkCpmkMap[$sub->kode_cpmk])) {
                DB::table('sub_cpmk')
                    ->where('kode_sub_cpmk', $sub->kode_sub_cpmk)
                    ->update(['id_mk_cpmk' => $mkCpmkMap[$sub->kode_cpmk]]);
            }
        }

        Schema::table('sub_cpmk', function (Blueprint $table) {
            $table->dropForeign(['kode_cpmk']);
        });

        Schema::table('sub_cpmk', function (Blueprint $table) {
            $table->dropColumn('kode_cpmk');
            $table->dropPrimary('PRIMARY');
        });

        Schema::table('sub_cpmk', function (Blueprint $table) {
            $table->increments('id_sub_cpmk')->first();
            $table->unsignedInteger('id_mk_cpmk')->nullable(false)->change();
            $table->foreign('id_mk_cpmk')->references('id_mk_cpmk')->on('mk_cpmk');
            $table->unique(['id_mk_cpmk', 'kode_sub_cpmk']);
        });

        // Hapus kode_mk dan deleted_at dari master cpmk
        Schema::table('cpmk', function (Blueprint $table) {
            $table->dropForeign(['kode_mk']);
        });

        Schema::table('cpmk', function (Blueprint $table) {
            $table->dropColumn(['kode_mk', 'deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cpmk', function (Blueprint $table) {
            $table->string('kode_mk', 15)->nullable()->after('kode_cpmk');
            $table->softDeletes();
        });

        $firstMappings = DB::table('mk_cpmk')
            ->orderBy('id_mk_cpmk')
            ->get()
            ->unique('kode_cpmk');

        foreach ($firstMappings as $map) {
            DB::table('cpmk')
                ->where('kode_cpmk', $map->kode_cpmk)
                ->update([
                    'kode_mk' => $map->kode_mk,
                    'deleted_at' => $map->deleted_at,
                ]);
        }

        Schema::table('cpmk', function (Blueprint $table) {
            $table->string('kode_mk', 15)->nullable(false)->change();
            $table->foreign('kode_mk')->references('kode_mk')->on('matakuliah');
        });

        Schema::table('sub_cpmk', function (Blueprint $table) {
            $table->string('kode_cpmk', 15)->nullable()->after('kode_sub_cpmk');
        });

        $subRows = DB::table('sub_cpmk')
            ->join('mk_cpmk', 'sub_cpmk.id_mk_cpmk', '=', 'mk_cpmk.id_mk_cpmk')
            ->select('sub_cpmk.id_sub_cpmk', 'mk_cpmk.kode_cpmk')
            ->get();

        foreach ($subRows as $sub) {
            DB::table('sub_cpmk')
                ->where('id_sub_cpmk', $sub->id_sub_cpmk)
                ->update(['kode_cpmk' => $sub->kode_cpmk]);
        }

        Schema::table('sub_cpmk', function (Blueprint $table) {
            $table->dropForeign(['id_mk_cpmk']);
        });

        Schema::table('sub_cpmk', function (Blueprint $table) {
            $table->dropUnique(['id_mk_cpmk', 'kode_sub_cpmk']);
            $table->dropColumn('id_mk_cpmk');
            $table->dropColumn('id_sub_cpmk');
            $table->primary('kode_sub_cpmk');
            $table->string('kode_cpmk', 15)->nullable(false)->change();
            $table->foreign('kode_cpmk')->references('kode_cpmk')->on('cpmk');
        });

        Schema::table('asesmen', function (Blueprint $table) {
            $table->string('kode_cpmk', 15)->nullable()->after('id_asesmen');
        });

        $asesmenRows = DB::table('asesmen')
            ->join('mk_cpmk', 'asesmen.id_mk_cpmk', '=', 'mk_cpmk.id_mk_cpmk')
            ->select('asesmen.id_asesmen', 'mk_cpmk.kode_cpmk')
            ->get();

        foreach ($asesmenRows as $row) {
            DB::table('asesmen')
                ->where('id_asesmen', $row->id_asesmen)
                ->update(['kode_cpmk' => $row->kode_cpmk]);
        }

        Schema::table('asesmen', function (Blueprint $table) {
            $table->dropForeign(['id_mk_cpmk']);
        });

        Schema::table('asesmen', function (Blueprint $table) {
            $table->dropUnique(['id_mk_cpmk', 'teknik_penilaian']);
            $table->dropColumn('id_mk_cpmk');
            $table->string('kode_cpmk', 15)->nullable(false)->change();
            $table->foreign('kode_cpmk')->references('kode_cpmk')->on('cpmk');
            $table->unique(['kode_cpmk', 'teknik_penilaian']);
        });

        Schema::dropIfExists('mk_cpmk');
    }
};
