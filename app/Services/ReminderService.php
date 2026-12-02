<?php

namespace App\Services;

use App\Models\Motorcycle;
use App\Models\Reminder;
use App\Models\User;
use Carbon\Carbon;

class ReminderService
{
    private const URGENCY_RANK = [
        Reminder::STATUS_ACTIVE => 0,
        Reminder::STATUS_UPCOMING => 1,
        Reminder::STATUS_DUE => 2,
        Reminder::STATUS_OVERDUE => 3,
    ];

    public function create(User $user, Motorcycle $motorcycle, array $data): Reminder
    {
        if ($motorcycle->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki izin membuat pengingat pada motor ini.');
        }

        $reminder = $motorcycle->reminders()->create([
            'oil_change_id' => $data['oil_change_id'] ?? null,
            'service_record_id' => $data['service_record_id'] ?? null,
            'title' => trim((string) $data['title']),
            'reminder_type' => $data['reminder_type'],
            'target_km' => isset($data['target_km']) && $data['target_km'] !== '' ? (int) $data['target_km'] : null,
            'target_date' => ! empty($data['target_date']) ? $data['target_date'] : null,
            'lead_km' => isset($data['lead_km']) && $data['lead_km'] !== '' ? (int) $data['lead_km'] : null,
            'lead_days' => isset($data['lead_days']) && $data['lead_days'] !== '' ? (int) $data['lead_days'] : null,
            'status' => Reminder::STATUS_ACTIVE,
        ]);

        $reminder->setRelation('motorcycle', $motorcycle);
        $evaluated = $this->evaluateStatus($reminder);
        if ($evaluated !== $reminder->status) {
            $reminder->update(['status' => $evaluated]);
        }

        return $reminder->fresh('motorcycle');
    }

    public function update(Reminder $reminder, array $data): Reminder
    {
        $status = $data['status'] ?? $reminder->status;

        $reminder->update([
            'title' => array_key_exists('title', $data) ? trim((string) $data['title']) : $reminder->title,
            'reminder_type' => $data['reminder_type'] ?? $reminder->reminder_type,
            'target_km' => array_key_exists('target_km', $data)
                ? ($data['target_km'] !== null && $data['target_km'] !== '' ? (int) $data['target_km'] : null)
                : $reminder->target_km,
            'target_date' => array_key_exists('target_date', $data)
                ? (! empty($data['target_date']) ? $data['target_date'] : null)
                : $reminder->target_date,
            'lead_km' => array_key_exists('lead_km', $data)
                ? ($data['lead_km'] !== null && $data['lead_km'] !== '' ? (int) $data['lead_km'] : null)
                : $reminder->lead_km,
            'lead_days' => array_key_exists('lead_days', $data)
                ? ($data['lead_days'] !== null && $data['lead_days'] !== '' ? (int) $data['lead_days'] : null)
                : $reminder->lead_days,
            'status' => $status,
        ]);

        if (! in_array($reminder->status, [Reminder::STATUS_COMPLETED, Reminder::STATUS_DISMISSED], true)) {
            $reminder->load('motorcycle');
            $evaluated = $this->evaluateStatus($reminder);
            if ($evaluated !== $reminder->status) {
                $reminder->update(['status' => $evaluated]);
            }
        }

        return $reminder->fresh('motorcycle');
    }

    public function markCompleted(Reminder $reminder): Reminder
    {
        $reminder->update(['status' => Reminder::STATUS_COMPLETED]);

        return $reminder->fresh();
    }

    public function markDismissed(Reminder $reminder): Reminder
    {
        $reminder->update(['status' => Reminder::STATUS_DISMISSED]);

        return $reminder->fresh();
    }

