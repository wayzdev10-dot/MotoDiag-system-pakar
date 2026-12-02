<?php

namespace Tests\Feature;

use App\Models\Diagnosis;
use App\Models\Motorcycle;
use App\Models\OilChange;
use App\Models\ServiceRecord;
use App\Models\User;
use Database\Seeders\SimulationKnowledgeBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiUxAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_and_authenticated_pages_render_with_accessibility_and_navigation(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        // Public pages
        $this->get('/')->assertStatus(200)->assertSee('MotoDiag')->assertSee('images/logo.jpeg');
        $this->get('/login')->assertStatus(200)->assertSee('Masuk ke MotoDiag')->assertSee('images/logo.jpeg');
        $this->get('/register')->assertStatus(200)->assertSee('Buat Akun MotoDiag')->assertSee('images/logo.jpeg');

        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'is_active' => true]);
        $diag = Diagnosis::factory()->create(['motorcycle_id' => $moto->id, 'user_id' => $user->id]);
        $oil = OilChange::factory()->create(['motorcycle_id' => $moto->id]);
        $srv = ServiceRecord::factory()->create(['motorcycle_id' => $moto->id]);

        $userRoutes = [
            route('dashboard'),
            route('profile.edit'),
            route('motorcycles.index'),
            route('motorcycles.create'),
            route('motorcycles.show', $moto),
            route('motorcycles.edit', $moto),
            route('diagnoses.index'),
            route('diagnoses.create'),
            route('diagnoses.show', $diag),
            route('odometer-logs.index'),
            route('oil-changes.index'),
            route('oil-changes.create'),
            route('oil-changes.edit', $oil),
            route('service-records.index'),
            route('service-records.create'),
            route('service-records.edit', $srv),
            route('reminders.index'),
            route('expenses.index'),
        ];

        foreach ($userRoutes as $url) {
            $res = $this->actingAs($user)->get($url);
            $res->assertStatus(200);
            $res->assertSee('id="main-content"', false);
            $res->assertSee('Navigasi Utama');
            $res->assertSee('Navigasi Cepat Mobile');
        }

        // Admin/Expert Knowledge Base page
        $expert = User::factory()->expert()->create();
        $this->actingAs($expert)
            ->get(route('admin.knowledge-base.index'))
            ->assertStatus(200)
            ->assertSee('Manajemen Knowledge Base');
    }
}
