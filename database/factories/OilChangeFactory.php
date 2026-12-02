<?php

namespace Database\Factories;

use App\Models\Motorcycle;
use App\Models\OilChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OilChange>
 */
class OilChangeFactory extends Factory
{
    public function definition(): array
    {
        $km = fake()->numberBetween(1000, 25000);

        return [
            'motorcycle_id' => Motorcycle::factory(),
            'odometer_log_id' => null,
            'brand' => fake()->randomElement(['Motul', 'Shell Advance', 'AHM MPX2', 'Yamalube', 'Castrol Power1']),
            'product_name' => 'Scooter LE 4T',
            'viscosity' => fake()->randomElement(['10W-30', '10W-40', '5W-40']),
            'volume_ml' => 800,
            'price' => fake()->randomElement([65000, 85000, 110000, 145000]),
            'change_date' => now()->subDays(15)->toDateString(),
            'odometer_km' => $km,
            'next_target_km' => $km + 2000,
            'next_target_date' => now()->addMonths(2)->toDateString(),
            'oil_photo_path' => null,
            'receipt_path' => null,
            'notes' => null,
        ];
    }
}
