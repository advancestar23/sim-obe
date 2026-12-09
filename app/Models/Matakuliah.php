<?php

namespace App\Models;

use Database\Factories\MatakuliahFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Matakuliah extends Model
{
    /** @use HasFactory<MatakuliahFactory> */
    use HasFactory;

    protected $table = 'matakuliah';

    protected $primaryKey = 'kode_mk';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kode_mk',
        'id_dosen_kordinator',
        'nama_mk',
        'sks',
    ];

    public function dosenKoordinator(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_dosen_kordinator', 'id_dosen');
    }

    public function mkCpls(): HasMany
    {
        return $this->hasMany(MkCpl::class, 'kode_mk', 'kode_mk');
    }

    public function cpls(): BelongsToMany
    {
        return $this->belongsToMany(Cpl::class, 'mk_cpl', 'kode_mk', 'kode_cpl');
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'kode_mk', 'kode_mk');
    }

    public function mkCpmks(): HasMany
    {
        return $this->hasMany(MkCpmk::class, 'kode_mk', 'kode_mk');
    }

    public function cpmks(): BelongsToMany
    {
        return $this->belongsToMany(Cpmk::class, 'mk_cpmk', 'kode_mk', 'kode_cpmk')
            ->withPivot(['id_mk_cpmk', 'deleted_at']);
    }

    /**
     * Membuat kode MK otomatis berformat MK + nomor urut minimal 2 digit (MK01, MK02, ...).
     * Dihitung dari angka tertinggi saat ini + 1.
     */
    public static function generateNextKode(): string
    {
        $kodes = static::pluck('kode_mk');

        if ($kodes->isEmpty()) {
            return 'MK01';
        }

        $maxNum = 0;
        foreach ($kodes as $kode) {
            if (preg_match('/^MK(\d+)$/i', $kode, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $nextNum = $maxNum + 1;

        return sprintf('MK%02d', $nextNum);
    }

    /**
     * Memeriksa apakah mata kuliah memiliki relasi data (kelas atau cpmk).
     * Termasuk baris cpmk yang berstatus soft-delete.
     */
    public function isDipakai(): bool
    {
        $hasKelas = false;
        if (Schema::hasTable('kelas')) {
            $hasKelas = DB::table('kelas')
                ->where('kode_mk', $this->kode_mk)
                ->exists();
        }

        $hasCpmk = false;
        if (Schema::hasTable('mk_cpmk')) {
            $hasCpmk = DB::table('mk_cpmk')
                ->where('kode_mk', $this->kode_mk)
                ->exists();
        }

        return $hasKelas || $hasCpmk;
    }

    /**
     * Memeriksa apakah suatu CPL masih dipakai oleh CPMK aktif pada mata kuliah ini.
     */
    public function isCplDipakaiCpmk(string $kodeCpl): bool
    {
        if (! Schema::hasTable('mk_cpmk') || ! Schema::hasTable('cpmk')) {
            return false;
        }

        return DB::table('mk_cpmk')
            ->join('cpmk', 'mk_cpmk.kode_cpmk', '=', 'cpmk.kode_cpmk')
            ->where('mk_cpmk.kode_mk', $this->kode_mk)
            ->where('cpmk.kode_cpl', $kodeCpl)
            ->whereNull('mk_cpmk.deleted_at')
            ->exists();
    }
}
