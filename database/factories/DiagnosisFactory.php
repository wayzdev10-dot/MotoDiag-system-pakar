<?php

namespace Database\Factories;

use App\Models\Diagnosis;
use App\Models\Motorcycle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Diagnosis>
 */
class DiagnosisFactory extends Factory
{
    public function definition(): array
    {
        return [
            'motorcycle_id' => Motorcycle::factory(),
            'user_id' => User::factory(),
            'complaint' => fake()->sentence(8),
            'diagnosis_date' => now(),
            'km_at_diagnosis' => fake()->numberBetween(1000, 35000),
            'status' => Diagnosis::STATUS_COMPLETED,
        ];
    }
}
