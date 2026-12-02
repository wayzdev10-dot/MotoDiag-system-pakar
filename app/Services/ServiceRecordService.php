<?php

namespace App\Services;

use App\Models\Diagnosis;
use App\Models\Motorcycle;
use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceRecordService
{
    public function __construct(
        private readonly PrivateUploadService $uploadService
    ) {}

    public function create(User $user, Motorcycle $motorcycle, array $data, ?UploadedFile $proofPhoto = null): ServiceRecord
    {
        if ($motorcycle->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki izin mencatat servis pada motor ini.');
        }

        if (! empty($data['diagnosis_id'])) {
            $diag = Diagnosis::findOrFail($data['diagnosis_id']);
            if ($diag->user_id !== $user->id || $diag->motorcycle_id !== $motorcycle->id) {
                throw ValidationException::withMessages([
                    'diagnosis_id' => 'Sesi diagnosis tidak sesuai dengan motor atau akun Anda.',
                ]);
            }
        }

        return DB::transaction(function () use ($user, $motorcycle, $data, $proofPhoto): ServiceRecord {
            $photoPath = null;
            if ($proofPhoto !== null) {
                $photoPath = $this->uploadService->storeForMotorcycle($proofPhoto, $user->id, $motorcycle->id, 'service');
            }

            $record = $motorcycle->serviceRecords()->create([
                'diagnosis_id' => $data['diagnosis_id'] ?? null,
                'damage_id' => $data['damage_id'] ?? null,
                'service_type' => trim((string) $data['service_type']),
                'component_name' => isset($data['component_name']) ? trim((string) $data['component_name']) : null,
                'description' => $data['description'] ?? null,
                'service_date' => $data['service_date'],
                'odometer_km' => isset($data['odometer_km']) && $data['odometer_km'] !== '' ? (int) $data['odometer_km'] : null,
                'cost' => (float) ($data['cost'] ?? 0),
                'status' => $data['status'] ?? ServiceRecord::STATUS_COMPLETED,
                'verification_status' => $data['verification_status'] ?? ServiceRecord::VERIFICATION_UNVERIFIED,
                'proof_photo_path' => $photoPath,
            ]);

            if ($record->odometer_km !== null && $record->odometer_km > $motorcycle->last_odometer_km) {
                $motorcycle->update(['last_odometer_km' => $record->odometer_km]);
            }

            return $record->fresh(['motorcycle', 'diagnosis', 'damage']);
        });
    }

    public function update(ServiceRecord $record, array $data, ?UploadedFile $proofPhoto = null): ServiceRecord
    {
        $motorcycle = $record->motorcycle;

        if (! empty($data['diagnosis_id'])) {
            $diag = Diagnosis::findOrFail($data['diagnosis_id']);
            if ($diag->motorcycle_id !== $record->motorcycle_id) {
                throw ValidationException::withMessages([
                    'diagnosis_id' => 'Sesi diagnosis tidak cocok dengan motor pada catatan servis ini.',
                ]);
            }
        }

        return DB::transaction(function () use ($record, $motorcycle, $data, $proofPhoto): ServiceRecord {
            $oldPhoto = $record->proof_photo_path;
            $newPhoto = $oldPhoto;

            if ($proofPhoto !== null) {
                $newPhoto = $this->uploadService->storeForMotorcycle(
                    $proofPhoto,
                    $motorcycle->user_id,
                    $motorcycle->id,
                    'service'
                );
            }

            $record->update([
                'diagnosis_id' => $data['diagnosis_id'] ?? null,
                'damage_id' => $data['damage_id'] ?? null,
                'service_type' => trim((string) $data['service_type']),
                'component_name' => isset($data['component_name']) ? trim((string) $data['component_name']) : null,
                'description' => $data['description'] ?? null,
                'service_date' => $data['service_date'],
                'odometer_km' => isset($data['odometer_km']) && $data['odometer_km'] !== '' ? (int) $data['odometer_km'] : null,
                'cost' => (float) ($data['cost'] ?? 0),
                'status' => $data['status'] ?? $record->status,
                'verification_status' => $data['verification_status'] ?? $record->verification_status,
                'proof_photo_path' => $newPhoto,
            ]);

            if ($proofPhoto !== null && $oldPhoto && $oldPhoto !== $newPhoto) {
                $this->uploadService->delete($oldPhoto);
            }

            if ($record->odometer_km !== null && $record->odometer_km > $motorcycle->last_odometer_km) {
                $motorcycle->update(['last_odometer_km' => $record->odometer_km]);
            }

            return $record->fresh(['motorcycle', 'diagnosis', 'damage']);
        });
    }

    public function delete(ServiceRecord $record): void
    {
        $photo = $record->proof_photo_path;
        $record->delete();
        $this->uploadService->delete($photo);
    }
}
