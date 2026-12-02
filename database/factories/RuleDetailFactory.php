<?php

namespace Database\Factories;

use App\Models\Rule;
use App\Models\RuleDetail;
use App\Models\Symptom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RuleDetail>
 */
class RuleDetailFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rule_id' => Rule::factory(),
            'symptom_id' => Symptom::factory(),
            'expected_answer' => 'yes',
        ];
    }
}
