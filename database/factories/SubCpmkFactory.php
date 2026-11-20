<?php

namespace Database\Factories;

use App\Models\Cpmk;
use App\Models\SubCpmk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubCpmk>
 */
class SubCpmkFactory extends Factory
{
    protected $model = SubCpmk::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cpmk = Cpmk::first() ?? Cpmk::factory()->create();
        $kodeSubCpmk = SubCpmk::generateNextKode($cpmk->kode_cpmk) ?? ('Sub-CPMK'.preg_replace('/^CPMK/i', '', $cpmk->kode_cpmk).'1');

        return [
            'kode_sub_cpmk' => $kodeSubCpmk,
            'kode_cpmk' => $cpmk->kode_cpmk,
            'indikator' => fake()->sentence(10),
        ];
    }
}
