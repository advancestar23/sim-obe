<?php

namespace Database\Factories;

use App\Models\Cpl;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cpl>
 */
class CplFactory extends Factory
{
    protected $model = Cpl::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_cpl' => Cpl::generateNextKode() ?? ('CPL'.fake()->unique()->numerify('##')),
            'deskripsi_cpl' => fake()->sentence(12),
        ];
    }
}
