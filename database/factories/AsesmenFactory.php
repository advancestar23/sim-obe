<?php

namespace Database\Factories;

use App\Models\Asesmen;
use App\Models\MkCpmk;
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
            'id_mk_cpmk' => MkCpmk::factory(),
            'teknik_penilaian' => fake()->randomElement(['tugas', 'quiz', 'uts', 'uas']),
            'bobot_persentase' => fake()->randomFloat(2, 5, 40),
        ];
    }
}
