<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Goal>
 */
class GoalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $target = $this->faker->numberBetween(100_000, 5_000_000);

        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'name' => $this->faker->randomElement(['Viagem', 'Reforma', 'Carro novo', 'Notebook', 'Curso']),
            'target_amount_cents' => $target,
            'accumulated_amount_cents' => $this->faker->numberBetween(0, $target),
            'due_date' => $this->faker->optional()->dateTimeBetween('now', '+2 years'),
            'archived_at' => null,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn () => ['archived_at' => now()]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attrs) => [
            'accumulated_amount_cents' => $attrs['target_amount_cents'],
        ]);
    }
}
