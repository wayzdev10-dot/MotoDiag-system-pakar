<?php

namespace App\Http\Requests\Reminder;

use App\Models\Reminder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'reminder_type' => ['sometimes', 'required', Rule::in([Reminder::TYPE_DATE, Reminder::TYPE_KILOMETER, Reminder::TYPE_BOTH])],
            'target_date' => ['nullable', 'date'],
            'target_km' => ['nullable', 'integer', 'min:1', 'max:9999999'],
            'lead_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'lead_km' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'status' => ['sometimes', Rule::in([
                Reminder::STATUS_ACTIVE,
                Reminder::STATUS_UPCOMING,
                Reminder::STATUS_DUE,
                Reminder::STATUS_OVERDUE,
                Reminder::STATUS_COMPLETED,
                Reminder::STATUS_DISMISSED,
            ])],
        ];
    }
}
