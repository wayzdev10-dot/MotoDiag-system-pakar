<?php

namespace Database\Factories;

use App\Models\Damage;
use App\Models\Diagnosis;
use App\Models\DiagnosisResult;
use App\Models\Rule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiagnosisResult>
 */
class DiagnosisResultFactory extends Factory
{
    public function definition(): array
    {
        return [
            'diagnosis_id' => Diagnosis::factory(),
            'damage_id' => Damage::factory(),
            'rule_id' => Rule::factory(),
            'result_rank' => 1,
            'evidence_summary' => [
                'rule_code' => 'R001',
                'matched_symptoms' => ['G001'],
            ],
            'result_status' => DiagnosisResult::STATUS_POSSIBLE,
        ];
    }
}
