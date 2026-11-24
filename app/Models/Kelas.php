<?php

namespace App\Models;

use Database\Factories\KelasFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Kelas extends Model
{
    /** @use HasFactory<KelasFactory> */
    use HasFactory;

    protected $table = 'kelas';

    protected $primaryKey = 'id_kelas';

    public $timestamps = false;

    protected $fillable = [
        'kode_mk',
        'id_dosen',
        'nama_kls',
        'ruangan',
        'hari',
        'jam_mulai',
        'jam_selesai',
    ];

    public function matakuliah(): BelongsTo
    {
        return $this->belongsTo(Matakuliah::class, 'kode_mk', 'kode_mk');
    }

    public function dosenPengampu(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'id_dosen', 'id_dosen');
    }

    public function kuliah(): HasMany
    {
        return $this->hasMany(Kuliah::class, 'id_kelas', 'id_kelas');
    }

    public function pesertaSubmitted(): HasMany
    {
        return $this->kuliah()->where('status_krs', 'submitted');
    }

    /**
     * Memeriksa bentrok jadwal mengajar dosen pada hari yang sama dan jam yang beririsan.
     * Dua jam beririsan bila jam mulai satu kelas < jam selesai kelas lain dan sebaliknya.
     * Jam berurutan (selesai = mulai) tidak dianggap bentrok.
     */
    public static function cekBentrokJadwal(int $idDosen, string $hari, string $jamMulai, string $jamSelesai, ?int $exceptKelasId = null): bool
    {
        $mulaiTime = strlen($jamMulai) === 5 ? $jamMulai.':00' : $jamMulai;
        $selesaiTime = strlen($jamSelesai) === 5 ? $jamSelesai.':00' : $jamSelesai;

        return static::where('id_dosen', $idDosen)
            ->where('hari', $hari)
            ->when($exceptKelasId, fn ($q) => $q->where('id_kelas', '!=', $exceptKelasId))
            ->whereRaw('TIME(jam_mulai) < ? AND TIME(jam_selesai) > ?', [$selesaiTime, $mulaiTime])
            ->exists();
    }

    /**
     * Memeriksa apakah kelas sudah memiliki data KRS (tabel kuliah).
     * Jika tabel kuliah belum dibuat, mengembalikan false secara aman.
     */
    public function isDipakai(): bool
    {
        if (! Schema::hasTable('kuliah')) {
            return false;
        }

        return DB::table('kuliah')
            ->where('id_kelas', $this->id_kelas)
            ->exists();
    }

    /**
     * Format jam mulai (HH:mm)
     */
    public function getJamMulaiFormatAttribute(): string
    {
        return $this->jam_mulai ? date('H:i', strtotime($this->jam_mulai)) : '';
    }

    /**
     * Format jam selesai (HH:mm)
     */
    public function getJamSelesaiFormatAttribute(): string
    {
        return $this->jam_selesai ? date('H:i', strtotime($this->jam_selesai)) : '';
    }

    /**
     * Format tampilan jam kuliah (08:00 - 10:30 WIB)
     */
    public function getJamKuliahTextAttribute(): string
    {
        $mulai = $this->jam_mulai_format;
        $selesai = $this->jam_selesai_format;

        if (! $mulai || ! $selesai) {
            return '-';
        }

        return "{$mulai} - {$selesai} WIB";
    }

    /**
     * Format tampilan jadwal lengkap untuk dialog konfirmasi hapus:
     * "Senin, 08:00 - 10:30 WIB (Lab Kom A-201)" atau tanpa kurung bila ruangan kosong.
     */
    public function getJadwalLengkapAttribute(): string
    {
        $jam = $this->jam_kuliah_text;
        $ruang = $this->ruangan ? " ({$this->ruangan})" : '';

        return "{$this->hari}, {$jam}{$ruang}";
    }
}
