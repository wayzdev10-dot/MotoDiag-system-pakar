<?php

namespace App\Http\Requests\KnowledgeBase;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDamageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageKnowledgeBase() ?? false;
    }

    public function rules(): array
    {
        $damageId = $this->route('damage')?->id;

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('damages', 'code')->ignore($damageId)],
            'name' => ['required', 'string', 'max:150'],
            'system_category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:3000'],
            'causes' => ['nullable', 'string', 'max:3000'],
            'recommended_action' => ['nullable', 'string', 'max:3000'],
            'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'safety_warning' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'is_simulation' => ['nullable', 'boolean'],
        ];
    }
}
