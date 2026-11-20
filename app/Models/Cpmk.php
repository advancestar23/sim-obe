<?php

namespace App\Models;

use Database\Factories\CpmkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Cpmk extends Model
{
    /** @use HasFactory<CpmkFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'cpmk';

    protected $primaryKey = 'kode_cpmk';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kode_cpmk',
        'kode_mk',
        'kode_cpl',
        'deskripsi_cpmk',
    ];

    public function matakuliah(): BelongsTo
    {
        return $this->belongsTo(Matakuliah::class, 'kode_mk', 'kode_mk');
    }

    public function cpl(): BelongsTo
    {
        return $this->belongsTo(Cpl::class, 'kode_cpl', 'kode_cpl');
    }

    public function asesmens(): HasMany
    {
        return $this->hasMany(Asesmen::class, 'kode_cpmk', 'kode_cpmk');
    }

    public function subCpmks(): HasMany
    {
        return $this->hasMany(SubCpmk::class, 'kode_cpmk', 'kode_cpmk');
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

        $existingKodes = static::withTrashed()
            ->where('kode_cpmk', 'like', $prefix.'%')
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
     * Menghitung total akumulasi bobot persentase asesmen yang dimiliki CPMK ini.
     */
    public function totalBobot(): float
    {
        return (float) $this->asesmens->sum('bobot_persentase');
    }

    /**
     * Memeriksa apakah asesmen di bawah CPMK ini sudah memiliki riwayat nilai evaluasi.
     * Pengecekan ditunda jika tabel nilai_asesmen belum dibuat (K-9).
     */
    public function hasNilai(): bool
    {
        if (! Schema::hasTable('nilai_asesmen')) {
            return false;
        }

        $asesmenIds = $this->asesmens()->withTrashed()->pluck('id_asesmen');

        return DB::table('nilai_asesmen')
            ->whereIn('id_asesmen', $asesmenIds)
            ->exists();
    }
}
