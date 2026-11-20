<?php

namespace App\Models;

use Database\Factories\DosenFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Dosen extends Model
{
    /** @use HasFactory<DosenFactory> */
    use HasFactory;

    protected $table = 'dosen';

    protected $primaryKey = 'id_dosen';

    public $timestamps = false;

    protected $fillable = [
        'id_pengguna',
        'nip',
        'nama_dosen',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'id_dosen', 'id_dosen');
    }

    /**
     * Memeriksa apakah dosen memiliki riwayat penugasan (koordinator MK atau pengampu kelas).
     * Pengecekan ditunda sampai tabel matakuliah (fitur 05) dan kelas (fitur 08) tersedia.
     */
    public function hasRiwayatTugas(): bool
    {
        $hasKoordinator = false;
        if (Schema::hasTable('matakuliah')) {
            $hasKoordinator = DB::table('matakuliah')
                ->where('id_dosen_kordinator', $this->id_dosen)
                ->exists();
        }

        $hasKelas = false;
        if (Schema::hasTable('kelas')) {
            $hasKelas = DB::table('kelas')
                ->where('id_dosen', $this->id_dosen)
                ->exists();
        }

        return $hasKoordinator || $hasKelas;
    }

    /**
     * Menghasilkan teks ringkasan riwayat tugas dosen untuk dialog konfirmasi hapus.
     */
    public function getRiwayatTugasText(): string
    {
        $parts = [];

        if (Schema::hasTable('matakuliah')) {
            $countMk = DB::table('matakuliah')
                ->where('id_dosen_kordinator', $this->id_dosen)
                ->count();
            if ($countMk > 0) {
                $parts[] = "Koordinator {$countMk} MK";
            }
        }

        if (Schema::hasTable('kelas')) {
            $countKelas = DB::table('kelas')
                ->where('id_dosen', $this->id_dosen)
                ->count();
            if ($countKelas > 0) {
                $parts[] = "Pengampu {$countKelas} Kelas";
            }
        }

        if (empty($parts)) {
            return 'Tidak ada riwayat';
        }

        return implode(', ', $parts);
    }
}
