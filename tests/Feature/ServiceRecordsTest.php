<?php

namespace Tests\Feature;

use App\Models\Damage;
use App\Models\Diagnosis;
use App\Models\Motorcycle;
use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ServiceRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_crud_routine_service_record_with_private_proof_photo(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'last_odometer_km' => 4000, 'is_active' => true]);

        $photo = UploadedFile::fake()->image('nota-servis.png', 800, 600);

        $this->actingAs($user)->post(route('service-records.store'), [
            'motorcycle_id' => $moto->id,
            'service_type' => 'Servis CVT Rutin',
            'component_name' => 'Roller & V-Belt',
            'description' => 'Pembersihan CVT dan penggantian roller',
            'service_date' => '2026-11-20',
            'odometer_km' => 4500,
            'cost' => 185000,
            'status' => ServiceRecord::STATUS_COMPLETED,
            'verification_status' => ServiceRecord::VERIFICATION_MECHANIC_CONFIRMED,
            'proof_photo' => $photo,
        ])->assertRedirect();

        $record = ServiceRecord::where('motorcycle_id', $moto->id)->firstOrFail();
        $this->assertNull($record->diagnosis_id);
        $this->assertNotNull($record->proof_photo_path);
        Storage::disk('local')->assertExists($record->proof_photo_path);
        $this->assertSame(4500, $moto->fresh()->last_odometer_km);

        // Private proof photo accessible by owner
        $this->actingAs($user)
            ->get(route('files.show', ['type' => 'service', 'id' => $record->id]))
            ->assertStatus(200);

        // Update
        $this->actingAs($user)->put(route('service-records.update', $record), [
            'service_type' => 'Servis CVT + Kampas Ganda',
            'service_date' => '2026-11-20',
            'odometer_km' => 4500,
            'cost' => 310000,
            'status' => ServiceRecord::STATUS_COMPLETED,
            'verification_status' => ServiceRecord::VERIFICATION_MECHANIC_CONFIRMED,
        ])->assertRedirect();
        $this->assertSame('310000.00', (string) $record->fresh()->cost);

        // Delete removes record and photo
        $path = $record->proof_photo_path;
        $this->actingAs($user)->delete(route('service-records.destroy', $record))->assertRedirect();
        $this->assertDatabaseMissing('service_records', ['id' => $record->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_service_record_linked_to_diagnosis_and_damage(): void
    {
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id]);
        $diag = Diagnosis::factory()->create(['motorcycle_id' => $moto->id, 'user_id' => $user->id]);
        $damage = Damage::factory()->create(['code' => 'K501']);

        $this->actingAs($user)->post(route('service-records.store'), [
            'motorcycle_id' => $moto->id,
            'diagnosis_id' => $diag->id,
            'damage_id' => $damage->id,
            'service_type' => 'Perbaikan Pengapian',
            'service_date' => '2026-11-25',
            'cost' => 95000,
            'status' => ServiceRecord::STATUS_COMPLETED,
        ])->assertRedirect();

        $this->assertDatabaseHas('service_records', [
            'motorcycle_id' => $moto->id,
            'diagnosis_id' => $diag->id,
            'damage_id' => $damage->id,
        ]);
    }

    public function test_upload_validation_rejects_invalid_mime_and_oversized_file(): void
    {
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id]);

        $badFile = UploadedFile::fake()->create('script.sh', 10, 'application/x-sh');
        $this->actingAs($user)->post(route('service-records.store'), [
            'motorcycle_id' => $moto->id,
            'service_type' => 'Servis',
            'service_date' => '2026-11-25',
            'cost' => 50000,
            'status' => ServiceRecord::STATUS_COMPLETED,
            'proof_photo' => $badFile,
        ])->assertSessionHasErrors('proof_photo');

        $hugeFile = UploadedFile::fake()->image('huge.jpg')->size(6000); // > 5120 KB
        $this->actingAs($user)->post(route('service-records.store'), [
            'motorcycle_id' => $moto->id,
            'service_type' => 'Servis',
            'service_date' => '2026-11-25',
            'cost' => 50000,
            'status' => ServiceRecord::STATUS_COMPLETED,
            'proof_photo' => $hugeFile,
        ])->assertSessionHasErrors('proof_photo');
    }

    public function test_ownership_enforcement_across_web_files_and_api(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $motoOwner = Motorcycle::factory()->create(['user_id' => $owner->id]);
        $motoIntruder = Motorcycle::factory()->create(['user_id' => $intruder->id]);
        $diagOwner = Diagnosis::factory()->create(['motorcycle_id' => $motoOwner->id, 'user_id' => $owner->id]);

        // Intruder cannot link owner's diagnosis to intruder's motorcycle
        $this->actingAs($intruder)->post(route('service-records.store'), [
            'motorcycle_id' => $motoIntruder->id,
            'diagnosis_id' => $diagOwner->id,
            'service_type' => 'Bypass',
            'service_date' => '2026-11-25',
            'cost' => 10000,
            'status' => ServiceRecord::STATUS_COMPLETED,
        ])->assertSessionHasErrors('diagnosis_id');

        // Owner creates record with photo
        $this->actingAs($owner)->post(route('service-records.store'), [
            'motorcycle_id' => $motoOwner->id,
            'service_type' => 'Ganti Kampas',
            'service_date' => '2026-11-25',
            'cost' => 75000,
            'status' => ServiceRecord::STATUS_COMPLETED,
            'proof_photo' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();

        $record = ServiceRecord::where('motorcycle_id', $motoOwner->id)->firstOrFail();

        $this->actingAs($intruder)->get(route('service-records.edit', $record))->assertStatus(403);
        $this->actingAs($intruder)->delete(route('service-records.destroy', $record))->assertStatus(403);
        $this->actingAs($intruder)->get(route('files.show', ['type' => 'service', 'id' => $record->id]))->assertStatus(403);

        // API checks
        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/motorcycles/{$motoOwner->id}/service-records")->assertStatus(200)->assertJsonCount(1, 'data');

        Sanctum::actingAs($intruder);
        $this->getJson("/api/v1/motorcycles/{$motoOwner->id}/service-records")->assertStatus(403);
        $this->getJson("/api/v1/service-records/{$record->id}")->assertStatus(403);
    }
}
