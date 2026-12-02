<?php

namespace Tests\Feature;

use App\Models\Damage;
use App\Models\Diagnosis;
use App\Models\DiagnosisResult;
use App\Models\Motorcycle;
use App\Models\Rule;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\HistoryService;
use Database\Seeders\SimulationKnowledgeBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HistoryBasedDiagnosisTest extends TestCase
{
    use RefreshDatabase;

    public function test_finds_repaired_and_unrepaired_related_history_on_same_motorcycle(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'is_active' => true]);

        $k003 = Damage::where('code', 'K003')->firstOrFail(); // Pengereman / ABS
        $r003a = Rule::where('code', 'R003A')->firstOrFail();

        // Past diagnosis in 2026 + confirmed repair record
        $pastDiag = Diagnosis::factory()->create([
            'motorcycle_id' => $moto->id,
            'user_id' => $user->id,
            'complaint' => 'Sensor ABS bermasalah tahun 2026',
            'diagnosis_date' => now()->subYears(2),
            'status' => Diagnosis::STATUS_REFERRED,
        ]);
        DiagnosisResult::factory()->create([
            'diagnosis_id' => $pastDiag->id,
            'damage_id' => $k003->id,
            'rule_id' => $r003a->id,
        ]);
        ServiceRecord::factory()->create([
            'motorcycle_id' => $moto->id,
            'diagnosis_id' => $pastDiag->id,
            'damage_id' => $k003->id,
            'service_type' => 'Perbaikan Sensor ABS',
            'description' => 'Penggantian sensor roda depan ABS',
            'service_date' => now()->subYears(2)->addDays(3)->toDateString(),
            'status' => ServiceRecord::STATUS_COMPLETED,
            'verification_status' => ServiceRecord::VERIFICATION_MECHANIC_CONFIRMED,
        ]);

        // New diagnosis in 2028 via LIVE Python engine
        $this->actingAs($user)->post(route('diagnoses.store'), [
            'motorcycle_id' => $moto->id,
            'complaint' => 'Rem terasa tidak normal',
            'answers' => [
                ['symptom_code' => 'G006', 'answer' => 'yes'],
            ],
        ])->assertRedirect();

        $newDiag = Diagnosis::where('motorcycle_id', $moto->id)->latest('id')->firstOrFail();
        $history = app(HistoryService::class)->findRelatedHistory($newDiag);

        $this->assertCount(2, $history); // 1 service record + 1 past diagnosis
        $serviceItem = collect($history)->firstWhere('record_kind', 'service_record');
        $diagItem = collect($history)->firstWhere('record_kind', 'past_diagnosis');

        $this->assertSame('same_damage', $serviceItem['match_level']);
        $this->assertStringContainsString('Dikonfirmasi Mekanik', $serviceItem['context_label']);
        $this->assertSame('Sudah diperbaiki (Selesai)', $serviceItem['status_label']);
        $this->assertStringContainsString('kemungkinan terdahulu', $diagItem['context_label']);

        // Web view renders related history context
        $this->actingAs($user)
            ->get(route('diagnoses.show', $newDiag))
            ->assertStatus(200)
            ->assertSee('Riwayat Kerusakan Terkait Ditemukan')
            ->assertSee('Penggantian sensor roda depan ABS');
    }

    public function test_unrepaired_past_diagnosis_is_never_labeled_as_confirmed_repair(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id]);
        $k001 = Damage::where('code', 'K001')->firstOrFail();
        $r001 = Rule::where('code', 'R001')->firstOrFail();

        $pastDiag = Diagnosis::factory()->create([
            'motorcycle_id' => $moto->id,
            'user_id' => $user->id,
            'status' => Diagnosis::STATUS_COMPLETED,
        ]);
        DiagnosisResult::factory()->create([
            'diagnosis_id' => $pastDiag->id,
            'damage_id' => $k001->id,
            'rule_id' => $r001->id,
        ]);

        $newDiag = Diagnosis::factory()->create([
            'motorcycle_id' => $moto->id,
            'user_id' => $user->id,
            'status' => Diagnosis::STATUS_COMPLETED,
        ]);
        DiagnosisResult::factory()->create([
            'diagnosis_id' => $newDiag->id,
            'damage_id' => $k001->id,
            'rule_id' => $r001->id,
        ]);

        $history = app(HistoryService::class)->findRelatedHistory($newDiag);
        $this->assertCount(1, $history);
        $this->assertSame('unrepaired', $history[0]['repair_status']);
        $this->assertStringContainsString('Belum ada catatan perbaikan', $history[0]['status_label']);
        $this->assertStringNotContainsString('Dikonfirmasi Mekanik', $history[0]['context_label']);
    }

    public function test_history_never_leaks_across_different_motorcycles_or_users_or_unrelated_damages(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $motoA1 = Motorcycle::factory()->create(['user_id' => $userA->id]);
        $motoA2 = Motorcycle::factory()->create(['user_id' => $userA->id]);
        $motoB = Motorcycle::factory()->create(['user_id' => $userB->id]);

        $k001 = Damage::where('code', 'K001')->firstOrFail(); // Pengapian
        $k004 = Damage::where('code', 'K004')->firstOrFail(); // CVT
        $r001 = Rule::where('code', 'R001')->firstOrFail();

        // Same damage on DIFFERENT motorcycle of same user -> must NOT appear
        ServiceRecord::factory()->create([
            'motorcycle_id' => $motoA2->id,
            'damage_id' => $k001->id,
            'status' => ServiceRecord::STATUS_COMPLETED,
        ]);
        // Same damage on DIFFERENT user -> must NOT appear
        ServiceRecord::factory()->create([
            'motorcycle_id' => $motoB->id,
            'damage_id' => $k001->id,
            'status' => ServiceRecord::STATUS_COMPLETED,
        ]);
        // DIFFERENT unrelated damage on SAME motorcycle -> must NOT appear
        ServiceRecord::factory()->create([
            'motorcycle_id' => $motoA1->id,
            'damage_id' => $k004->id,
            'status' => ServiceRecord::STATUS_COMPLETED,
        ]);

        $currentDiag = Diagnosis::factory()->create([
            'motorcycle_id' => $motoA1->id,
            'user_id' => $userA->id,
            'status' => Diagnosis::STATUS_COMPLETED,
        ]);
        DiagnosisResult::factory()->create([
            'diagnosis_id' => $currentDiag->id,
            'damage_id' => $k001->id,
            'rule_id' => $r001->id,
        ]);

        $history = app(HistoryService::class)->findRelatedHistory($currentDiag);
        $this->assertCount(0, $history);

        // API history endpoint enforces ownership
        Sanctum::actingAs($userA);
        $this->getJson("/api/v1/motorcycles/{$motoA1->id}/history")
            ->assertStatus(200)
            ->assertJsonPath('data.motorcycle_id', $motoA1->id);

        Sanctum::actingAs($userB);
        $this->getJson("/api/v1/motorcycles/{$motoA1->id}/history")->assertStatus(403);
    }

    public function test_past_history_does_not_force_forward_chaining_rule_match(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id]);
        $k003 = Damage::where('code', 'K003')->firstOrFail();

        ServiceRecord::factory()->create([
            'motorcycle_id' => $moto->id,
            'damage_id' => $k003->id,
            'status' => ServiceRecord::STATUS_COMPLETED,
        ]);

        // Answer NO for brake symptoms -> engine must return no_match despite past brake history!
        $this->actingAs($user)->post(route('diagnoses.store'), [
            'motorcycle_id' => $moto->id,
            'complaint' => 'Cek rutin saja',
            'answers' => [
                ['symptom_code' => 'G006', 'answer' => 'no'],
                ['symptom_code' => 'G007', 'answer' => 'no'],
            ],
        ])->assertRedirect();

        $diag = Diagnosis::where('motorcycle_id', $moto->id)->latest('id')->firstOrFail();
        $this->assertSame(Diagnosis::STATUS_NO_MATCH, $diag->status);
        $this->assertCount(0, $diag->results);
    }
}
