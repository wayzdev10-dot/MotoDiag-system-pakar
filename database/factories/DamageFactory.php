<?php

namespace Database\Factories;

use App\Models\Damage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Damage>
 */
class DamageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'K'.fake()->unique()->numerify('###'),
            'name' => fake()->sentence(4),
            'system_category' => fake()->randomElement(['Pengapian', 'Bahan Bakar', 'Kelistrikan', 'CVT / Transmisi', 'Pengereman']),
            'description' => fake()->paragraph(2),
            'causes' => fake()->sentence(10),
            'recommended_action' => 'Lakukan pemeriksaan awal secara aman dan konsultasikan ke mekanik kompeten.',
            'severity' => fake()->randomElement(['low', 'medium', 'high']),
            'safety_warning' => null,
            'is_active' => true,
            'is_simulation' => true,
        ];
    }
}
