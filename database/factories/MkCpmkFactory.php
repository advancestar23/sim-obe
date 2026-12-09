<?php

namespace Database\Factories;

use App\Models\Cpmk;
use App\Models\Matakuliah;
use App\Models\MkCpl;
use App\Models\MkCpmk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MkCpmk>
 */
class MkCpmkFactory extends Factory
{
    protected $model = MkCpmk::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $mk = Matakuliah::first() ?? Matakuliah::factory()->create();
        $cpmk = Cpmk::factory()->create();

        MkCpl::firstOrCreate([
            'kode_mk' => $mk->kode_mk,
            'kode_cpl' => $cpmk->kode_cpl,
        ]);

        return [
            'kode_mk' => $mk->kode_mk,
            'kode_cpmk' => $cpmk->kode_cpmk,
        ];
    }
}
