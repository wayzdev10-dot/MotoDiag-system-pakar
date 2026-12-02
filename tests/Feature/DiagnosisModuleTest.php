<?php

namespace Tests\Feature;

use App\Models\Diagnosis;
use App\Models\Motorcycle;
use App\Models\User;
use Database\Seeders\SimulationKnowledgeBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DiagnosisModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_diagnosis_flow_with_live_python_engine_persists_results(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create([
            'user_id' => $user->id,
            'last_odometer_km' => 6400,
            'is_active' => true,
        ]);

        // Wizard page renders cleanly with Alpine array-based answerEntries() (prevents [object Object] index bug)
        $this->actingAs($user)
            ->get(route('diagnoses.create'))
            ->assertStatus(200)
            ->assertSee('Wizard Diagnosis Gejala Motor')
            ->assertSee('answerEntries()', false)
            ->assertDontSee('(val, code, idx) in answers', false);

        // Submit answers triggering R001 -> K001 via LIVE Python FastAPI service
        $response = $this->actingAs($user)->post(route('diagnoses.store'), [
            'motorcycle_id' => $moto->id,
            'complaint' => 'Motor susah hidup pagi hari',
            'km_at_diagnosis' => 6450,
            'answers' => [
                ['symptom_code' => 'G001', 'answer' => 'yes'],
                ['symptom_code' => 'G002', 'answer' => 'yes'],
                ['symptom_code' => 'G003', 'answer' => 'yes'],
            ],
        ]);

        $diagnosis = Diagnosis::where('motorcycle_id', $moto->id)->firstOrFail();
        $response->assertRedirect(route('diagnoses.show', $diagnosis));

        $this->assertSame(Diagnosis::STATUS_COMPLETED, $diagnosis->status);
        $this->assertCount(3, $diagnosis->details);
        $this->assertCount(1, $diagnosis->results);
        $this->assertSame('K001', $diagnosis->results->first()->damage->code);

        // Result view shows rule, symptoms, disclaimer
        $this->actingAs($user)
            ->get(route('diagnoses.show', $diagnosis))
            ->assertStatus(200)
            ->assertSee('K001')
            ->assertSee('R001')
            ->assertSee('Disclaimer');
    }

    public function test_multiple_rules_for_high_risk_brake_abs_triggers_referred_and_safety_warning(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'is_active' => true]);

        // Triggers BOTH R003A and R003B -> K003 (Pengereman / ABS critical)
        $this->actingAs($user)->post(route('diagnoses.store'), [
            'motorcycle_id' => $moto->id,
            'complaint' => 'Rem terasa dalam dan indikator ABS menyala',
            'answers' => [
                ['symptom_code' => 'G006', 'answer' => 'yes'],
                ['symptom_code' => 'G007', 'answer' => 'yes'],
            ],
        ])->assertRedirect();

        $diagnosis = Diagnosis::where('motorcycle_id', $moto->id)->firstOrFail();
        $this->assertSame(Diagnosis::STATUS_REFERRED, $diagnosis->status);
        $this->assertCount(2, $diagnosis->results);

        $this->actingAs($user)
            ->get(route('diagnoses.show', $diagnosis))
            ->assertStatus(200)
            ->assertSee('PERINGATAN KESELAMATAN KENDARAAN')
            ->assertSee('R003A')
            ->assertSee('R003B');
    }

    public function test_unknown_answer_and_no_matched_rule_produces_no_match(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'is_active' => true]);

        $this->actingAs($user)->post(route('diagnoses.store'), [
            'motorcycle_id' => $moto->id,
            'complaint' => 'Suara aneh ringan',
            'answers' => [
                ['symptom_code' => 'G001', 'answer' => 'yes'],
                ['symptom_code' => 'G002', 'answer' => 'unknown'],
                ['symptom_code' => 'G003', 'answer' => 'no'],
            ],
        ])->assertRedirect();

        $diagnosis = Diagnosis::where('motorcycle_id', $moto->id)->firstOrFail();
        $this->assertSame(Diagnosis::STATUS_NO_MATCH, $diagnosis->status);
        $this->assertCount(0, $diagnosis->results);

        $this->actingAs($user)
            ->get(route('diagnoses.show', $diagnosis))
            ->assertStatus(200)
            ->assertSee('Belum Ada Kesimpulan yang Cocok di Knowledge Base');
    }

    public function test_invalid_answer_is_rejected_by_validation(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('diagnoses.store'), [
            'motorcycle_id' => $moto->id,
            'complaint' => 'Motor mogok',
            'answers' => [
                ['symptom_code' => 'G001', 'answer' => 'mungkin'],
            ],
        ])->assertSessionHasErrors('answers.0.answer');
    }

    public function test_python_offline_marks_diagnosis_failed_without_fabricating_results(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        Http::fake([
            '*/infer' => fn () => throw new ConnectionException('Connection refused'),
        ]);

        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('diagnoses.store'), [
            'motorcycle_id' => $moto->id,
            'complaint' => 'Motor susah menyala',
            'answers' => [
                ['symptom_code' => 'G001', 'answer' => 'yes'],
            ],
        ])->assertSessionHas('error');

        $diagnosis = Diagnosis::where('motorcycle_id', $moto->id)->firstOrFail();
        $this->assertSame(Diagnosis::STATUS_FAILED, $diagnosis->status);
        $this->assertCount(1, $diagnosis->details); // User's answers preserved
        $this->assertCount(0, $diagnosis->results); // No fake result
    }

    public function test_user_ownership_enforced_for_diagnosis_creation_viewing_and_history(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $motoA = Motorcycle::factory()->create(['user_id' => $userA->id, 'is_active' => true]);

        // User B cannot create diagnosis on User A's motorcycle
        $this->actingAs($userB)->post(route('diagnoses.store'), [
            'motorcycle_id' => $motoA->id,
            'complaint' => 'Akses ilegal',
            'answers' => [['symptom_code' => 'G001', 'answer' => 'yes']],
        ])->assertStatus(403);

        // User A creates diagnosis
        $this->actingAs($userA)->post(route('diagnoses.store'), [
            'motorcycle_id' => $motoA->id,
            'complaint' => 'Keluhan sah',
            'answers' => [['symptom_code' => 'G004', 'answer' => 'yes'], ['symptom_code' => 'G005', 'answer' => 'yes']],
        ])->assertRedirect();

        $diag = Diagnosis::where('motorcycle_id', $motoA->id)->firstOrFail();

        // User B cannot view User A's diagnosis
        $this->actingAs($userB)->get(route('diagnoses.show', $diag))->assertStatus(403);
        $this->actingAs($userB)->get(route('diagnoses.index', ['motorcycle_id' => $motoA->id]))->assertStatus(403);
    }

    public function test_api_diagnoses_end_to_end(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $res = $this->postJson('/api/v1/diagnoses', [
            'motorcycle_id' => $moto->id,
            'complaint' => 'Starter lemah dan lampu redup',
            'km_at_diagnosis' => 12000,
            'answers' => [
                ['symptom_code' => 'G004', 'answer' => 'yes'],
                ['symptom_code' => 'G005', 'answer' => 'yes'],
            ],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.results.0.damage_code', 'K002')
            ->assertJsonPath('data.results.0.matched_rules.0', 'R002');

        $diagId = $res->json('data.diagnosis_id');
        $this->getJson("/api/v1/diagnoses/{$diagId}")->assertStatus(200)->assertJsonPath('data.diagnosis_id', $diagId);
        $this->getJson('/api/v1/diagnoses')->assertStatus(200)->assertJsonCount(1, 'data');
    }
}
