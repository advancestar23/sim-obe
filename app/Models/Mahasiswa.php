<?php

namespace App\Models;

use Database\Factories\MahasiswaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Mahasiswa extends Model
{
    /** @use HasFactory<MahasiswaFactory> */
    use HasFactory;

    protected $table = 'mahasiswa';

    protected $primaryKey = 'id_mhs';

    public $timestamps = false;

    protected $fillable = [
        'id_pengguna',
        'nama_mhs',
        'nim',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    /**
     * Memeriksa apakah mahasiswa sudah memiliki akun pengguna tertaut.
     */
    public function hasAkun(): bool
    {
        return $this->id_pengguna !== null;
    }

    public function kuliah(): HasMany
    {
        return $this->hasMany(Kuliah::class, 'id_mhs', 'id_mhs');
    }

    /**
     * Memeriksa apakah mahasiswa memiliki riwayat data (kuliah / KRS).
     * Pengecekan ditunda sampai tabel kuliah (fitur 09) tersedia.
     */
    public function hasRiwayatKuliah(): bool
    {
        if (! Schema::hasTable('kuliah')) {
            return false;
        }

        return DB::table('kuliah')
            ->where('id_mhs', $this->id_mhs)
            ->exists();
    }

    /**
     * Menghitung jumlah riwayat KRS yang dimiliki mahasiswa.
     */
    public function getJumlahKrs(): int
    {
        if (! Schema::hasTable('kuliah')) {
            return 0;
        }

        return DB::table('kuliah')
            ->where('id_mhs', $this->id_mhs)
            ->count();
    }
}
