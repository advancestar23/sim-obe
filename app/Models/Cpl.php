<?php

namespace App\Models;

use Database\Factories\CplFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Cpl extends Model
{
    /** @use HasFactory<CplFactory> */
    use HasFactory;

    protected $table = 'cpl';

    protected $primaryKey = 'kode_cpl';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kode_cpl',
        'deskripsi_cpl',
    ];

    /**
     * Menghasilkan kode CPL berikutnya secara otomatis (CPL + 2 digit).
     * Jika angka tertinggi >= 99, mengembalikan null (mencapai batas teknis CPL99).
     */
    public static function generateNextKode(): ?string
    {
        $kodes = static::pluck('kode_cpl');

        if ($kodes->isEmpty()) {
            return 'CPL01';
        }

        $maxNum = 0;
        foreach ($kodes as $kode) {
            if (preg_match('/^CPL(\d+)$/i', $kode, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        if ($maxNum >= 99) {
            return null;
        }

        return sprintf('CPL%02d', $maxNum + 1);
    }

    /**
     * Memeriksa apakah CPL masih dipakai pada pemetaan MK (mk_cpl) atau CPMK.
     * CPMK yang sudah di-soft delete tetap dihitung sebagai 'dipakai'.
     * Pengecekan ditunda jika tabel belum dibuat (K-9).
     */
    public function isDipakai(): bool
    {
        $dipakaiDiMk = false;
        if (Schema::hasTable('mk_cpl')) {
            $dipakaiDiMk = DB::table('mk_cpl')
                ->where('kode_cpl', $this->kode_cpl)
                ->exists();
        }

        $dipakaiDiCpmk = false;
        if (Schema::hasTable('cpmk')) {
            // DB::table membaca seluruh baris termasuk yang berstatus soft-delete
            $dipakaiDiCpmk = DB::table('cpmk')
                ->where('kode_cpl', $this->kode_cpl)
                ->exists();
        }

        return $dipakaiDiMk || $dipakaiDiCpmk;
    }
}
