<?php

namespace Database\Factories;

use App\Models\Dosen;
use App\Models\Matakuliah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Matakuliah>
 */
class MatakuliahFactory extends Factory
{
    protected $model = Matakuliah::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_mk' => Matakuliah::generateNextKode(),
            'id_dosen_kordinator' => Dosen::factory(),
            'nama_mk' => fake()->unique()->words(3, true),
            'sks' => fake()->numberBetween(1, 6),
        ];
    }
}
