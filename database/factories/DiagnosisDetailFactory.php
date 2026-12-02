<?php

namespace Database\Factories;

use App\Models\Diagnosis;
use App\Models\DiagnosisDetail;
use App\Models\Symptom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiagnosisDetail>
 */
class DiagnosisDetailFactory extends Factory
{
    public function definition(): array
    {
        return [
            'diagnosis_id' => Diagnosis::factory(),
            'symptom_id' => Symptom::factory(),
            'answer' => fake()->randomElement(['yes', 'no', 'unknown']),
        ];
    }
}
