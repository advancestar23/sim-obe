<?php

namespace Database\Factories;

use App\Models\Dosen;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dosen>
 */
class DosenFactory extends Factory
{
    protected $model = Dosen::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nip = (string) fake()->unique()->numerify('198#########2001');

        return [
            'id_pengguna' => Pengguna::factory()->dosen()->state([
                'username' => fake()->unique()->safeEmail(),
                'password' => $nip,
            ]),
            'nip' => $nip,
            'nama_dosen' => fake()->name(),
        ];
    }
}
