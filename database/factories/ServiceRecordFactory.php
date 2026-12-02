<?php

namespace Database\Factories;

use App\Models\Motorcycle;
use App\Models\ServiceRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRecord>
 */
class ServiceRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'motorcycle_id' => Motorcycle::factory(),
            'diagnosis_id' => null,
            'damage_id' => null,
            'service_type' => fake()->randomElement(['Servis Berkala', 'Perbaikan Rem', 'Servis CVT', 'Ganti Busi']),
            'component_name' => fake()->randomElement(['Busi', 'Kampas Rem', 'V-Belt', 'Aki']),
            'description' => fake()->sentence(10),
            'service_date' => now()->subDays(fake()->numberBetween(1, 90))->toDateString(),
            'odometer_km' => fake()->numberBetween(2000, 30000),
            'cost' => fake()->randomElement([75000, 120000, 250000, 450000]),
            'status' => ServiceRecord::STATUS_COMPLETED,
            'verification_status' => ServiceRecord::VERIFICATION_UNVERIFIED,
            'proof_photo_path' => null,
        ];
    }
}
