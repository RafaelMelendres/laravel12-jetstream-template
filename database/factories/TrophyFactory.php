<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Trophy;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Trophy>
 */
class TrophyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'slug' => Trophy::SLUG_FIRST_GOAL,
            'earned_at' => now(),
            'metadata' => [],
        ];
    }

    public function slug(string $slug): static
    {
        return $this->state(fn () => ['slug' => $slug]);
    }
}
