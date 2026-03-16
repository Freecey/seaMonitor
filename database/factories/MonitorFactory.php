<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Monitor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Monitor>
 */
class MonitorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, true),
            'type' => 'http',
            'target' => 'https://example.com',
            'interval_minutes' => 5,
            'next_check_at' => now(),
            'last_checked_at' => null,
            'status' => 'unknown',
            'timeout_seconds' => 15,
            'expected_status_code' => 200,
            'expected_keyword' => null,
            'notify_on_down' => true,
            'notify_on_recovery' => true,
        ];
    }
}
