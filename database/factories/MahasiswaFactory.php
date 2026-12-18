<?php

namespace Database\Factories;

use App\Models\Mahasiswa;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mahasiswa>
 */
class MahasiswaFactory extends Factory
{
    protected $model = Mahasiswa::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nim = (string) fake()->unique()->numerify('2024##########');

        return [
            'id_pengguna' => Pengguna::factory()->mahasiswa()->state([
                'username' => fake()->unique()->safeEmail(),
                'password' => $nim,
            ]),
            'nama_mhs' => fake()->name(),
            'nim' => $nim,
        ];
    }

    /**
     * Mahasiswa tanpa akun pengguna (id_pengguna NULL).
     */
    public function tanpaAkun(): static
    {
        return $this->state(fn (array $attributes): array => [
            'id_pengguna' => null,
        ]);
    }
}