    /**
     * Evaluate reminder status against date and/or motorcycle odometer.
     * BR-011: For type 'both', whichever threshold is reached first triggers the higher urgency status.
     */
    public function evaluateStatus(Reminder $reminder, ?Carbon $asOf = null): string
    {
        if (in_array($reminder->status, [Reminder::STATUS_COMPLETED, Reminder::STATUS_DISMISSED], true)) {
            return $reminder->status;
        }

        $today = ($asOf ? $asOf->copy() : now())->startOfDay();
        $candidates = [Reminder::STATUS_ACTIVE];

        // Date evaluation
        if (in_array($reminder->reminder_type, [Reminder::TYPE_DATE, Reminder::TYPE_BOTH], true) && $reminder->target_date !== null) {
            $targetDate = $reminder->target_date->copy()->startOfDay();
            $leadDays = $reminder->lead_days ?? 7;

            if ($today->gt($targetDate)) {
                $candidates[] = Reminder::STATUS_OVERDUE;
            } elseif ($today->equalTo($targetDate)) {
                $candidates[] = Reminder::STATUS_DUE;
            } elseif ($today->gte($targetDate->copy()->subDays($leadDays))) {
                $candidates[] = Reminder::STATUS_UPCOMING;
            }
        }

        // Kilometer evaluation
        if (in_array($reminder->reminder_type, [Reminder::TYPE_KILOMETER, Reminder::TYPE_BOTH], true) && $reminder->target_km !== null) {
            $currentKm = (int) ($reminder->motorcycle?->last_odometer_km ?? 0);
            $targetKm = (int) $reminder->target_km;
            $leadKm = $reminder->lead_km ?? 300;

            if ($currentKm > $targetKm) {
                $candidates[] = Reminder::STATUS_OVERDUE;
            } elseif ($currentKm === $targetKm) {
                $candidates[] = Reminder::STATUS_DUE;
            } elseif ($currentKm >= max(0, $targetKm - $leadKm)) {
                $candidates[] = Reminder::STATUS_UPCOMING;
            }
        }

        $highest = Reminder::STATUS_ACTIVE;
        foreach ($candidates as $status) {
            if ((self::URGENCY_RANK[$status] ?? 0) > (self::URGENCY_RANK[$highest] ?? 0)) {
                $highest = $status;
            }
        }

        return $highest;
    }

    /**
     * Scheduled check across all non-terminal reminders without creating duplicates.
     *
     * @return array{evaluated: int, updated: int, notified: int}
     */
    public function processDueReminders(?Carbon $asOf = null): array
    {
        $now = $asOf ? $asOf->copy() : now();
        $evaluated = 0;
        $updated = 0;
        $notified = 0;

        Reminder::with('motorcycle')
            ->whereNotIn('status', [Reminder::STATUS_COMPLETED, Reminder::STATUS_DISMISSED])
            ->chunkById(200, function ($reminders) use ($now, &$evaluated, &$updated, &$notified): void {
                foreach ($reminders as $reminder) {
                    if (! $reminder->motorcycle) {
                        continue;
                    }

                    $evaluated++;
                    $newStatus = $this->evaluateStatus($reminder, $now);
                    $attributes = [];

                    if ($newStatus !== $reminder->status) {
                        $attributes['status'] = $newStatus;
                        $updated++;
                    }

                    $shouldNotify = in_array($newStatus, [Reminder::STATUS_UPCOMING, Reminder::STATUS_DUE, Reminder::STATUS_OVERDUE], true);
                    $alreadyNotifiedRecently = $reminder->last_notified_at !== null
                        && $reminder->last_notified_at->copy()->addHours(24)->gt($now);

                    if ($shouldNotify && ! $alreadyNotifiedRecently) {
                        $attributes['last_notified_at'] = $now;
                        $notified++;
                    }

                    if (! empty($attributes)) {
                        $reminder->update($attributes);
                    }
                }
            });

        return [
            'evaluated' => $evaluated,
            'updated' => $updated,
            'notified' => $notified,
        ];
    }

    public function syncForMotorcycle(Motorcycle $motorcycle): void
    {
        $reminders = $motorcycle->reminders()
            ->whereNotIn('status', [Reminder::STATUS_COMPLETED, Reminder::STATUS_DISMISSED])
            ->get();

        foreach ($reminders as $reminder) {
            $reminder->setRelation('motorcycle', $motorcycle);
            $newStatus = $this->evaluateStatus($reminder);
            if ($newStatus !== $reminder->status) {
                $reminder->update(['status' => $newStatus]);
            }
        }
    }
}
