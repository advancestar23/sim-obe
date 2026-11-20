<?php

namespace Database\Factories;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Matakuliah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kelas>
 */
class KelasFactory extends Factory
{
    protected $model = Kelas::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_mk' => Matakuliah::factory(),
            'id_dosen' => Dosen::factory(),
            'nama_kls' => 'Kelas '.fake()->unique()->regexify('[A-Z]'),
            'ruangan' => 'Lab '.fake()->numberBetween(101, 205),
            'hari' => fake()->randomElement(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']),
            'jam_mulai' => '2000-01-01 08:00:00',
            'jam_selesai' => '2000-01-01 10:30:00',
        ];
    }
}
