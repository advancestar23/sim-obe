<?php

namespace Database\Factories;

use App\Models\Asesmen;
use App\Models\Kuliah;
use App\Models\NilaiAsesmen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NilaiAsesmen>
 */
class NilaiAsesmenFactory extends Factory
{
    protected $model = NilaiAsesmen::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_asesmen' => Asesmen::factory(),
            'id_kuliah' => Kuliah::factory(),
            'nilai_angka' => fake()->randomFloat(2, 50, 100),
        ];
    }
}
