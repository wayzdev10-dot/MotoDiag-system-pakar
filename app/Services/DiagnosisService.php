<?php

namespace App\Services;

use App\Exceptions\ExpertSystemException;
use App\Models\Damage;
use App\Models\Diagnosis;
use App\Models\DiagnosisResult;
use App\Models\Motorcycle;
use App\Models\Symptom;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiagnosisService
{
    public function __construct(
        private readonly ExpertSystemService $expertSystemService
    ) {}

    /**
     * Persist diagnosis session and answers, invoke Python Forward Chaining,
     * and persist verified results inside database transactions.
     *
     * @param  array{complaint: string, km_at_diagnosis?: int|null, answers: array<int, array{symptom_code: string, answer: string}>}  $payload
     */
    public function execute(User $user, Motorcycle $motorcycle, array $payload): Diagnosis
    {
        if ($motorcycle->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki izin mendiagnosis motor ini.');
        }

        $rawAnswers = $payload['answers'] ?? [];
        $codes = collect($rawAnswers)
            ->pluck('symptom_code')
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->unique()
            ->values();

        $symptomsByCode = Symptom::whereIn('code', $codes)->get()->keyBy(fn (Symptom $s) => strtoupper($s->code));

        $answersToSave = [];
        $answersMap = [];
        foreach ($rawAnswers as $row) {
            $code = strtoupper(trim((string) $row['symptom_code']));
            $answer = strtolower(trim((string) $row['answer']));

            /** @var Symptom|null $symptom */
            $symptom = $symptomsByCode->get($code);
            if (! $symptom) {
                throw ValidationException::withMessages([
                    'answers' => "Kode gejala tidak dikenal: {$code}",
                ]);
            }

            $answersToSave[$symptom->id] = $answer;
            $answersMap[$code] = $answer;
        }

        // Transaction 1: Persist diagnosis session & answers before calling Python
        /** @var Diagnosis $diagnosis */
        $diagnosis = DB::transaction(function () use ($user, $motorcycle, $payload, $answersToSave): Diagnosis {
            $diag = Diagnosis::create([
                'motorcycle_id' => $motorcycle->id,
                'user_id' => $user->id,
                'complaint' => trim((string) $payload['complaint']),
                'diagnosis_date' => now(),
                'km_at_diagnosis' => $payload['km_at_diagnosis'] ?? $motorcycle->last_odometer_km,
                'status' => Diagnosis::STATUS_SUBMITTED,
            ]);

            foreach ($answersToSave as $symptomId => $answer) {
                $diag->details()->create([
                    'symptom_id' => $symptomId,
                    'answer' => $answer,
                ]);
            }

            return $diag;
        });

        // Call Python Expert System Service
        try {
            $inference = $this->expertSystemService->infer($answersMap, 'diag-'.$diagnosis->id);
        } catch (ExpertSystemException $e) {
            $diagnosis->update(['status' => Diagnosis::STATUS_FAILED]);
            throw $e;
        }

        // Transaction 2: Persist verified matched rules & finalize status
        return DB::transaction(function () use ($diagnosis, $inference): Diagnosis {
            $matchedRules = $inference['matched_rules'];

            if (count($matchedRules) === 0) {
                $diagnosis->update(['status' => Diagnosis::STATUS_NO_MATCH]);

                return $diagnosis->fresh(['motorcycle', 'details.symptom', 'results.damage', 'results.rule']);
            }

            $requiresUrgentReferral = false;
            foreach ($matchedRules as $index => $match) {
                /** @var Damage $damage */
                $damage = $match['damage'];
                $isHighRisk = $damage->isHighSafetyRisk();
                if ($isHighRisk) {
                    $requiresUrgentReferral = true;
                }

                $diagnosis->results()->create([
                    'damage_id' => $damage->id,
                    'rule_id' => $match['rule']->id,
                    'result_rank' => $index + 1,
                    'evidence_summary' => [
                        'rule_code' => $match['rule_code'],
                        'damage_code' => $match['damage_code'],
                        'matched_symptoms' => $match['matched_symptoms'],
                        'matched_conditions' => $match['matched_conditions'],
                        'explanation' => $match['explanation'],
                    ],
                    'result_status' => $isHighRisk
                        ? DiagnosisResult::STATUS_REFER_TO_MECHANIC
                        : DiagnosisResult::STATUS_POSSIBLE,
                ]);
            }

            $diagnosis->update([
                'status' => $requiresUrgentReferral
                    ? Diagnosis::STATUS_REFERRED
                    : Diagnosis::STATUS_COMPLETED,
            ]);

            return $diagnosis->fresh(['motorcycle', 'details.symptom', 'results.damage', 'results.rule']);
        });
    }

    /**
     * Group multiple matched rules by damage while keeping all matched rule & symptom evidence intact.
     *
     * @return array<int, array<string, mixed>>
     */
    public function groupResultsByDamage(Diagnosis $diagnosis): array
    {
        $diagnosis->loadMissing(['results.damage', 'results.rule', 'details.symptom']);

        $symptomMap = $diagnosis->details->keyBy(fn ($d) => strtoupper((string) $d->symptom?->code));
        $grouped = [];

        foreach ($diagnosis->results->sortBy('result_rank') as $result) {
            $damage = $result->damage;
            if (! $damage) {
                continue;
            }

            $damageId = $damage->id;
            $evidence = is_array($result->evidence_summary) ? $result->evidence_summary : [];
            $ruleCode = $evidence['rule_code'] ?? $result->rule?->code ?? '-';
            $matchedSymptomCodes = $evidence['matched_symptoms'] ?? [];

            if (! isset($grouped[$damageId])) {
                $grouped[$damageId] = [
                    'damage' => $damage,
                    'damage_id' => $damage->id,
                    'damage_code' => $damage->code,
                    'damage_name' => $damage->name,
                    'system_category' => $damage->system_category,
                    'severity' => $damage->severity,
                    'description' => $damage->description,
                    'causes' => $damage->causes,
                    'recommended_action' => $damage->recommended_action,
                    'safety_warning' => $damage->safety_warning ?: ($damage->isHighSafetyRisk() ? config('motordiag.high_risk_warning') : null),
                    'is_high_risk' => $damage->isHighSafetyRisk(),
                    'is_simulation' => (bool) $damage->is_simulation,
                    'result_status' => $result->result_status,
                    'matched_rules' => [],
                    'matched_symptoms' => [],
                    'explanations' => [],
                ];
            }

            if ($result->result_status === DiagnosisResult::STATUS_REFER_TO_MECHANIC) {
                $grouped[$damageId]['result_status'] = DiagnosisResult::STATUS_REFER_TO_MECHANIC;
            }

            $grouped[$damageId]['matched_rules'][] = [
                'code' => $ruleCode,
                'name' => $result->rule?->name ?? $ruleCode,
                'explanation' => $evidence['explanation'] ?? '',
            ];

            if (! empty($evidence['explanation'])) {
                $grouped[$damageId]['explanations'][] = $evidence['explanation'];
            }

            foreach ($matchedSymptomCodes as $symCode) {
                $upper = strtoupper((string) $symCode);
                if (! isset($grouped[$damageId]['matched_symptoms'][$upper])) {
                    $detail = $symptomMap->get($upper);
                    $grouped[$damageId]['matched_symptoms'][$upper] = [
                        'code' => $upper,
                        'name' => $detail?->symptom?->name ?? $upper,
                        'answer' => $detail?->answer ?? 'yes',
                    ];
                }
            }
        }

        return array_values(array_map(function (array $item) {
            $item['matched_symptoms'] = array_values($item['matched_symptoms']);

            return $item;
        }, $grouped));
    }

    /**
     * Evaluate safety-critical alerts from matched damages or high-risk complaint keywords (BR-014).
     */
    public function detectSafetyAlert(Diagnosis $diagnosis): ?string
    {
        $diagnosis->loadMissing(['results.damage']);

        foreach ($diagnosis->results as $result) {
            if ($result->damage?->isHighSafetyRisk()) {
                return $result->damage->safety_warning ?: config('motordiag.high_risk_warning');
            }
        }

        $complaintLower = strtolower((string) $diagnosis->complaint);
        $urgentKeywords = ['rem blong', 'rem tidak', 'pengereman', 'abs', 'bocor bensin', 'kebocoran bahan bakar', 'overheat', 'setang macet'];
        foreach ($urgentKeywords as $kw) {
            if (str_contains($complaintLower, $kw)) {
                return config('motordiag.high_risk_warning');
            }
        }

        return null;
    }
}
