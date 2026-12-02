<?php

namespace Tests\Feature;

use App\Models\Diagnosis;
use App\Models\Motorcycle;
use App\Models\OilChange;
use App\Models\Reminder;
use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_helpful_empty_state_for_new_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Daftarkan Motor Pertama');

        Sanctum::actingAs($user);
        $this->getJson('/api/v1/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.active_motorcycle', null)
            ->assertJsonPath('data.motorcycles_count', 0);
    }

    public function test_dashboard_displays_real_database_data_and_updates_after_transactions(): void
    {
        $user = User::factory()->create();
        $moto1 = Motorcycle::factory()->create([
            'user_id' => $user->id,
            'brand' => 'Honda',
            'model' => 'Vario 160',
            'last_odometer_km' => 3000,
            'is_active' => true,
        ]);
        $moto2 = Motorcycle::factory()->create([
            'user_id' => $user->id,
            'brand' => 'Yamaha',
            'model' => 'NMAX 155',
            'last_odometer_km' => 12500,
            'is_active' => false,
        ]);

        OilChange::factory()->create([
            'motorcycle_id' => $moto1->id,
            'brand' => 'Motul',
            'price' => 120000,
            'change_date' => now()->toDateString(),
            'odometer_km' => 2100,
            'next_target_km' => 4100,
        ]);
        ServiceRecord::factory()->create([
            'motorcycle_id' => $moto1->id,
            'service_type' => 'Ganti Busi Iridium',
            'cost' => 150000,
            'service_date' => now()->toDateString(),
            'status' => ServiceRecord::STATUS_COMPLETED,
        ]);
        Diagnosis::factory()->create([
            'motorcycle_id' => $moto1->id,
            'user_id' => $user->id,
            'complaint' => 'Starter agak berat pagi hari',
            'status' => Diagnosis::STATUS_COMPLETED,
        ]);
        Reminder::factory()->create([
            'motorcycle_id' => $moto1->id,
            'title' => 'Periksa Rem Depan',
            'reminder_type' => Reminder::TYPE_KILOMETER,
            'target_km' => 3000,
            'target_date' => null,
        ]);

        // Dashboard shows real Vario 160 metrics (total month = 270.000, oil remaining = 1.100 km)
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Honda Vario 160')
            ->assertSee('3.000 km')
            ->assertSee('Sisa 1.100 km')
            ->assertSee('270.000')
            ->assertSee('Starter agak berat pagi hari')
            ->assertSee('Ganti Busi Iridium')
            ->assertSee('Periksa Rem Depan');

        // Switch active motorcycle to NMAX 155 -> Dashboard switches data cleanly!
        $this->actingAs($user)->patch(route('motorcycles.activate', $moto2))->assertRedirect();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Yamaha NMAX 155')
            ->assertSee('12.500 km')
            ->assertDontSee('Ganti Busi Iridium');
    }

    public function test_dashboard_strictly_isolates_user_data(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Motorcycle::factory()->create([
            'user_id' => $userA->id,
            'brand' => 'Honda',
            'model' => 'Beat Deluxe',
            'is_active' => true,
        ]);
        $motoB = Motorcycle::factory()->create([
            'user_id' => $userB->id,
            'brand' => 'Kawasaki',
            'model' => 'Ninja ZX-25R',
            'is_active' => true,
        ]);
        ServiceRecord::factory()->create([
            'motorcycle_id' => $motoB->id,
            'service_type' => 'Servis Rahasia User B',
            'cost' => 1500000,
            'service_date' => now()->toDateString(),
        ]);

        $this->actingAs($userA)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Honda Beat Deluxe')
            ->assertDontSee('Ninja ZX-25R')
            ->assertDontSee('Servis Rahasia User B');

        Sanctum::actingAs($userA);
        $this->getJson('/api/v1/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.active_motorcycle.model', 'Beat Deluxe')
            ->assertJsonPath('data.expense_summary.all_time_total', 0);
    }
}
