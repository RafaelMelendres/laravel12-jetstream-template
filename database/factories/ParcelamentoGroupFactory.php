<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ParcelamentoGroup>
 */
class ParcelamentoGroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $installments = $this->faker->numberBetween(2, 12);
        $perInstallment = $this->faker->numberBetween(10_000, 100_000);

        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'description' => $this->faker->randomElement(['Geladeira', 'Notebook', 'Sofá', 'TV', 'Curso online']),
            'total_installments' => $installments,
            'installment_amount_cents' => $perInstallment,
            'total_amount_cents' => $installments * $perInstallment,
            'purchased_at' => $this->faker->dateTimeBetween('-6 months', 'now'),
            'category_id' => null,
        ];
    }

    public function withInstallments(int $count, int $perCents): static
    {
        return $this->state(fn () => [
            'total_installments' => $count,
            'installment_amount_cents' => $perCents,
            'total_amount_cents' => $count * $perCents,
        ]);
    }
}
