<?php

namespace Tests\Feature;

use App\Models\Damage;
use App\Models\Diagnosis;
use App\Models\DiagnosisDetail;
use App\Models\DiagnosisResult;
use App\Models\Motorcycle;
use App\Models\OdometerLog;
use App\Models\OilChange;
use App\Models\Reminder;
use App\Models\Rule;
use App\Models\RuleDetail;
use App\Models\ServiceRecord;
use App\Models\Symptom;
use App\Models\User;
use Database\Seeders\SimulationKnowledgeBaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_13_erd_tables_exist(): void
    {
        $expectedTables = [
            'users',
            'motorcycles',
            'symptoms',
            'damages',
            'rules',
            'rule_details',
            'diagnoses',
            'diagnosis_details',
            'diagnosis_results',
            'service_records',
            'odometer_logs',
            'oil_changes',
            'reminders',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing expected ERD table: {$table}");
        }
    }

    public function test_all_eloquent_relationships_and_foreign_keys_work(): void
    {
        $user = User::factory()->create();
        $motorcycle = Motorcycle::factory()->create(['user_id' => $user->id, 'last_odometer_km' => 5000]);

        $symptom = Symptom::factory()->create(['code' => 'G901']);
        $damage = Damage::factory()->create(['code' => 'K901']);
        $rule = Rule::factory()->approvedAndActive()->create([
            'damage_id' => $damage->id,
            'code' => 'R901',
        ]);
        $ruleDetail = RuleDetail::factory()->create([
            'rule_id' => $rule->id,
            'symptom_id' => $symptom->id,
            'expected_answer' => 'yes',
        ]);

        $diagnosis = Diagnosis::factory()->create([
            'motorcycle_id' => $motorcycle->id,
            'user_id' => $user->id,
        ]);
        $diagnosisDetail = DiagnosisDetail::factory()->create([
            'diagnosis_id' => $diagnosis->id,
            'symptom_id' => $symptom->id,
            'answer' => 'yes',
        ]);
        $diagnosisResult = DiagnosisResult::factory()->create([
            'diagnosis_id' => $diagnosis->id,
            'damage_id' => $damage->id,
            'rule_id' => $rule->id,
        ]);

        $odometerLog = OdometerLog::factory()->create([
            'motorcycle_id' => $motorcycle->id,
            'reading_km' => 5000,
        ]);
        $oilChange = OilChange::factory()->create([
            'motorcycle_id' => $motorcycle->id,
            'odometer_log_id' => $odometerLog->id,
            'odometer_km' => 5000,
            'next_target_km' => 7000,
        ]);
        $serviceRecord = ServiceRecord::factory()->create([
            'motorcycle_id' => $motorcycle->id,
            'diagnosis_id' => $diagnosis->id,
            'damage_id' => $damage->id,
        ]);
        $reminder = Reminder::factory()->create([
            'motorcycle_id' => $motorcycle->id,
            'oil_change_id' => $oilChange->id,
            'service_record_id' => $serviceRecord->id,
        ]);

        $this->assertTrue($user->motorcycles->contains($motorcycle));
        $this->assertTrue($motorcycle->diagnoses->contains($diagnosis));
        $this->assertTrue($motorcycle->odometerLogs->contains($odometerLog));
        $this->assertTrue($motorcycle->oilChanges->contains($oilChange));
        $this->assertTrue($motorcycle->serviceRecords->contains($serviceRecord));
        $this->assertTrue($motorcycle->reminders->contains($reminder));
        $this->assertTrue($damage->rules->contains($rule));
        $this->assertTrue($rule->ruleDetails->contains($ruleDetail));
        $this->assertTrue($diagnosis->details->contains($diagnosisDetail));
        $this->assertTrue($diagnosis->results->contains($diagnosisResult));
        $this->assertSame($oilChange->id, $reminder->oilChange->id);
        $this->assertSame($serviceRecord->id, $reminder->serviceRecord->id);
        $this->assertSame($odometerLog->id, $oilChange->odometerLog->id);
    }

    public function test_unique_constraints_prevent_duplicates(): void
    {
        $symptom = Symptom::factory()->create(['code' => 'G100']);
        $damage = Damage::factory()->create(['code' => 'K100']);
        $rule = Rule::factory()->create(['damage_id' => $damage->id, 'code' => 'R100']);

        RuleDetail::factory()->create([
            'rule_id' => $rule->id,
            'symptom_id' => $symptom->id,
            'expected_answer' => 'yes',
        ]);

        $this->expectException(QueryException::class);
        RuleDetail::factory()->create([
            'rule_id' => $rule->id,
            'symptom_id' => $symptom->id,
            'expected_answer' => 'no',
        ]);
    }

    public function test_diagnosis_detail_composite_unique_constraint_enforced(): void
    {
        $diagnosis = Diagnosis::factory()->create();
        $symptom = Symptom::factory()->create();

        DiagnosisDetail::factory()->create([
            'diagnosis_id' => $diagnosis->id,
            'symptom_id' => $symptom->id,
            'answer' => 'yes',
        ]);

        $this->expectException(QueryException::class);
        DiagnosisDetail::factory()->create([
            'diagnosis_id' => $diagnosis->id,
            'symptom_id' => $symptom->id,
            'answer' => 'no',
        ]);
    }

    public function test_foreign_key_constraint_rejects_invalid_motorcycle_owner(): void
    {
        $this->expectException(QueryException::class);
        Motorcycle::factory()->create(['user_id' => 999999]);
    }

    public function test_data_isolation_between_users_and_motorcycles(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $motoA = Motorcycle::factory()->create(['user_id' => $userA->id]);
        $motoB = Motorcycle::factory()->create(['user_id' => $userB->id]);

        Diagnosis::factory()->create(['motorcycle_id' => $motoA->id, 'user_id' => $userA->id]);
        Diagnosis::factory()->create(['motorcycle_id' => $motoB->id, 'user_id' => $userB->id]);

        $this->assertCount(1, $userA->motorcycles);
        $this->assertSame($motoA->id, $userA->motorcycles->first()->id);
        $this->assertCount(1, $motoA->diagnoses);
        $this->assertFalse($motoA->diagnoses->pluck('motorcycle_id')->contains($motoB->id));
    }

    public function test_simulation_seeder_marks_all_records_as_simulation(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $this->assertGreaterThanOrEqual(22, Symptom::count());
        $this->assertGreaterThanOrEqual(12, Damage::count());
        $this->assertSame(15, Rule::count());
        $this->assertSame(0, Symptom::where('is_simulation', false)->count());
        $this->assertSame(0, Damage::where('is_simulation', false)->count());
        $this->assertSame(0, Rule::where('is_simulation', false)->count());
        $this->assertSame(15, Rule::inferable()->count());
    }

    public function test_motorcycle_soft_delete_preserves_record(): void
    {
        $moto = Motorcycle::factory()->create();
        $moto->delete();

        $this->assertSoftDeleted('motorcycles', ['id' => $moto->id]);
        $this->assertNotNull(Motorcycle::withTrashed()->find($moto->id));
    }
}
