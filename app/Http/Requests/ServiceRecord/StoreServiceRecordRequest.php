<?php

namespace App\Http\Requests\ServiceRecord;

use App\Models\ServiceRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $maxKb = (int) config('motordiag.uploads.max_size_kb', 5120);
        $mimes = implode(',', config('motordiag.uploads.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp']));

        return [
            'motorcycle_id' => ['required', 'integer', 'exists:motorcycles,id'],
            'diagnosis_id' => ['nullable', 'integer', 'exists:diagnoses,id'],
            'damage_id' => ['nullable', 'integer', 'exists:damages,id'],
            'service_type' => ['required', 'string', 'max:100'],
            'component_name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'service_date' => ['required', 'date'],
            'odometer_km' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'cost' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'status' => ['required', Rule::in([
                ServiceRecord::STATUS_PLANNED,
                ServiceRecord::STATUS_IN_PROGRESS,
                ServiceRecord::STATUS_COMPLETED,
                ServiceRecord::STATUS_CANCELLED,
            ])],
            'verification_status' => ['nullable', Rule::in([
                ServiceRecord::VERIFICATION_UNVERIFIED,
                ServiceRecord::VERIFICATION_MECHANIC_CONFIRMED,
            ])],
            'proof_photo' => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
        ];
    }
}
