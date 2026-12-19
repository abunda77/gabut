<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $statusCode = fake()->randomElement([200, 200, 200, 302, 404, 500]);

        return [
            'user_id' => null,
            'user_name' => null,
            'guard' => null,
            'method' => fake()->randomElement(['GET', 'GET', 'POST', 'PUT', 'DELETE']),
            'url' => fake()->url(),
            'route_name' => null,
            'status_code' => $statusCode,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'referer' => null,
            'duration_ms' => fake()->numberBetween(5, 400),
            'error' => null,
            'session_id' => null,
            'created_at' => now(),
        ];
    }

    /**
     * Request gagal (4xx/5xx) dari satu IP tertentu.
     */
    public function failed(string $ipAddress = '203.0.113.9', int $statusCode = 404): static
    {
        return $this->state(fn (): array => [
            'ip_address' => $ipAddress,
            'status_code' => $statusCode,
        ]);
    }
}
