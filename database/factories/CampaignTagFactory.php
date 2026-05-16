<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CampaignTag>
 */
class CampaignTagFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'code' => Str::lower(Str::random(10)),
            'campaign_label' => $this->faker->words(2, true),
            'created_by_user_id' => User::factory(),
            'bound_to_user_id' => null,
            'expires_at' => null,
        ];
    }

    public function forAffiliate(User $affiliate): static
    {
        return $this->state(fn () => [
            'bound_to_user_id' => $affiliate->id,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->subDay(),
        ]);
    }
}
