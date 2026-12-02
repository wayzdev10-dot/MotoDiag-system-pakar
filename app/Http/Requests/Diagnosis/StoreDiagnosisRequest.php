<?php

namespace App\Http\Requests\Diagnosis;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'motorcycle_id' => ['required', 'integer', 'exists:motorcycles,id'],
            'complaint' => ['required', 'string', 'min:3', 'max:2000'],
            'km_at_diagnosis' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.symptom_code' => ['required', 'string', 'max:20', 'distinct'],
            'answers.*.answer' => ['required', Rule::in(['yes', 'no', 'unknown'])],
        ];
    }
}
