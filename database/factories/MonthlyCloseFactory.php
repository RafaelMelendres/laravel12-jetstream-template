<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MonthlyClose>
 */
class MonthlyCloseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $income = $this->faker->numberBetween(200_000, 800_000);
        $expense = $this->faker->numberBetween(100_000, $income);
        $opening = $this->faker->numberBetween(0, 200_000);
        $closing = $opening + $income - $expense;

        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'month' => Carbon::now()->startOfMonth()->format('Y-m-d'),
            'opening_balance_cents' => $opening,
            'total_income_cents' => $income,
            'total_expense_cents' => $expense,
            'closing_balance_cents' => $closing,
            'sobra_carry_forward_cents' => max(0, $closing),
            'goals_progress_snapshot' => [],
            'wrapped_generated_at' => null,
        ];
    }

    public function forMonth(string $yearMonth): static
    {
        return $this->state(fn () => ['month' => $yearMonth.'-01']);
    }
}
