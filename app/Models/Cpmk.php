<?php

namespace App\Models;

use Database\Factories\CpmkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Cpmk extends Model
{
    /** @use HasFactory<CpmkFactory> */
    use HasFactory;

    protected $table = 'cpmk';

    protected $primaryKey = 'kode_cpmk';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kode_cpmk',
        'kode_cpl',
        'deskripsi_cpmk',
    ];

    public function cpl(): BelongsTo
    {
        return $this->belongsTo(Cpl::class, 'kode_cpl', 'kode_cpl');
    }

    public function mkCpmks(): HasMany
    {
        return $this->hasMany(MkCpmk::class, 'kode_cpmk', 'kode_cpmk');
    }

    public function matakuliahs(): BelongsToMany
    {
        return $this->belongsToMany(Matakuliah::class, 'mk_cpmk', 'kode_cpmk', 'kode_mk')
            ->withPivot(['id_mk_cpmk', 'deleted_at']);
    }

    /**
     * Menghasilkan kode CPMK otomatis berformat CPMK + 2 digit CPL + 1 digit urut (contoh: CPMK011).
     * Dihitung dari nomor tertinggi pada CPL tersebut di database (termasuk yang di-soft delete) + 1.
     * Mengembalikan null jika nomor urut sudah mencapai batas teknis (9).
     */
    public static function generateNextKode(string $kodeCpl): ?string
    {
        if (! preg_match('/^CPL(\d{2})$/i', $kodeCpl, $matches)) {
            return null;
        }

        $cplDigits = $matches[1];
        $prefix = 'CPMK'.$cplDigits;

        // Kunci baris CPL induk agar perhitungan nomor urut per CPL lintas MK aman dari duplikat saat bersamaan
        DB::table('cpl')
            ->where('kode_cpl', strtoupper($kodeCpl))
            ->lockForUpdate()
            ->first();

        $existingKodes = static::where('kode_cpmk', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('kode_cpmk');

        $maxSeq = 0;
        foreach ($existingKodes as $kode) {
            if (preg_match('/^'.$prefix.'(\d)$/', $kode, $seqMatches)) {
                $seq = (int) $seqMatches[1];
                if ($seq > $maxSeq) {
                    $maxSeq = $seq;
                }
            }
        }

        if ($maxSeq >= 9) {
            return null;
        }

        return $prefix.($maxSeq + 1);
    }

    /**
     * Memeriksa apakah CPMK ini masih dipakai oleh minimal satu pemetaan MK-CPMK (termasuk soft-delete).
     */
    public function isDipakai(): bool
    {
        if (! Schema::hasTable('mk_cpmk')) {
            return false;
        }

        return DB::table('mk_cpmk')
            ->where('kode_cpmk', $this->kode_cpmk)
            ->exists();
    }

    /**
     * Memeriksa apakah asesmen di bawah CPMK ini (lintas MK) sudah memiliki riwayat nilai evaluasi.
     */
    public function hasNilai(): bool
    {
        if (! Schema::hasTable('nilai_asesmen') || ! Schema::hasTable('asesmen') || ! Schema::hasTable('mk_cpmk')) {
            return false;
        }

        return DB::table('nilai_asesmen')
            ->join('asesmen', 'nilai_asesmen.id_asesmen', '=', 'asesmen.id_asesmen')
            ->join('mk_cpmk', 'asesmen.id_mk_cpmk', '=', 'mk_cpmk.id_mk_cpmk')
            ->where('mk_cpmk.kode_cpmk', $this->kode_cpmk)
            ->exists();
    }
}
