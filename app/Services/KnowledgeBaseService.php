<?php

namespace App\Services;

use App\Models\Damage;
use App\Models\Rule;
use App\Models\Symptom;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KnowledgeBaseService
{
    public function createSymptom(array $data): Symptom
    {
        return Symptom::create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'question_text' => trim($data['question_text']),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'is_simulation' => (bool) ($data['is_simulation'] ?? false),
        ]);
    }

    public function updateSymptom(Symptom $symptom, array $data): Symptom
    {
        $symptom->update([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'question_text' => trim($data['question_text']),
            'is_active' => (bool) ($data['is_active'] ?? $symptom->is_active),
        ]);

        return $symptom->fresh();
    }

    public function deleteSymptom(Symptom $symptom): void
    {
        if ($symptom->ruleDetails()->exists() || $symptom->diagnosisDetails()->exists()) {
            throw ValidationException::withMessages([
                'symptom' => "Gejala {$symptom->code} tidak dapat dihapus karena masih digunakan pada rule atau riwayat diagnosis. Nonaktifkan gejala sebagai gantinya.",
            ]);
        }

        $symptom->delete();
    }

    public function createDamage(array $data): Damage
    {
        return Damage::create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'system_category' => trim($data['system_category']),
            'description' => $data['description'] ?? null,
            'causes' => $data['causes'] ?? null,
            'recommended_action' => $data['recommended_action'] ?? null,
            'severity' => $data['severity'],
            'safety_warning' => $data['safety_warning'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'is_simulation' => (bool) ($data['is_simulation'] ?? false),
        ]);
    }

    public function updateDamage(Damage $damage, array $data): Damage
    {
        $damage->update([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'system_category' => trim($data['system_category']),
            'description' => $data['description'] ?? null,
            'causes' => $data['causes'] ?? null,
            'recommended_action' => $data['recommended_action'] ?? null,
            'severity' => $data['severity'],
            'safety_warning' => $data['safety_warning'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? $damage->is_active),
        ]);

        return $damage->fresh();
    }

    public function deleteDamage(Damage $damage): void
    {
        if ($damage->rules()->exists() || $damage->diagnosisResults()->exists()) {
            throw ValidationException::withMessages([
                'damage' => "Kerusakan {$damage->code} tidak dapat dihapus karena masih terhubung dengan rule atau hasil diagnosis. Nonaktifkan sebagai gantinya.",
            ]);
        }

        $damage->delete();
    }

    public function createRule(array $data): Rule
    {
        $this->assertValidConditions($data['conditions'] ?? []);

        return DB::transaction(function () use ($data): Rule {
            $approvalStatus = $data['approval_status'] ?? Rule::STATUS_DRAFT;
            $isActive = (bool) ($data['is_active'] ?? false);

            if ($isActive && $approvalStatus !== Rule::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'is_active' => 'Rule hanya dapat diaktifkan setelah berstatus approved (divalidasi pakar).',
                ]);
            }

            if ($approvalStatus === Rule::STATUS_APPROVED && empty(trim((string) ($data['expert_reference'] ?? '')))) {
                throw ValidationException::withMessages([
                    'expert_reference' => 'Referensi/sumber pakar wajib diisi untuk menyetujui rule.',
                ]);
            }

            $rule = Rule::create([
                'damage_id' => $data['damage_id'],
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
                'logic_operator' => 'AND',
                'priority' => (int) ($data['priority'] ?? 100),
                'approval_status' => $approvalStatus,
                'is_active' => $isActive,
                'expert_reference' => $data['expert_reference'] ?? null,
                'approved_at' => $approvalStatus === Rule::STATUS_APPROVED ? now() : null,
                'is_simulation' => (bool) ($data['is_simulation'] ?? false),
            ]);

            foreach ($data['conditions'] as $cond) {
                $rule->ruleDetails()->create([
                    'symptom_id' => (int) $cond['symptom_id'],
                    'expected_answer' => $cond['expected_answer'],
                ]);
            }

            return $rule->load(['damage', 'ruleDetails.symptom']);
        });
    }

    public function updateRule(Rule $rule, array $data): Rule
    {
        $this->assertValidConditions($data['conditions'] ?? []);

        return DB::transaction(function () use ($rule, $data): Rule {
            $approvalStatus = $data['approval_status'] ?? $rule->approval_status;
            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $rule->is_active;

            if ($approvalStatus !== Rule::STATUS_APPROVED) {
                if ($isActive) {
                    throw ValidationException::withMessages([
                        'is_active' => 'Rule yang belum berstatus approved tidak boleh diaktifkan.',
                    ]);
                }
            }

            $rule->update([
                'damage_id' => $data['damage_id'],
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
                'priority' => (int) ($data['priority'] ?? $rule->priority),
                'approval_status' => $approvalStatus,
                'is_active' => $isActive,
                'expert_reference' => $data['expert_reference'] ?? $rule->expert_reference,
                'approved_at' => $approvalStatus === Rule::STATUS_APPROVED
                    ? ($rule->approved_at ?? now())
                    : null,
            ]);

            $rule->ruleDetails()->delete();
            foreach ($data['conditions'] as $cond) {
                $rule->ruleDetails()->create([
                    'symptom_id' => (int) $cond['symptom_id'],
                    'expected_answer' => $cond['expected_answer'],
                ]);
            }

            return $rule->fresh(['damage', 'ruleDetails.symptom']);
        });
    }

    public function updateRuleApproval(Rule $rule, string $status, ?string $expertReference = null): Rule
    {
        if ($status === Rule::STATUS_APPROVED) {
            $ref = trim((string) ($expertReference ?? $rule->expert_reference ?? ''));
            if ($ref === '') {
                throw ValidationException::withMessages([
                    'expert_reference' => 'Referensi pakar wajib dicantumkan sebelum menyetujui rule.',
                ]);
            }
            if (! $rule->ruleDetails()->exists()) {
                throw ValidationException::withMessages([
                    'conditions' => 'Rule harus memiliki minimal satu kondisi gejala sebelum disetujui.',
                ]);
            }

            $rule->update([
                'approval_status' => Rule::STATUS_APPROVED,
                'expert_reference' => $ref,
                'approved_at' => now(),
            ]);
        } else {
            $rule->update([
                'approval_status' => $status,
                'is_active' => false,
                'approved_at' => null,
                'expert_reference' => $expertReference !== null ? $expertReference : $rule->expert_reference,
            ]);
        }

        return $rule->fresh(['damage', 'ruleDetails.symptom']);
    }

    public function toggleRuleActive(Rule $rule, bool $active): Rule
    {
        if ($active) {
            if ($rule->approval_status !== Rule::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'is_active' => 'Rule tidak dapat diaktifkan sebelum disetujui (approved) oleh pakar.',
                ]);
            }
            if (! $rule->ruleDetails()->exists()) {
                throw ValidationException::withMessages([
                    'is_active' => 'Rule tanpa kondisi gejala tidak dapat diaktifkan.',
                ]);
            }
            if (! $rule->damage || ! $rule->damage->is_active) {
                throw ValidationException::withMessages([
                    'is_active' => 'Kerusakan tujuan pada rule ini sedang nonaktif.',
                ]);
            }
        }

        $rule->update(['is_active' => $active]);

        return $rule->fresh();
    }

    public function deleteRule(Rule $rule): void
    {
        if ($rule->diagnosisResults()->exists()) {
            throw ValidationException::withMessages([
                'rule' => "Rule {$rule->code} tidak dapat dihapus karena sudah tercatat pada hasil diagnosis. Nonaktifkan rule sebagai gantinya.",
            ]);
        }

        $rule->delete();
    }

    private function assertValidConditions(array $conditions): void
    {
        if (count($conditions) === 0) {
            throw ValidationException::withMessages([
                'conditions' => 'Rule wajib memiliki minimal satu kondisi gejala.',
            ]);
        }

        $symptomIds = array_map(fn ($c) => (int) ($c['symptom_id'] ?? 0), $conditions);
        if (count($symptomIds) !== count(array_unique($symptomIds))) {
            throw ValidationException::withMessages([
                'conditions' => 'Gejala yang sama tidak boleh diduplikasi dalam satu rule.',
            ]);
        }
    }
}
