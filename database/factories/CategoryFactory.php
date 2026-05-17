<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'name' => $this->faker->randomElement(['Alimentação', 'Transporte', 'Lazer', 'Saúde', 'Educação']),
            'kind' => $this->faker->randomElement(['income', 'expense', 'both']),
            'icon_slug' => null,
            'is_system' => false,
        ];
    }

    public function system(): static
    {
        return $this->state(fn () => [
            'is_system' => true,
            'user_id' => null,
        ]);
    }

    public function income(): static
    {
        return $this->state(fn () => ['kind' => 'income']);
    }

    public function expense(): static
    {
        return $this->state(fn () => ['kind' => 'expense']);
    }
}
