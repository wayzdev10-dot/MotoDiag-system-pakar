<?php

namespace Database\Factories;

use App\Models\Motorcycle;
use App\Models\Reminder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reminder>
 */
class ReminderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'motorcycle_id' => Motorcycle::factory(),
            'oil_change_id' => null,
            'service_record_id' => null,
            'title' => 'Pengingat Penggantian Oli',
            'reminder_type' => Reminder::TYPE_BOTH,
            'target_km' => 10000,
            'target_date' => now()->addDays(30)->toDateString(),
            'lead_km' => 300,
            'lead_days' => 7,
            'status' => Reminder::STATUS_ACTIVE,
            'last_notified_at' => null,
        ];
    }
}
