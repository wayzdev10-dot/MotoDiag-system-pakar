<?php

namespace Database\Factories;

use App\Models\Motorcycle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Motorcycle>
 */
class MotorcycleFactory extends Factory
{
    public function definition(): array
    {
        $brands = ['Honda', 'Yamaha', 'Suzuki', 'Kawasaki'];
        $models = ['Vario 160', 'NMAX 155', 'PCX 160', 'Aerox 155', 'Beat Street', 'CB150R'];

        return [
            'user_id' => User::factory(),
            'brand' => fake()->randomElement($brands),
            'model' => fake()->randomElement($models),
            'year' => fake()->numberBetween(2016, 2026),
            'plate_no' => 'B '.fake()->numberBetween(1000, 9999).' '.strtoupper(fake()->lexify('???')),
            'last_odometer_km' => fake()->numberBetween(1000, 35000),
            'photo_path' => null,
            'is_active' => false,
        ];
    }
}
