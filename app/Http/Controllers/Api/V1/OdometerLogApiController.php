<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\OdometerConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Odometer\StoreOdometerLogRequest;
use App\Models\Motorcycle;
use App\Models\OdometerLog;
use App\Services\OdometerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OdometerLogApiController extends Controller
{
    public function __construct(
        private readonly OdometerService $odometerService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $motoIds = $request->user()->motorcycles()->pluck('id');
        $query = OdometerLog::with('motorcycle:id,brand,model')
            ->whereIn('motorcycle_id', $motoIds)
            ->orderByDesc('recorded_at')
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

    public function store(StoreOdometerLogRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $motorcycle = Motorcycle::findOrFail($validated['motorcycle_id']);
        Gate::authorize('view', $motorcycle);

        try {
            $log = $this->odometerService->record(
                $request->user(),
                $motorcycle,
                $validated,
                $request->file('photo')
            );
        } catch (OdometerConflictException $e) {
            return response()->json([
                'code' => 'ODOMETER_CONFLICT',
                'message' => $e->getMessage(),
                'current_odometer_km' => $e->currentOdometerKm,
                'submitted_km' => $e->submittedKm,
            ], 409);
        }

        return response()->json([
            'message' => 'Pembacaan odometer berhasil dicatat.',
            'data' => $log,
        ], 201);
    }
}
