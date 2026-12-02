<?php

namespace Database\Factories;

use App\Models\Damage;
use App\Models\Rule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rule>
 */
class RuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'damage_id' => Damage::factory(),
            'code' => 'R'.fake()->unique()->numerify('###'),
            'name' => 'Aturan Uji '.fake()->words(3, true),
            'logic_operator' => 'AND',
            'priority' => fake()->numberBetween(10, 100),
            'approval_status' => Rule::STATUS_DRAFT,
            'is_active' => false,
            'expert_reference' => 'Fixture Simulasi Uji',
            'approved_at' => null,
            'is_simulation' => true,
        ];
    }

    public function approvedAndActive(): static
    {
        return $this->state(fn () => [
            'approval_status' => Rule::STATUS_APPROVED,
            'is_active' => true,
            'approved_at' => now(),
        ]);
    }
}
