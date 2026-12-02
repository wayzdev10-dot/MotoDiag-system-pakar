<?php

namespace App\Http\Requests\Reminder;

use App\Models\Reminder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $type = $this->input('reminder_type', Reminder::TYPE_DATE);

        return [
            'motorcycle_id' => ['required', 'integer', 'exists:motorcycles,id'],
            'title' => ['required', 'string', 'max:150'],
            'reminder_type' => ['required', Rule::in([Reminder::TYPE_DATE, Reminder::TYPE_KILOMETER, Reminder::TYPE_BOTH])],
            'target_date' => [
                in_array($type, [Reminder::TYPE_DATE, Reminder::TYPE_BOTH], true) ? 'required' : 'nullable',
                'date',
            ],
            'target_km' => [
                in_array($type, [Reminder::TYPE_KILOMETER, Reminder::TYPE_BOTH], true) ? 'required' : 'nullable',
                'integer',
                'min:1',
                'max:9999999',
            ],
            'lead_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'lead_km' => ['nullable', 'integer', 'min:0', 'max:50000'],
        ];
    }
}
