<?php

namespace Tests\Feature;

use App\Exceptions\ExpertSystemException;
use App\Models\Damage;
use App\Models\Rule;
use App\Models\RuleDetail;
use App\Models\Symptom;
use App\Services\ExpertSystemService;
use Database\Seeders\SimulationKnowledgeBaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExpertSystemIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_laravel_sends_only_approved_active_rules_and_maps_valid_python_response(): void
    {
        $s1 = Symptom::factory()->create(['code' => 'G001']);
        $d1 = Damage::factory()->create(['code' => 'K001']);

        $activeRule = Rule::factory()->approvedAndActive()->create([
            'damage_id' => $d1->id,
            'code' => 'R001',
            'priority' => 10,
        ]);
        RuleDetail::factory()->create(['rule_id' => $activeRule->id, 'symptom_id' => $s1->id, 'expected_answer' => 'yes']);

        $draftRule = Rule::factory()->create([
            'damage_id' => $d1->id,
            'code' => 'R_DRAFT',
            'approval_status' => Rule::STATUS_DRAFT,
            'is_active' => false,
        ]);
        RuleDetail::factory()->create(['rule_id' => $draftRule->id, 'symptom_id' => $s1->id, 'expected_answer' => 'yes']);

        Http::fake([
            '*/infer' => Http::response([
                'success' => true,
                'request_id' => 'req-test-1',
                'matched' => true,
                'matched_rules' => [
                    [
                        'rule_code' => 'R001',
                        'damage_code' => 'K001',
                        'priority' => 10,
                        'matched_symptoms' => ['G001'],
                        'matched_conditions' => [
                            ['symptom_code' => 'G001', 'expected_answer' => 'yes', 'actual_answer' => 'yes'],
                        ],
                        'explanation' => 'Rule R001 terpenuhi.',
                    ],
                ],
                'damage_codes' => ['K001'],
                'matched_conditions' => [],
                'explanation' => '1 rule cocok.',
            ], 200),
        ]);

        $service = app(ExpertSystemService::class);
        $result = $service->infer(['G001' => 'yes'], 'req-test-1');

        $this->assertTrue($result['matched']);
        $this->assertSame(['K001'], $result['damage_codes']);
        $this->assertCount(1, $result['matched_rules']);
        $this->assertSame($activeRule->id, $result['matched_rules'][0]['rule']->id);

        Http::assertSent(function ($request) {
            $sentCodes = collect($request['rules'])->pluck('rule_code')->all();

            return $sentCodes === ['R001']
                && str_starts_with((string) $request->header('Authorization')[0], 'Bearer ');
        });
    }

    public function test_tampered_or_unknown_rule_damage_code_from_python_is_rejected_tc_es_09(): void
    {
        $s1 = Symptom::factory()->create(['code' => 'G001']);
        $d1 = Damage::factory()->create(['code' => 'K001']);
        $rule = Rule::factory()->approvedAndActive()->create(['damage_id' => $d1->id, 'code' => 'R001']);
        RuleDetail::factory()->create(['rule_id' => $rule->id, 'symptom_id' => $s1->id, 'expected_answer' => 'yes']);

        Http::fake([
            '*/infer' => Http::response([
                'success' => true,
                'request_id' => 'req-tamper',
                'matched' => true,
                'matched_rules' => [
                    [
                        'rule_code' => 'R_FAKE_999',
                        'damage_code' => 'K_FAKE_999',
                        'matched_symptoms' => ['G001'],
                    ],
                ],
            ], 200),
        ]);

        $service = app(ExpertSystemService::class);

        try {
            $service->infer(['G001' => 'yes'], 'req-tamper');
            $this->fail('Expected ExpertSystemException for integrity error.');
        } catch (ExpertSystemException $e) {
            $this->assertSame('EXPERT_INTEGRITY_ERROR', $e->errorCode);
        }
    }

    public function test_malformed_response_from_python_throws_invalid_response_error(): void
    {
        Http::fake([
            '*/infer' => Http::response(['unexpected' => 'body'], 200),
        ]);

        $service = app(ExpertSystemService::class);

        try {
            $service->infer([], 'req-bad');
            $this->fail('Expected ExpertSystemException.');
        } catch (ExpertSystemException $e) {
            $this->assertSame('EXPERT_INVALID_RESPONSE', $e->errorCode);
        }
    }

    public function test_python_authentication_failure_is_handled_cleanly(): void
    {
        Http::fake([
            '*/infer' => Http::response(['detail' => 'Invalid token'], 401),
        ]);

        $service = app(ExpertSystemService::class);

        try {
            $service->infer([], 'req-401');
            $this->fail('Expected ExpertSystemException.');
        } catch (ExpertSystemException $e) {
            $this->assertSame('EXPERT_AUTH_FAILED', $e->errorCode);
        }
    }

    public function test_python_timeout_is_handled_cleanly(): void
    {
        Http::fake([
            '*/infer' => fn () => throw new ConnectionException('cURL error 28: Operation timed out'),
        ]);

        $service = app(ExpertSystemService::class);

        try {
            $service->infer([], 'req-timeout');
            $this->fail('Expected timeout ExpertSystemException.');
        } catch (ExpertSystemException $e) {
            $this->assertSame('EXPERT_SERVICE_TIMEOUT', $e->errorCode);
            $this->assertSame(504, $e->httpStatus);
        }
    }

    public function test_python_offline_is_handled_cleanly(): void
    {
        Http::fake([
            '*/infer' => fn () => throw new ConnectionException('cURL error 7: Failed to connect'),
        ]);

        $service = app(ExpertSystemService::class);

        try {
            $service->infer([], 'req-offline');
            $this->fail('Expected offline ExpertSystemException.');
        } catch (ExpertSystemException $e) {
            $this->assertSame('EXPERT_SERVICE_UNAVAILABLE', $e->errorCode);
            $this->assertSame(503, $e->httpStatus);
        }
    }

    public function test_live_end_to_end_http_integration_with_running_python_fastapi_service(): void
    {
        $this->seed(SimulationKnowledgeBaseSeeder::class);

        $service = app(ExpertSystemService::class);
        $health = $service->health();
        $this->assertSame('ok', $health['status'] ?? null);

        // Trigger R001 (G001=yes, G002=yes, G003=yes -> K001) on LIVE Python service!
        $result = $service->infer([
            'G001' => 'yes',
            'G002' => 'yes',
            'G003' => 'yes',
            'G006' => 'unknown',
        ], 'live-e2e-test-001');

        $this->assertTrue($result['matched']);
        $this->assertSame(['K001'], $result['damage_codes']);
        $this->assertSame('R001', $result['matched_rules'][0]['rule_code']);
    }
}
