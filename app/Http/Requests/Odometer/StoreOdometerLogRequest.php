<?php

namespace App\Http\Requests\Odometer;

use App\Models\OdometerLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOdometerLogRequest extends FormRequest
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
            'reading_km' => ['required', 'integer', 'min:0', 'max:9999999'],
            'recorded_at' => ['nullable', 'date'],
            'input_source' => ['nullable', Rule::in([OdometerLog::SOURCE_MANUAL, OdometerLog::SOURCE_PHOTO_CONFIRMED])],
            'confirm_lower_reading' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
        ];
    }
}
