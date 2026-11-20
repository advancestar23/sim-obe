<?php

namespace Database\Factories;

use App\Models\Asesmen;
use App\Models\Cpmk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asesmen>
 */
class AsesmenFactory extends Factory
{
    protected $model = Asesmen::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_cpmk' => Cpmk::factory(),
            'teknik_penilaian' => fake()->randomElement(['tugas', 'quiz', 'uts', 'uas']),
            'bobot_persentase' => fake()->randomFloat(2, 5, 40),
        ];
    }
}
