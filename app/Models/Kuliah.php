<?php

namespace App\Models;

use Database\Factories\KuliahFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Kuliah extends Model
{
    /** @use HasFactory<KuliahFactory> */
    use HasFactory;

    protected $table = 'kuliah';

    protected $primaryKey = 'id_kuliah';

    public $timestamps = false;

    protected $fillable = [
        'id_kelas',
        'id_mhs',
        'semester',
        'status_krs',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'id_mhs', 'id_mhs');
    }

    public function nilaiAsesmens(): HasMany
    {
        return $this->hasMany(NilaiAsesmen::class, 'id_kuliah', 'id_kuliah');
    }

    public function scopeSubmitted(Builder $query): Builder
    {
        return $query->where('status_krs', 'submitted');
    }

    public function scopeDibatalkan(Builder $query): Builder
    {
        return $query->where('status_krs', 'dibatalkan');
    }

    public function hasNilai(): bool
    {
        if (! Schema::hasTable('nilai_asesmen')) {
            return false;
        }

        return DB::table('nilai_asesmen')
            ->where('id_kuliah', $this->id_kuliah)
            ->exists();
    }

    public static function findByMahasiswaAndKelas(int $idMhs, int $idKelas): ?self
    {
        return static::where('id_mhs', $idMhs)->where('id_kelas', $idKelas)->first();
    }
}
