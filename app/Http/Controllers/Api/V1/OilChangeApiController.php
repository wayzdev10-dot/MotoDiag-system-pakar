<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\OilChange\StoreOilChangeRequest;
use App\Http\Requests\OilChange\UpdateOilChangeRequest;
use App\Models\Motorcycle;
use App\Models\OilChange;
use App\Services\OilChangeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OilChangeApiController extends Controller
{
    public function __construct(
        private readonly OilChangeService $oilChangeService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $motoIds = $request->user()->motorcycles()->pluck('id');
        $query = OilChange::with(['motorcycle:id,brand,model,last_odometer_km', 'odometerLog'])
            ->whereIn('motorcycle_id', $motoIds)
            ->orderByDesc('change_date')
            ->orderByDesc('id');

        if ($request->filled('motorcycle_id')) {
            $moto = Motorcycle::findOrFail($request->integer('motorcycle_id'));
            Gate::authorize('view', $moto);
            $query->where('motorcycle_id', $moto->id);
        }

        $items = $query->paginate(15);

        return response()->json([
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
        ]);
    }

    public function byMotorcycle(Motorcycle $motorcycle): JsonResponse
    {
        Gate::authorize('view', $motorcycle);

        $items = $motorcycle->oilChanges()
            ->with('odometerLog')
            ->orderByDesc('change_date')
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json([
            'monitoring' => $this->oilChangeService->getMonitoringSummary($motorcycle),
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
        ]);
    }

    public function store(StoreOilChangeRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $motorcycle = Motorcycle::findOrFail($validated['motorcycle_id']);
        Gate::authorize('view', $motorcycle);

        $oil = $this->oilChangeService->create(
            $request->user(),
            $motorcycle,
            $validated,
            $request->file('oil_photo'),
            $request->file('odometer_photo'),
            $request->file('receipt_photo')
        );

        return response()->json([
            'message' => 'Penggantian oli berhasil dicatat.',
            'data' => $oil,
        ], 201);
    }

    public function show(OilChange $oilChange): JsonResponse
    {
        Gate::authorize('view', $oilChange);

        return response()->json([
            'data' => $oilChange->load(['motorcycle', 'odometerLog', 'reminders']),
        ]);
    }

    public function update(UpdateOilChangeRequest $request, OilChange $oilChange): JsonResponse
    {
        Gate::authorize('update', $oilChange);

        $updated = $this->oilChangeService->update(
            $oilChange,
            $request->validated(),
            $request->file('oil_photo'),
            $request->file('receipt_photo')
        );

        return response()->json([
            'message' => 'Catatan oli berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(OilChange $oilChange): JsonResponse
    {
        Gate::authorize('delete', $oilChange);

        $this->oilChangeService->delete($oilChange);

        return response()->json([
            'message' => 'Catatan oli berhasil dihapus.',
        ]);
    }
}
