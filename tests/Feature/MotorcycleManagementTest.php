<?php

namespace Tests\Feature;

use App\Models\Motorcycle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MotorcycleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_view_update_and_delete_motorcycle(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $photo = UploadedFile::fake()->image('vario.jpg', 640, 480);

        $store = $this->actingAs($user)->post('/motorcycles', [
            'brand' => 'Honda',
            'model' => 'Vario 160 ABS',
            'year' => 2025,
            'plate_no' => 'b 4321 xyz',
            'last_odometer_km' => 2500,
            'photo' => $photo,
        ]);

        $moto = Motorcycle::where('user_id', $user->id)->firstOrFail();
        $store->assertRedirect(route('motorcycles.show', $moto));

        $this->assertTrue($moto->is_active);
        $this->assertSame('B 4321 XYZ', $moto->plate_no);
        $this->assertNotNull($moto->photo_path);
        Storage::disk('local')->assertExists($moto->photo_path);
        $this->assertDatabaseHas('odometer_logs', [
            'motorcycle_id' => $moto->id,
            'reading_km' => 2500,
        ]);

        // View
        $this->actingAs($user)
            ->get(route('motorcycles.show', $moto))
            ->assertStatus(200)
            ->assertSee('Vario 160 ABS');

        // Private photo accessible by owner
        $this->actingAs($user)
            ->get(route('files.show', ['type' => 'motorcycle', 'id' => $moto->id]))
            ->assertStatus(200);

        // Update
        $this->actingAs($user)
            ->put(route('motorcycles.update', $moto), [
                'brand' => 'Honda',
                'model' => 'Vario 160 CBS',
                'year' => 2025,
                'plate_no' => 'B 9999 AAA',
                'last_odometer_km' => 3100,
            ])
            ->assertRedirect(route('motorcycles.show', $moto));

        $this->assertSame('Vario 160 CBS', $moto->fresh()->model);
        $this->assertSame(3100, $moto->fresh()->last_odometer_km);

        // Soft Delete
        $this->actingAs($user)
            ->delete(route('motorcycles.destroy', $moto))
            ->assertRedirect(route('motorcycles.index'));

        $this->assertSoftDeleted('motorcycles', ['id' => $moto->id]);
    }

    public function test_multi_motor_support_and_active_switching(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/motorcycles', [
            'brand' => 'Honda',
            'model' => 'PCX 160',
            'last_odometer_km' => 1000,
        ]);

        $this->actingAs($user)->post('/motorcycles', [
            'brand' => 'Yamaha',
            'model' => 'NMAX 155',
            'last_odometer_km' => 5000,
            'is_active' => false,
        ]);

        [$pcx, $nmax] = Motorcycle::where('user_id', $user->id)->orderBy('id')->get();
        $this->assertTrue($pcx->is_active);
        $this->assertFalse($nmax->is_active);

        $this->actingAs($user)
            ->patch(route('motorcycles.activate', $nmax))
            ->assertRedirect();

        $this->assertFalse($pcx->fresh()->is_active);
        $this->assertTrue($nmax->fresh()->is_active);
    }

    public function test_user_cannot_access_or_modify_another_users_motorcycle_or_photo(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $this->actingAs($owner)->post('/motorcycles', [
            'brand' => 'Yamaha',
            'model' => 'Aerox 155',
            'last_odometer_km' => 1200,
            'photo' => UploadedFile::fake()->image('aerox.jpg'),
        ]);
        $moto = Motorcycle::where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($intruder)->get(route('motorcycles.show', $moto))->assertStatus(403);
        $this->actingAs($intruder)->get(route('motorcycles.edit', $moto))->assertStatus(403);
        $this->actingAs($intruder)->put(route('motorcycles.update', $moto), [
            'brand' => 'Hacked',
            'model' => 'Hacked',
        ])->assertStatus(403);
        $this->actingAs($intruder)->patch(route('motorcycles.activate', $moto))->assertStatus(403);
        $this->actingAs($intruder)->delete(route('motorcycles.destroy', $moto))->assertStatus(403);
        $this->actingAs($intruder)->get(route('files.show', ['type' => 'motorcycle', 'id' => $moto->id]))->assertStatus(403);
    }

    public function test_motorcycle_validation_rejects_invalid_inputs_and_executable_uploads(): void
    {
        $user = User::factory()->create();
        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-httpd-php');

        $response = $this->actingAs($user)->post('/motorcycles', [
            'brand' => '',
            'model' => '',
            'year' => 1800,
            'last_odometer_km' => -100,
            'photo' => $badFile,
        ]);

        $response->assertSessionHasErrors(['brand', 'model', 'year', 'last_odometer_km', 'photo']);
    }

    public function test_api_motorcycles_crud_and_ownership_enforcement(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        Sanctum::actingAs($owner);
        $created = $this->postJson('/api/v1/motorcycles', [
            'brand' => 'Suzuki',
            'model' => 'GSX-R150',
            'year' => 2024,
            'last_odometer_km' => 4500,
        ]);
        $created->assertStatus(201);
        $id = $created->json('data.id');

        $this->getJson('/api/v1/motorcycles')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/motorcycles/{$id}")->assertStatus(200)->assertJsonPath('data.model', 'GSX-R150');

        Sanctum::actingAs($other);
        $this->getJson("/api/v1/motorcycles/{$id}")->assertStatus(403);
        $this->deleteJson("/api/v1/motorcycles/{$id}")->assertStatus(403);
    }
}
