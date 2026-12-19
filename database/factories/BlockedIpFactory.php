<?php

namespace Database\Factories;

use App\Models\BlockedIp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BlockedIp>
 */
class BlockedIpFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ip_address' => fake()->unique()->ipv4(),
            'reason' => fake()->sentence(4),
            'blocked_by_name' => 'Admin',
            'blocked_until' => null,
            'is_active' => true,
            'hits' => 0,
            'last_hit_at' => null,
        ];
    }

    /**
     * Blokir sementara yang sudah lewat waktunya.
     */
    public function expired(): static
    {
        return $this->state(fn (): array => [
            'blocked_until' => now()->subMinute(),
        ]);
    }

    /**
     * Blokir yang dinonaktifkan tanpa dihapus.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
