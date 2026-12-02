<?php

namespace Database\Factories;

use App\Models\Motorcycle;
use App\Models\OdometerLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OdometerLog>
 */
class OdometerLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'motorcycle_id' => Motorcycle::factory(),
            'reading_km' => fake()->numberBetween(1000, 35000),
            'recorded_at' => now(),
            'photo_path' => null,
            'input_source' => OdometerLog::SOURCE_MANUAL,
            'is_correction' => false,
            'notes' => null,
        ];
    }
}
