<?php

namespace App\Http\Requests\KnowledgeBase;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSymptomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageKnowledgeBase() ?? false;
    }

    public function rules(): array
    {
        $symptomId = $this->route('symptom')?->id;

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('symptoms', 'code')->ignore($symptomId)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'question_text' => ['required', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'is_simulation' => ['nullable', 'boolean'],
        ];
    }
}
