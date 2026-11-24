<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiAsesmen extends Model
{
    use HasFactory;

    protected $table = 'nilai_asesmen';

    protected $primaryKey = 'id_nilai';

    public $timestamps = false;

    protected $fillable = [
        'id_asesmen',
        'id_kuliah',
        'nilai_angka',
    ];

    /**
     * Cast attributes.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_asesmen' => 'integer',
            'id_kuliah' => 'integer',
            'nilai_angka' => 'float',
        ];
    }

    /**
     * Relasi ke Asesmen.
     */
    public function asesmen(): BelongsTo
    {
        return $this->belongsTo(Asesmen::class, 'id_asesmen', 'id_asesmen');
    }

    /**
     * Relasi ke Kuliah (peserta kelas).
     */
    public function kuliah(): BelongsTo
    {
        return $this->belongsTo(Kuliah::class, 'id_kuliah', 'id_kuliah');
    }
}
