<?php

namespace Database\Factories;

use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Factories\Factory;

class KuliahFactory extends Factory
{
    protected $model = Kuliah::class;

    public function definition(): array
    {
        return [
            'id_kelas' => Kelas::factory(),
            'id_mhs' => Mahasiswa::factory(),
            'semester' => '2026/2027 Ganjil',
            'status_krs' => 'submitted',
        ];
    }

    public function dibatalkan(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_krs' => 'dibatalkan',
        ]);
    }
}
