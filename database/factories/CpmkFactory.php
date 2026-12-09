<?php

namespace Database\Factories;

use App\Models\Cpl;
use App\Models\Cpmk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cpmk>
 */
class CpmkFactory extends Factory
{
    protected $model = Cpmk::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cpl = Cpl::first() ?? Cpl::factory()->create();
        $kodeCpmk = Cpmk::generateNextKode($cpl->kode_cpl) ?? ('CPMK'.substr($cpl->kode_cpl, -2).'1');

        return [
            'kode_cpmk' => $kodeCpmk,
            'kode_cpl' => $cpl->kode_cpl,
            'deskripsi_cpmk' => fake()->sentence(12),
        ];
    }
}
