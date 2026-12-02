<?php

namespace App\Http\Controllers;

use App\Models\Motorcycle;
use App\Models\OdometerLog;
use App\Models\OilChange;
use App\Models\ServiceRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    public function show(Request $request, string $type, int $id, string $field = 'photo'): StreamedResponse
    {
        $user = $request->user();
        $path = null;
        $ownerId = null;

        switch ($type) {
            case 'motorcycle':
                $model = Motorcycle::findOrFail($id);
                $ownerId = $model->user_id;
                $path = $model->photo_path;
                break;

            case 'odometer':
                $model = OdometerLog::with('motorcycle')->findOrFail($id);
                $ownerId = $model->motorcycle?->user_id;
                $path = $model->photo_path;
                break;

            case 'oil':
                $model = OilChange::with('motorcycle')->findOrFail($id);
                $ownerId = $model->motorcycle?->user_id;
                $path = $field === 'receipt' ? $model->receipt_path : $model->oil_photo_path;
                break;

            case 'service':
                $model = ServiceRecord::with('motorcycle')->findOrFail($id);
                $ownerId = $model->motorcycle?->user_id;
                $path = $model->proof_photo_path;
                break;

            default:
                abort(404);
        }

        if ($ownerId === null || $ownerId !== $user->id) {
            abort(403, 'Anda tidak memiliki izin mengakses berkas ini.');
        }

        $disk = config('motordiag.uploads.disk', 'local');
        if (! $path || str_contains($path, '..') || ! Storage::disk($disk)->exists($path)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        return Storage::disk($disk)->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
