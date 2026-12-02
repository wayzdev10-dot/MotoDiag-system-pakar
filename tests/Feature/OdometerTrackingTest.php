<?php

namespace Tests\Feature;

use App\Models\Motorcycle;
use App\Models\OdometerLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OdometerTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_increasing_reading_and_photo_confirmed_upload(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'last_odometer_km' => 2000, 'is_active' => true]);

        $this->actingAs($user)->post(route('odometer-logs.store'), [
            'motorcycle_id' => $moto->id,
            'reading_km' => 2850,
            'photo' => UploadedFile::fake()->image('odo.jpg'),
            'notes' => 'Pengecekan rutin',
        ])->assertRedirect();

        $log = OdometerLog::where('motorcycle_id', $moto->id)->firstOrFail();
        $this->assertSame(2850, $log->reading_km);
        $this->assertSame(OdometerLog::SOURCE_PHOTO_CONFIRMED, $log->input_source);
        $this->assertNotNull($log->photo_path);
        Storage::disk('local')->assertExists($log->photo_path);
        $this->assertSame(2850, $moto->fresh()->last_odometer_km);

        // Owner can view private photo
        $this->actingAs($user)
            ->get(route('files.show', ['type' => 'odometer', 'id' => $log->id]))
            ->assertStatus(200);
    }

    public function test_lower_reading_requires_confirmation_and_reason_preserving_history(): void
    {
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'last_odometer_km' => 5000]);
        OdometerLog::factory()->create([
            'motorcycle_id' => $moto->id,
            'reading_km' => 5000,
            'recorded_at' => now()->subDay(),
        ]);

        // Unconfirmed lower reading -> rejected on Web & 409 on API
        $this->actingAs($user)->post(route('odometer-logs.store'), [
            'motorcycle_id' => $moto->id,
            'reading_km' => 4200,
        ])->assertSessionHasErrors('reading_km');

        $this->assertSame(5000, $moto->fresh()->last_odometer_km);

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/odometer-logs', [
            'motorcycle_id' => $moto->id,
            'reading_km' => 4200,
        ])->assertStatus(409)->assertJsonPath('code', 'ODOMETER_CONFLICT');

        // Confirmed without reason -> validation error on notes
        $this->actingAs($user)->post(route('odometer-logs.store'), [
            'motorcycle_id' => $moto->id,
            'reading_km' => 4200,
            'confirm_lower_reading' => true,
            'notes' => '',
        ])->assertSessionHasErrors('notes');

        // Confirmed WITH reason -> saved as correction, history preserved!
        $this->actingAs($user)->post(route('odometer-logs.store'), [
            'motorcycle_id' => $moto->id,
            'reading_km' => 4200,
            'confirm_lower_reading' => true,
            'notes' => 'Salah ketik angka pada pencatatan sebelumnya',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(2, OdometerLog::where('motorcycle_id', $moto->id)->count());
        $this->assertSame(4200, $moto->fresh()->last_odometer_km);
        $this->assertTrue(OdometerLog::where('motorcycle_id', $moto->id)->latest('id')->first()->is_correction);
    }

    public function test_backdated_reading_does_not_overwrite_newer_last_odometer_km(): void
    {
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'last_odometer_km' => 8000]);

        OdometerLog::factory()->create([
            'motorcycle_id' => $moto->id,
            'reading_km' => 8000,
            'recorded_at' => now(),
        ]);

        // Backdated reading from 10 days ago with 7200 km -> allowed without lowering current 8000 km!
        $this->actingAs($user)->post(route('odometer-logs.store'), [
            'motorcycle_id' => $moto->id,
            'reading_km' => 7200,
            'recorded_at' => now()->subDays(10)->format('Y-m-d H:i:s'),
            'notes' => 'Catatan nota lama',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(2, OdometerLog::where('motorcycle_id', $moto->id)->count());
        $this->assertSame(8000, $moto->fresh()->last_odometer_km);
    }

    public function test_invalid_reading_photo_and_ownership_protection(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $owner->id, 'last_odometer_km' => 1000]);

        $this->actingAs($owner)->post(route('odometer-logs.store'), [
            'motorcycle_id' => $moto->id,
            'reading_km' => -50,
            'photo' => UploadedFile::fake()->create('evil.exe', 10),
        ])->assertSessionHasErrors(['reading_km', 'photo']);

        $this->actingAs($intruder)->post(route('odometer-logs.store'), [
            'motorcycle_id' => $moto->id,
            'reading_km' => 1500,
        ])->assertStatus(403);
    }
}
