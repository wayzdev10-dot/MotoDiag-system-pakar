<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrivateUploadService
{
    public function storeForMotorcycle(UploadedFile $file, int $userId, int $motorcycleId, string $category): string
    {
        $disk = config('motordiag.uploads.disk', 'local');
        $base = trim((string) config('motordiag.uploads.base_path', 'uploads'), '/');
        $safeCategory = preg_replace('/[^a-z0-9_-]/i', '', $category) ?: 'general';
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $allowed = config('motordiag.uploads.allowed_mimes', ['jpg', 'jpeg', 'png', 'webp']);

        if (! in_array($extension, $allowed, true)) {
            $extension = 'jpg';
        }

        $filename = Str::uuid()->toString().'.'.$extension;
        $directory = "{$base}/user_{$userId}/motorcycle_{$motorcycleId}/{$safeCategory}";

        return $file->storeAs($directory, $filename, ['disk' => $disk]);
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        $disk = config('motordiag.uploads.disk', 'local');
        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }
}
