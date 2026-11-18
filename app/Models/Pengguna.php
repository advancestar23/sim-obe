<?php

namespace App\Models;

use Database\Factories\PenggunaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Pengguna extends Authenticatable
{
    /** @use HasFactory<PenggunaFactory> */
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    public $timestamps = false;

    protected $fillable = [
        'username',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function getRememberTokenName(): ?string
    {
        return null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDosen(): bool
    {
        return $this->role === 'dosen';
    }

    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class, 'id_pengguna', 'id_pengguna');
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class, 'id_pengguna', 'id_pengguna');
    }

    public function isDosenKoordinator(): bool
    {
        if (! $this->isDosen()) {
            return false;
        }

        if (! Schema::hasTable('dosen') || ! Schema::hasTable('matakuliah')) {
            return false;
        }

        return DB::table('dosen')
            ->join('matakuliah', 'dosen.id_dosen', '=', 'matakuliah.id_dosen_kordinator')
            ->where('dosen.id_pengguna', $this->id_pengguna)
            ->exists();
    }

    public function isDosenPengampu(): bool
    {
        if (! $this->isDosen()) {
            return false;
        }

        // Koordinator mewarisi hak pengampu
        if ($this->isDosenKoordinator()) {
            return true;
        }

        if (! Schema::hasTable('dosen') || ! Schema::hasTable('kelas')) {
            return false;
        }

        return DB::table('dosen')
            ->join('kelas', 'dosen.id_dosen', '=', 'kelas.id_dosen')
            ->where('dosen.id_pengguna', $this->id_pengguna)
            ->exists();
    }
}
