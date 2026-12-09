<?php

namespace App\Models;

use Database\Factories\AsesmenFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Asesmen extends Model
{
    /** @use HasFactory<AsesmenFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'asesmen';

    protected $primaryKey = 'id_asesmen';

    public $timestamps = false;

    protected $fillable = [
        'id_mk_cpmk',
        'teknik_penilaian',
        'bobot_persentase',
    ];

    protected function casts(): array
    {
        return [
            'bobot_persentase' => 'float',
        ];
    }

    public function mkCpmk(): BelongsTo
    {
        return $this->belongsTo(MkCpmk::class, 'id_mk_cpmk', 'id_mk_cpmk');
    }

    public function nilaiAsesmens(): HasMany
    {
        return $this->hasMany(NilaiAsesmen::class, 'id_asesmen', 'id_asesmen');
    }

    /**
     * Memeriksa apakah asesmen ini sudah memiliki riwayat nilai evaluasi.
     * Pengecekan ditunda jika tabel nilai_asesmen belum dibuat (K-9).
     */
    public function hasNilai(): bool
    {
        if (! Schema::hasTable('nilai_asesmen')) {
            return false;
        }

        return DB::table('nilai_asesmen')
            ->where('id_asesmen', $this->id_asesmen)
            ->exists();
    }
}
