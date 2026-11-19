<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MkCpl extends Model
{
    protected $table = 'mk_cpl';

    protected $primaryKey = 'id_mk_cpl';

    public $timestamps = false;

    protected $fillable = [
        'kode_mk',
        'kode_cpl',
    ];

    public function matakuliah(): BelongsTo
    {
        return $this->belongsTo(Matakuliah::class, 'kode_mk', 'kode_mk');
    }

    public function cpl(): BelongsTo
    {
        return $this->belongsTo(Cpl::class, 'kode_cpl', 'kode_cpl');
    }
}
