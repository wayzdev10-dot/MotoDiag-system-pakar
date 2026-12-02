<?php

namespace Database\Factories;

use App\Models\Symptom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Symptom>
 */
class SymptomFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'G'.fake()->unique()->numerify('###'),
            'name' => fake()->sentence(4),
            'description' => fake()->sentence(8),
            'question_text' => 'Apakah '.lcfirst(fake()->sentence(6)).'?',
            'is_active' => true,
            'is_simulation' => true,
        ];
    }
}
