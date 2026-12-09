<?php

namespace App\Models;

use Database\Factories\SubCpmkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubCpmk extends Model
{
    /** @use HasFactory<SubCpmkFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'sub_cpmk';

    protected $primaryKey = 'id_sub_cpmk';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'id_mk_cpmk',
        'kode_sub_cpmk',
        'indikator',
    ];

    public function mkCpmk(): BelongsTo
    {
        return $this->belongsTo(MkCpmk::class, 'id_mk_cpmk', 'id_mk_cpmk');
    }

    /**
     * Menghasilkan kode Sub-CPMK otomatis berformat Sub-CPMK + angka kode CPMK + 1 digit nomor urut (contoh: Sub-CPMK0111).
     * Nomor urut dihitung per pemetaan MK-CPMK: nomor tertinggi pada baris yang masih ada di tabel (termasuk soft-delete) + 1.
     * Nomor yang dihapus permanen dipakai ulang.
     * Mengembalikan null jika nomor urut sudah mencapai batas teknis (9).
     */
    public static function generateNextKode(int $idMkCpmk, string $kodeCpmk): ?string
    {
        if (! preg_match('/^CPMK(\d+)$/i', $kodeCpmk, $matches)) {
            return null;
        }

        $cpmkDigits = $matches[1];
        $prefix = 'Sub-CPMK'.$cpmkDigits;

        $existingKodes = static::withTrashed()
            ->where('id_mk_cpmk', $idMkCpmk)
            ->pluck('kode_sub_cpmk');

        $maxSeq = 0;
        foreach ($existingKodes as $kode) {
            if (preg_match('/^'.preg_quote($prefix, '/').'(\d)$/', $kode, $seqMatches)) {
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
     * Memeriksa apakah pemetaan MK-CPMK induk dari Sub-CPMK ini memiliki riwayat nilai asesmen.
     */
    public function hasNilai(): bool
    {
        return $this->mkCpmk?->hasNilai() ?? false;
    }
}
