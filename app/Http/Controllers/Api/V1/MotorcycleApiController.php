<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Motorcycle\StoreMotorcycleRequest;
use App\Http\Requests\Motorcycle\UpdateMotorcycleRequest;
use App\Models\Motorcycle;
use App\Services\HistoryService;
use App\Services\MotorcycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MotorcycleApiController extends Controller
{
    public function __construct(
        private readonly MotorcycleService $motorcycleService,
        private readonly HistoryService $historyService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $motorcycles = $request->user()
            ->motorcycles()
            ->orderByDesc('is_active')
            ->latest('id')
            ->paginate(15);

        return response()->json([
            'data' => $motorcycles->items(),
            'meta' => [
                'current_page' => $motorcycles->currentPage(),
                'last_page' => $motorcycles->lastPage(),
                'total' => $motorcycles->total(),
            ],
        ]);
    }

    public function store(StoreMotorcycleRequest $request): JsonResponse
    {
        $motorcycle = $this->motorcycleService->create(
            $request->user(),
            $request->validated(),
            $request->file('photo')
        );

        return response()->json([
            'message' => 'Motor berhasil ditambahkan.',
            'data' => $motorcycle,
        ], 201);
    }

    public function show(Motorcycle $motorcycle): JsonResponse
    {
        Gate::authorize('view', $motorcycle);

        return response()->json([
            'data' => $motorcycle->loadCount(['diagnoses', 'serviceRecords', 'oilChanges', 'odometerLogs', 'reminders']),
        ]);
    }

    public function update(UpdateMotorcycleRequest $request, Motorcycle $motorcycle): JsonResponse
    {
        Gate::authorize('update', $motorcycle);

        $updated = $this->motorcycleService->update(
            $motorcycle,
            $request->validated(),
            $request->file('photo')
        );

        return response()->json([
            'message' => 'Data motor berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function activate(Request $request, Motorcycle $motorcycle): JsonResponse
    {
        Gate::authorize('activate', $motorcycle);

        $updated = $this->motorcycleService->setActive($request->user(), $motorcycle);

        return response()->json([
            'message' => 'Motor aktif berhasil diubah.',
            'data' => $updated,
        ]);
    }

    public function history(Motorcycle $motorcycle): JsonResponse
    {
        Gate::authorize('view', $motorcycle);

        return response()->json([
            'data' => $this->historyService->getMotorcycleHistory($motorcycle),
        ]);
    }

    public function destroy(Motorcycle $motorcycle): JsonResponse
    {
        Gate::authorize('delete', $motorcycle);

        $this->motorcycleService->delete($motorcycle);

        return response()->json([
            'message' => 'Motor berhasil dihapus.',
        ]);
    }
}
