<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EngagementEvent>
 */
class EngagementEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'event_type' => $this->faker->randomElement(['login', 'transaction_added', 'goal_progress']),
            'occurred_at' => now(),
            'properties' => [],
        ];
    }
}
