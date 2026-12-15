<?php

namespace Database\Factories;

use App\Models\Rekening;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rekening>
 */
class RekeningFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis_rekening' => Rekening::JENIS_PERSONAL,
            'no_grup' => fake()->numerify('GRP-####'),
            'bank' => fake()->randomElement(['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI']),
            'nama_nasabah' => fake()->name(),
            'sub_agent' => fake()->optional()->name(),
            'nomor_handphone' => fake()->numerify('08##########'),
            'nomor_rekening' => fake()->numerify('##########'),
            'nomor_kartu_atm' => fake()->numerify('################'),
            'valid_thru' => fake()->numerify('##/##'),
            'jenis_kartu_atm' => fake()->randomElement(['Debit', 'Silver', 'Gold', 'Platinum']),
            'cabang_bank' => fake()->city(),
            'alamat_email' => fake()->safeEmail(),
            'password_email' => fake()->password(10),
            'username_mbanking' => fake()->userName(),
            'ibu_kandung' => fake()->name('female'),
        ];
    }

    public function personal(): static
    {
        return $this->state(['jenis_rekening' => Rekening::JENIS_PERSONAL]);
    }

    public function pt(): static
    {
        return $this->state(['jenis_rekening' => Rekening::JENIS_PT]);
    }
}
