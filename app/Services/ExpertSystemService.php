<?php

namespace App\Services;

use App\Clients\PythonExpertClient;
use App\Exceptions\ExpertSystemException;
use App\Models\Rule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ExpertSystemService
{
    public function __construct(
        private readonly PythonExpertClient $client
    ) {}

    /**
     * Load approved+active rules from MySQL, call Python Forward Chaining engine,
     * and verify response referential integrity before returning structured results.
     *
     * @param  array<string, string>  $answersBySymptomCode  Map of symptom_code => yes|no|unknown
     * @return array{
     *   request_id: string,
     *   matched: bool,
     *   explanation: string,
     *   matched_rules: array<int, array<string, mixed>>,
     *   damage_codes: array<int, string>,
     *   rules_index: Collection<string, Rule>
     * }
     */
    public function infer(array $answersBySymptomCode, ?string $requestId = null): array
    {
        $requestId ??= 'diag-'.Str::uuid()->toString();

        /** @var Collection<int, Rule> $activeRules */
        $activeRules = Rule::inferable()
            ->with(['damage', 'ruleDetails.symptom'])
            ->orderBy('priority')
            ->orderBy('code')
            ->get();

        $rulesPayload = [];
        $rulesIndex = collect();

        foreach ($activeRules as $rule) {
            $conditions = [];
            foreach ($rule->ruleDetails as $detail) {
                if (! $detail->symptom || ! $detail->symptom->is_active) {
                    continue;
                }
                $conditions[] = [
                    'symptom_code' => strtoupper($detail->symptom->code),
                    'expected_answer' => $detail->expected_answer,
                ];
            }

            if (count($conditions) === 0 || ! $rule->damage) {
                continue;
            }

            $ruleCode = strtoupper($rule->code);
            $rulesIndex->put($ruleCode, $rule);

            $rulesPayload[] = [
                'rule_code' => $ruleCode,
                'damage_code' => strtoupper($rule->damage->code),
                'priority' => (int) $rule->priority,
                'is_active' => true,
                'approval_status' => $rule->approval_status,
                'conditions' => $conditions,
            ];
        }

        $normalizedAnswers = [];
        foreach ($answersBySymptomCode as $code => $answer) {
            $normalizedAnswers[strtoupper(trim((string) $code))] = strtolower(trim((string) $answer));
        }

        $response = $this->client->infer($requestId, $normalizedAnswers, $rulesPayload);

        // Integrity verification (TC-ES-09 / ES-UT-10): reject unknown/tampered rule or damage codes
        $verifiedMatches = [];
        $verifiedDamageCodes = [];

        foreach ($response['matched_rules'] as $item) {
            $returnedRuleCode = strtoupper((string) ($item['rule_code'] ?? ''));
            $returnedDamageCode = strtoupper((string) ($item['damage_code'] ?? ''));

            /** @var Rule|null $knownRule */
            $knownRule = $rulesIndex->get($returnedRuleCode);
            if (! $knownRule || strtoupper((string) $knownRule->damage?->code) !== $returnedDamageCode) {
                Log::error('Expert system integrity violation: unknown or mismatched rule/damage code', [
                    'request_id' => $requestId,
                    'returned_rule_code' => $returnedRuleCode,
                    'returned_damage_code' => $returnedDamageCode,
                ]);

                throw new ExpertSystemException(
                    'Hasil inferensi ditolak karena kode aturan/kerusakan tidak sesuai dengan knowledge base yang dikirim.',
                    'EXPERT_INTEGRITY_ERROR',
                    502
                );
            }

            $verifiedMatches[] = [
                'rule' => $knownRule,
                'damage' => $knownRule->damage,
                'rule_code' => $returnedRuleCode,
                'damage_code' => $returnedDamageCode,
                'matched_symptoms' => $item['matched_symptoms'] ?? [],
                'matched_conditions' => $item['matched_conditions'] ?? [],
                'explanation' => (string) ($item['explanation'] ?? ''),
            ];

            if (! in_array($returnedDamageCode, $verifiedDamageCodes, true)) {
                $verifiedDamageCodes[] = $returnedDamageCode;
            }
        }

        return [
            'request_id' => $requestId,
            'matched' => count($verifiedMatches) > 0,
            'explanation' => (string) ($response['explanation'] ?? ''),
            'matched_rules' => $verifiedMatches,
            'damage_codes' => $verifiedDamageCodes,
            'rules_index' => $rulesIndex,
        ];
    }

    public function health(): array
    {
        return $this->client->health();
    }
}
