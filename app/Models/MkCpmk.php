<?php

namespace App\Models;

use Database\Factories\MkCpmkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MkCpmk extends Model
{
    /** @use HasFactory<MkCpmkFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'mk_cpmk';

    protected $primaryKey = 'id_mk_cpmk';

    public $timestamps = false;

    protected $fillable = [
        'kode_mk',
        'kode_cpmk',
    ];

    public function matakuliah(): BelongsTo
    {
        return $this->belongsTo(Matakuliah::class, 'kode_mk', 'kode_mk');
    }

    public function cpmk(): BelongsTo
    {
        return $this->belongsTo(Cpmk::class, 'kode_cpmk', 'kode_cpmk');
    }

    public function asesmens(): HasMany
    {
        return $this->hasMany(Asesmen::class, 'id_mk_cpmk', 'id_mk_cpmk');
    }

    public function subCpmks(): HasMany
    {
        return $this->hasMany(SubCpmk::class, 'id_mk_cpmk', 'id_mk_cpmk');
    }

    /**
     * Menghitung total akumulasi bobot persentase asesmen pada pemetaan MK-CPMK ini.
     */
    public function totalBobot(): float
    {
        return (float) $this->asesmens->sum('bobot_persentase');
    }

    /**
     * Memeriksa apakah asesmen di bawah pemetaan MK-CPMK ini sudah memiliki riwayat nilai evaluasi.
     */
    public function hasNilai(): bool
    {
        if (! Schema::hasTable('nilai_asesmen')) {
            return false;
        }

        $asesmenIds = $this->asesmens()->withTrashed()->pluck('id_asesmen');

        if ($asesmenIds->isEmpty()) {
            return false;
        }

        return DB::table('nilai_asesmen')
            ->whereIn('id_asesmen', $asesmenIds)
            ->exists();
    }
}
