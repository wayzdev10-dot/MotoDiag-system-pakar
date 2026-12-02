<?php

namespace App\Http\Requests\OilChange;

use Illuminate\Foundation\Http\FormRequest;

class StoreOilChangeRequest extends FormRequest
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
            'odometer_log_id' => ['nullable', 'integer', 'exists:odometer_logs,id'],
            'brand' => ['required', 'string', 'max:100'],
            'product_name' => ['nullable', 'string', 'max:150'],
            'viscosity' => ['nullable', 'string', 'max:30'],
            'volume_ml' => ['nullable', 'integer', 'min:100', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'change_date' => ['required', 'date'],
            'odometer_km' => ['required', 'integer', 'min:0', 'max:9999999'],
            'next_target_km' => ['nullable', 'integer', 'gt:odometer_km', 'max:9999999'],
            'next_target_date' => ['nullable', 'date', 'after_or_equal:change_date'],
            'oil_photo' => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
            'odometer_photo' => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
            'receipt_photo' => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
            'notes' => ['nullable', 'string', 'max:2000'],
            'create_reminder' => ['nullable', 'boolean'],
        ];
    }
}
