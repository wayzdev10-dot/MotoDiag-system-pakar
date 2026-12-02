<?php

namespace App\Http\Requests\KnowledgeBase;

use App\Models\Rule as RuleModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageKnowledgeBase() ?? false;
    }

    public function rules(): array
    {
        $ruleId = $this->route('rule')?->id;

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('rules', 'code')->ignore($ruleId)],
            'name' => ['required', 'string', 'max:150'],
            'damage_id' => ['required', 'integer', 'exists:damages,id'],
            'priority' => ['nullable', 'integer', 'min:1', 'max:999'],
            'approval_status' => ['nullable', Rule::in([
                RuleModel::STATUS_DRAFT,
                RuleModel::STATUS_REVIEW,
                RuleModel::STATUS_APPROVED,
                RuleModel::STATUS_REJECTED,
            ])],
            'is_active' => ['nullable', 'boolean'],
            'expert_reference' => ['nullable', 'string', 'max:2000'],
            'is_simulation' => ['nullable', 'boolean'],
            'conditions' => ['required', 'array', 'min:1'],
            'conditions.*.symptom_id' => ['required', 'integer', 'exists:symptoms,id', 'distinct'],
            'conditions.*.expected_answer' => ['required', Rule::in(['yes', 'no'])],
        ];
    }
}
