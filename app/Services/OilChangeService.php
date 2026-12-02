<?php

namespace App\Services;

use App\Models\Motorcycle;
use App\Models\OdometerLog;
use App\Models\OilChange;
use App\Models\Reminder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class OilChangeService
{
    public function __construct(
        private readonly PrivateUploadService $uploadService
    ) {}

    public function create(
        User $user,
        Motorcycle $motorcycle,
        array $data,
        ?UploadedFile $oilPhoto = null,
        ?UploadedFile $odometerPhoto = null,
        ?UploadedFile $receiptPhoto = null
    ): OilChange {
        if ($motorcycle->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki izin mencatat penggantian oli pada motor ini.');
        }

        return DB::transaction(function () use ($user, $motorcycle, $data, $oilPhoto, $odometerPhoto, $receiptPhoto): OilChange {
            $odometerKm = (int) $data['odometer_km'];
            $odometerLogId = $data['odometer_log_id'] ?? null;

            // Create linked odometer log with optional odometer photo documentation
            if ($odometerLogId === null) {
                $odoPhotoPath = $odometerPhoto !== null
                    ? $this->uploadService->storeForMotorcycle($odometerPhoto, $user->id, $motorcycle->id, 'odometer')
                    : null;

                $odoLog = $motorcycle->odometerLogs()->create([
                    'reading_km' => $odometerKm,
                    'recorded_at' => Carbon::parse($data['change_date'])->setTimeFrom(now()),
                    'photo_path' => $odoPhotoPath,
                    'input_source' => $odoPhotoPath ? OdometerLog::SOURCE_PHOTO_CONFIRMED : OdometerLog::SOURCE_MANUAL,
                    'is_correction' => false,
                    'notes' => 'Tercatat saat penggantian oli ('.trim((string) $data['brand']).')',
                ]);

                $odometerLogId = $odoLog->id;
            }

            if ($odometerKm > $motorcycle->last_odometer_km) {
                $motorcycle->update(['last_odometer_km' => $odometerKm]);
            }

            $oilPhotoPath = $oilPhoto !== null
                ? $this->uploadService->storeForMotorcycle($oilPhoto, $user->id, $motorcycle->id, 'oil')
                : null;
            $receiptPath = $receiptPhoto !== null
                ? $this->uploadService->storeForMotorcycle($receiptPhoto, $user->id, $motorcycle->id, 'oil_receipt')
                : null;

            $oilChange = $motorcycle->oilChanges()->create([
                'odometer_log_id' => $odometerLogId,
                'brand' => trim((string) $data['brand']),
                'product_name' => isset($data['product_name']) ? trim((string) $data['product_name']) : null,
                'viscosity' => isset($data['viscosity']) ? trim((string) $data['viscosity']) : null,
                'volume_ml' => isset($data['volume_ml']) && $data['volume_ml'] !== '' ? (int) $data['volume_ml'] : null,
                'price' => (float) $data['price'],
                'change_date' => $data['change_date'],
                'odometer_km' => $odometerKm,
                'next_target_km' => isset($data['next_target_km']) && $data['next_target_km'] !== '' ? (int) $data['next_target_km'] : null,
                'next_target_date' => ! empty($data['next_target_date']) ? $data['next_target_date'] : null,
                'oil_photo_path' => $oilPhotoPath,
                'receipt_path' => $receiptPath,
                'notes' => $data['notes'] ?? null,
            ]);

            // Auto-create linked reminder if user requested AND at least one target is provided (TC-OIL-02)
            $createReminder = (bool) ($data['create_reminder'] ?? true);
            $hasTargetKm = $oilChange->next_target_km !== null;
            $hasTargetDate = $oilChange->next_target_date !== null;

            if ($createReminder && ($hasTargetKm || $hasTargetDate)) {
                $reminderType = ($hasTargetKm && $hasTargetDate)
                    ? Reminder::TYPE_BOTH
                    : ($hasTargetKm ? Reminder::TYPE_KILOMETER : Reminder::TYPE_DATE);

                $motorcycle->reminders()->create([
                    'oil_change_id' => $oilChange->id,
                    'title' => 'Penggantian Oli Berikutnya ('.$oilChange->brand.')',
                    'reminder_type' => $reminderType,
                    'target_km' => $oilChange->next_target_km,
                    'target_date' => $oilChange->next_target_date,
                    'lead_km' => $hasTargetKm ? 300 : null,
                    'lead_days' => $hasTargetDate ? 7 : null,
                    'status' => Reminder::STATUS_ACTIVE,
                ]);
            }

            return $oilChange->fresh(['motorcycle', 'odometerLog', 'reminders']);
        });
    }

    public function update(
        OilChange $oilChange,
        array $data,
        ?UploadedFile $oilPhoto = null,
        ?UploadedFile $receiptPhoto = null
    ): OilChange {
        $motorcycle = $oilChange->motorcycle;

        return DB::transaction(function () use ($oilChange, $motorcycle, $data, $oilPhoto, $receiptPhoto): OilChange {
            $oldOilPhoto = $oilChange->oil_photo_path;
            $oldReceipt = $oilChange->receipt_path;

            $newOilPhoto = $oilPhoto !== null
                ? $this->uploadService->storeForMotorcycle($oilPhoto, $motorcycle->user_id, $motorcycle->id, 'oil')
                : $oldOilPhoto;
            $newReceipt = $receiptPhoto !== null
                ? $this->uploadService->storeForMotorcycle($receiptPhoto, $motorcycle->user_id, $motorcycle->id, 'oil_receipt')
                : $oldReceipt;

            $oilChange->update([
                'brand' => trim((string) $data['brand']),
                'product_name' => isset($data['product_name']) ? trim((string) $data['product_name']) : null,
                'viscosity' => isset($data['viscosity']) ? trim((string) $data['viscosity']) : null,
                'volume_ml' => isset($data['volume_ml']) && $data['volume_ml'] !== '' ? (int) $data['volume_ml'] : null,
                'price' => (float) $data['price'],
                'change_date' => $data['change_date'],
                'odometer_km' => (int) $data['odometer_km'],
                'next_target_km' => isset($data['next_target_km']) && $data['next_target_km'] !== '' ? (int) $data['next_target_km'] : null,
                'next_target_date' => ! empty($data['next_target_date']) ? $data['next_target_date'] : null,
                'oil_photo_path' => $newOilPhoto,
                'receipt_path' => $newReceipt,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($oilPhoto !== null && $oldOilPhoto && $oldOilPhoto !== $newOilPhoto) {
                $this->uploadService->delete($oldOilPhoto);
            }
            if ($receiptPhoto !== null && $oldReceipt && $oldReceipt !== $newReceipt) {
                $this->uploadService->delete($oldReceipt);
            }

            return $oilChange->fresh(['motorcycle', 'odometerLog']);
        });
    }

    public function delete(OilChange $oilChange): void
    {
        $oilPhoto = $oilChange->oil_photo_path;
        $receipt = $oilChange->receipt_path;
        $oilChange->delete();
        $this->uploadService->delete($oilPhoto);
        $this->uploadService->delete($receipt);
    }

    /**
     * Real oil monitoring computation from persisted database records.
     */
    public function getMonitoringSummary(Motorcycle $motorcycle): ?array
    {
        $latest = $motorcycle->oilChanges()
            ->with('odometerLog')
            ->orderByDesc('change_date')
            ->orderByDesc('id')
            ->first();

        if (! $latest) {
            return null;
        }

        $currentKm = (int) $motorcycle->last_odometer_km;
        $replacedKm = (int) $latest->odometer_km;
        $usedKm = $latest->distanceUsed($currentKm);
        $remainingKm = $latest->remainingKm($currentKm);
        $targetKm = $latest->next_target_km;

        $intervalKm = ($targetKm !== null && $targetKm > $replacedKm) ? ($targetKm - $replacedKm) : null;
        $usagePercent = $intervalKm !== null
            ? (int) min(100, max(0, round(($usedKm / $intervalKm) * 100)))
            : null;

        $remainingDays = $latest->next_target_date
            ? (int) now()->startOfDay()->diffInDays($latest->next_target_date->startOfDay(), false)
            : null;

        $status = 'normal';
        if (($remainingKm !== null && $remainingKm <= 0) || ($remainingDays !== null && $remainingDays <= 0)) {
            $status = 'due';
        } elseif (($remainingKm !== null && $remainingKm <= 300) || ($remainingDays !== null && $remainingDays <= 7)) {
            $status = 'upcoming';
        }

        return [
            'oil_change' => $latest,
            'brand' => $latest->brand,
            'product_name' => $latest->product_name,
            'viscosity' => $latest->viscosity,
            'change_date' => $latest->change_date,
            'replaced_at_km' => $replacedKm,
            'current_km' => $currentKm,
            'distance_used_km' => $usedKm,
            'next_target_km' => $targetKm,
            'remaining_km' => $remainingKm,
            'next_target_date' => $latest->next_target_date,
            'remaining_days' => $remainingDays,
            'usage_percent' => $usagePercent,
            'status' => $status,
        ];
    }
}
