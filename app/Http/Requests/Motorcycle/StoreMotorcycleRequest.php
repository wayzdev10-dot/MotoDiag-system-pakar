<?php

namespace App\Http\Requests\Motorcycle;

use Illuminate\Foundation\Http\FormRequest;

class StoreMotorcycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $maxKb = (int) config('motordiag.uploads.max_size_kb', 5120);
        $mimes = implode(',', config('motordiag.uploads.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp']));
        $maxYear = (int) date('Y') + 1;

        return [
            'brand' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1950', "max:{$maxYear}"],
            'plate_no' => ['nullable', 'string', 'max:20'],
            'last_odometer_km' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'photo' => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
