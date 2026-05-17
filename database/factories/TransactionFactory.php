<?php

namespace Database\Factories;

use App\Models\ParcelamentoGroup;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'kind' => $this->faker->randomElement(['income', 'expense']),
            'amount_cents' => $this->faker->numberBetween(1000, 500_000),
            'occurred_at' => $this->faker->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'category_id' => null,
            'parcelamento_group_id' => null,
            'installment_number' => null,
            'notes' => null,
        ];
    }

    public function income(): static
    {
        return $this->state(fn () => ['kind' => 'income']);
    }

    public function expense(): static
    {
        return $this->state(fn () => ['kind' => 'expense']);
    }

    public function onDate(string $date): static
    {
        return $this->state(fn () => ['occurred_at' => $date]);
    }

    public function inParcelamento(ParcelamentoGroup $group, int $installmentNumber): static
    {
        return $this->state(fn () => [
            'team_id' => $group->team_id,
            'user_id' => $group->user_id,
            'kind' => 'expense',
            'amount_cents' => $group->installment_amount_cents,
            'parcelamento_group_id' => $group->id,
            'installment_number' => $installmentNumber,
        ]);
    }
}
