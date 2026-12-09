<?php

namespace Database\Factories;

use App\Models\MkCpmk;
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
        $mkCpmk = MkCpmk::first() ?? MkCpmk::factory()->create();
        $kodeSubCpmk = SubCpmk::generateNextKode($mkCpmk->id_mk_cpmk, $mkCpmk->kode_cpmk)
            ?? ('Sub-CPMK'.preg_replace('/^CPMK/i', '', $mkCpmk->kode_cpmk).'1');

        return [
            'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
            'kode_sub_cpmk' => $kodeSubCpmk,
            'indikator' => fake()->sentence(10),
        ];
    }
}
