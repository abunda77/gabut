<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $label = fake()->unique()->words(2, true);
        $label = Str::title(is_array($label) ? implode(' ', $label) : $label);

        return [
            'name' => Str::slug($label, '_'),
            'label' => $label,
            'description' => fake()->sentence(),
        ];
    }
}
