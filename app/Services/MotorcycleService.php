<?php

namespace App\Services;

use App\Models\Motorcycle;
use App\Models\OdometerLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class MotorcycleService
{
    public function __construct(
        private readonly PrivateUploadService $uploadService
    ) {}

    public function create(User $user, array $data, ?UploadedFile $photo = null): Motorcycle
    {
        return DB::transaction(function () use ($user, $data, $photo): Motorcycle {
            $hasExisting = $user->motorcycles()->exists();
            $makeActive = (bool) ($data['is_active'] ?? ! $hasExisting);

            if ($makeActive) {
                $user->motorcycles()->update(['is_active' => false]);
            }

            $motorcycle = $user->motorcycles()->create([
                'brand' => $data['brand'],
                'model' => $data['model'],
                'year' => $data['year'] ?? null,
                'plate_no' => isset($data['plate_no']) ? strtoupper(trim((string) $data['plate_no'])) : null,
                'last_odometer_km' => (int) ($data['last_odometer_km'] ?? 0),
                'is_active' => $makeActive,
            ]);

            if ($photo !== null) {
                $path = $this->uploadService->storeForMotorcycle($photo, $user->id, $motorcycle->id, 'motorcycle');
                $motorcycle->update(['photo_path' => $path]);
            }

            if ($motorcycle->last_odometer_km > 0) {
                $motorcycle->odometerLogs()->create([
                    'reading_km' => $motorcycle->last_odometer_km,
                    'recorded_at' => now(),
                    'input_source' => OdometerLog::SOURCE_MANUAL,
                    'is_correction' => false,
                    'notes' => 'Kilometer awal saat pendaftaran motor',
                ]);
            }

            return $motorcycle->fresh();
        });
    }

    public function update(Motorcycle $motorcycle, array $data, ?UploadedFile $photo = null): Motorcycle
    {
        return DB::transaction(function () use ($motorcycle, $data, $photo): Motorcycle {
            $oldPhoto = $motorcycle->photo_path;
            $newPhotoPath = $oldPhoto;

            if ($photo !== null) {
                $newPhotoPath = $this->uploadService->storeForMotorcycle(
                    $photo,
                    $motorcycle->user_id,
                    $motorcycle->id,
                    'motorcycle'
                );
            }

            $motorcycle->update([
                'brand' => $data['brand'],
                'model' => $data['model'],
                'year' => $data['year'] ?? null,
                'plate_no' => isset($data['plate_no']) ? strtoupper(trim((string) $data['plate_no'])) : null,
                'last_odometer_km' => array_key_exists('last_odometer_km', $data)
                    ? (int) $data['last_odometer_km']
                    : $motorcycle->last_odometer_km,
                'photo_path' => $newPhotoPath,
            ]);

            if ($photo !== null && $oldPhoto && $oldPhoto !== $newPhotoPath) {
                $this->uploadService->delete($oldPhoto);
            }

            return $motorcycle->fresh();
        });
    }

    public function setActive(User $user, Motorcycle $motorcycle): Motorcycle
    {
        return DB::transaction(function () use ($user, $motorcycle): Motorcycle {
            $user->motorcycles()->update(['is_active' => false]);
            $motorcycle->update(['is_active' => true]);

            return $motorcycle->fresh();
        });
    }

    public function delete(Motorcycle $motorcycle): void
    {
        DB::transaction(function () use ($motorcycle): void {
            $wasActive = $motorcycle->is_active;
            $userId = $motorcycle->user_id;

            $motorcycle->update(['is_active' => false]);
            $motorcycle->delete();

            if ($wasActive) {
                $next = Motorcycle::where('user_id', $userId)->latest('id')->first();
                $next?->update(['is_active' => true]);
            }
        });
    }

    /**
     * Resolve authenticated user's motorcycle list and validated selected motorcycle (DRY helper).
     *
     * @return array{
     *   motorcycles: Collection<int, Motorcycle>,
     *   selectedMotorcycleId: int|null,
     *   selectedMotorcycle: Motorcycle|null
     * }
     */
    public function resolveSelectionForUser(User $user, ?int $requestedId = null, bool $defaultToActive = true): array
    {
        $motorcycles = $user->motorcycles()
            ->orderByDesc('is_active')
            ->orderBy('brand')
            ->get();

        $selectedMotorcycleId = $requestedId;

        if ($selectedMotorcycleId === null && $defaultToActive) {
            $selectedMotorcycleId = ($motorcycles->firstWhere('is_active', true) ?? $motorcycles->first())?->id;
        }

        if ($selectedMotorcycleId !== null && ! $motorcycles->contains('id', $selectedMotorcycleId)) {
            abort(403, 'Motor tidak ditemukan pada akun Anda.');
        }

        return [
            'motorcycles' => $motorcycles,
            'selectedMotorcycleId' => $selectedMotorcycleId,
            'selectedMotorcycle' => $selectedMotorcycleId !== null
                ? $motorcycles->firstWhere('id', $selectedMotorcycleId)
                : null,
        ];
    }
}
