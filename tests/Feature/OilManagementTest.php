<?php

namespace Tests\Feature;

use App\Models\Motorcycle;
use App\Models\OilChange;
use App\Models\Reminder;
use App\Models\User;
use App\Services\OilChangeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OilManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_oil_change_crud_photos_distance_calculation_and_auto_reminder(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create([
            'user_id' => $user->id,
            'last_odometer_km' => 2100,
            'is_active' => true,
        ]);

        // Record oil change at 2100 km with target 4100 km (Master Prompt §8.9 exact example!)
        $this->actingAs($user)->post(route('oil-changes.store'), [
            'motorcycle_id' => $moto->id,
            'brand' => 'Motul',
            'product_name' => 'Scooter Power LE',
            'viscosity' => '10W-30',
            'volume_ml' => 800,
            'price' => 115000,
            'change_date' => now()->subDays(10)->toDateString(),
            'odometer_km' => 2100,
            'next_target_km' => 4100,
            'next_target_date' => now()->addDays(50)->toDateString(),
            'oil_photo' => UploadedFile::fake()->image('motul.jpg'),
            'odometer_photo' => UploadedFile::fake()->image('odo-2100.jpg'),
            'create_reminder' => true,
        ])->assertRedirect();

        $oil = OilChange::where('motorcycle_id', $moto->id)->firstOrFail();
        $this->assertNotNull($oil->oil_photo_path);
        $this->assertNotNull($oil->odometerLog?->photo_path);
        Storage::disk('local')->assertExists($oil->oil_photo_path);
        Storage::disk('local')->assertExists($oil->odometerLog->photo_path);

        // Auto reminder created with type=both
        $this->assertDatabaseHas('reminders', [
            'motorcycle_id' => $moto->id,
            'oil_change_id' => $oil->id,
            'reminder_type' => Reminder::TYPE_BOTH,
            'target_km' => 4100,
        ]);

        // Update motorcycle odometer to 3000 km -> used = 900 km, remaining = 1100 km!
        $moto->update(['last_odometer_km' => 3000]);
        $summary = app(OilChangeService::class)->getMonitoringSummary($moto->fresh());

        $this->assertSame(2100, $summary['replaced_at_km']);
        $this->assertSame(3000, $summary['current_km']);
        $this->assertSame(900, $summary['distance_used_km']);
        $this->assertSame(4100, $summary['next_target_km']);
        $this->assertSame(1100, $summary['remaining_km']);
        $this->assertSame(45, $summary['usage_percent']);

        // Web index renders real calculated metrics
        $this->actingAs($user)
            ->get(route('oil-changes.index'))
            ->assertStatus(200)
            ->assertSee('Motul')
            ->assertSee('900 km')
            ->assertSee('1.100 km');

        // Private oil photo accessible by owner
        $this->actingAs($user)
            ->get(route('files.show', ['type' => 'oil', 'id' => $oil->id, 'field' => 'oil']))
            ->assertStatus(200);

        // Update & delete
        $this->actingAs($user)->put(route('oil-changes.update', $oil), [
            'brand' => 'Motul 7100',
            'price' => 140000,
            'change_date' => now()->subDays(10)->toDateString(),
            'odometer_km' => 2100,
            'next_target_km' => 4500,
        ])->assertRedirect();
        $this->assertSame('Motul 7100', $oil->fresh()->brand);

        $this->actingAs($user)->delete(route('oil-changes.destroy', $oil))->assertRedirect();
        $this->assertDatabaseMissing('oil_changes', ['id' => $oil->id]);
    }

    public function test_empty_oil_targets_does_not_create_broken_reminder_tc_oil_02(): void
    {
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('oil-changes.store'), [
            'motorcycle_id' => $moto->id,
            'brand' => 'Shell Advance',
            'price' => 80000,
            'change_date' => now()->toDateString(),
            'odometer_km' => 3000,
            'create_reminder' => true,
        ])->assertRedirect();

        $this->assertDatabaseCount('reminders', 0);
    }

    public function test_oil_validation_and_user_ownership_enforcement(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $owner->id]);

        // Negative price & target_km <= odometer_km rejected
        $this->actingAs($owner)->post(route('oil-changes.store'), [
            'motorcycle_id' => $moto->id,
            'brand' => 'AHM',
            'price' => -100,
            'change_date' => '2026-11-20',
            'odometer_km' => 5000,
            'next_target_km' => 4000,
            'next_target_date' => '2026-11-10',
        ])->assertSessionHasErrors(['price', 'next_target_km', 'next_target_date']);

        // Owner creates valid oil change with photo
        $this->actingAs($owner)->post(route('oil-changes.store'), [
            'motorcycle_id' => $moto->id,
            'brand' => 'Yamalube',
            'price' => 65000,
            'change_date' => '2026-11-20',
            'odometer_km' => 5000,
            'oil_photo' => UploadedFile::fake()->image('yamalube.jpg'),
        ])->assertRedirect();

        $oil = OilChange::where('motorcycle_id', $moto->id)->firstOrFail();

        // Intruder blocked on Web, Private File, and API
        $this->actingAs($intruder)->get(route('oil-changes.edit', $oil))->assertStatus(403);
        $this->actingAs($intruder)->delete(route('oil-changes.destroy', $oil))->assertStatus(403);
        $this->actingAs($intruder)->get(route('files.show', ['type' => 'oil', 'id' => $oil->id, 'field' => 'oil']))->assertStatus(403);

        Sanctum::actingAs($intruder);
        $this->getJson("/api/v1/motorcycles/{$moto->id}/oil-changes")->assertStatus(403);
        $this->getJson("/api/v1/oil-changes/{$oil->id}")->assertStatus(403);
    }
}
