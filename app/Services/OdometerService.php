<?php

namespace App\Services;

use App\Exceptions\OdometerConflictException;
use App\Models\Motorcycle;
use App\Models\OdometerLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OdometerService
{
    public function __construct(
        private readonly PrivateUploadService $uploadService,
        private readonly ReminderService $reminderService
    ) {}

    public function record(User $user, Motorcycle $motorcycle, array $data, ?UploadedFile $photo = null): OdometerLog
    {
        if ($motorcycle->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki izin mencatat odometer pada motor ini.');
        }

        $readingKm = (int) $data['reading_km'];
        $recordedAt = ! empty($data['recorded_at']) ? Carbon::parse($data['recorded_at']) : now();
        $confirmLower = (bool) ($data['confirm_lower_reading'] ?? false);
        $notes = isset($data['notes']) ? trim((string) $data['notes']) : null;

        $latestLog = $motorcycle->odometerLogs()
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        $isBackdated = $latestLog !== null && $recordedAt->lt($latestLog->recorded_at);
        $currentKm = $latestLog ? (int) $latestLog->reading_km : (int) $motorcycle->last_odometer_km;
        $isCorrection = false;

        if (! $isBackdated && $readingKm < $currentKm) {
            if (! $confirmLower) {
                throw new OdometerConflictException(
                    "Kilometer yang dimasukkan ({$readingKm} km) lebih rendah dari pembacaan terakhir ({$currentKm} km). Aktifkan konfirmasi koreksi dan tuliskan alasan (misalnya salah input sebelumnya atau penggantian speedometer).",
                    $currentKm,
                    $readingKm
                );
            }

            if ($notes === null || $notes === '') {
                throw ValidationException::withMessages([
                    'notes' => 'Alasan koreksi wajib diisi saat menyimpan angka odometer yang lebih rendah dari pembacaan terakhir.',
                ]);
            }

            $isCorrection = true;
        }

        $inputSource = $photo !== null
            ? OdometerLog::SOURCE_PHOTO_CONFIRMED
            : ($data['input_source'] ?? OdometerLog::SOURCE_MANUAL);

        return DB::transaction(function () use ($user, $motorcycle, $readingKm, $recordedAt, $photo, $inputSource, $isCorrection, $notes, $isBackdated): OdometerLog {
            $photoPath = null;
            if ($photo !== null) {
                $photoPath = $this->uploadService->storeForMotorcycle($photo, $user->id, $motorcycle->id, 'odometer');
            }

            $log = $motorcycle->odometerLogs()->create([
                'reading_km' => $readingKm,
                'recorded_at' => $recordedAt,
                'photo_path' => $photoPath,
                'input_source' => $inputSource,
                'is_correction' => $isCorrection,
                'notes' => $notes,
            ]);

            if (! $isBackdated) {
                $motorcycle->update(['last_odometer_km' => $readingKm]);
            } else {
                // Keep motorcycle.last_odometer_km synced with chronologically latest reading
                $newest = $motorcycle->odometerLogs()
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id')
                    ->first();
                if ($newest) {
                    $motorcycle->update(['last_odometer_km' => $newest->reading_km]);
                }
            }

            $this->reminderService->syncForMotorcycle($motorcycle->fresh());

            return $log->fresh('motorcycle');
        });
    }
}
