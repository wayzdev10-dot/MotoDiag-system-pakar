<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRecord\StoreServiceRecordRequest;
use App\Http\Requests\ServiceRecord\UpdateServiceRecordRequest;
use App\Models\Motorcycle;
use App\Models\ServiceRecord;
use App\Services\ServiceRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ServiceRecordApiController extends Controller
{
    public function __construct(
        private readonly ServiceRecordService $serviceRecordService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $motoIds = $request->user()->motorcycles()->pluck('id');
        $query = ServiceRecord::with(['motorcycle:id,brand,model', 'damage:id,code,name'])
            ->whereIn('motorcycle_id', $motoIds)
            ->latest('service_date')
            ->latest('id');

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

        $items = $motorcycle->serviceRecords()
            ->with(['damage:id,code,name'])
            ->latest('service_date')
            ->latest('id')
            ->paginate(15);

        return response()->json([
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
        ]);
    }

    public function store(StoreServiceRecordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $motorcycle = Motorcycle::findOrFail($validated['motorcycle_id']);
        Gate::authorize('view', $motorcycle);

        $record = $this->serviceRecordService->create(
            $request->user(),
            $motorcycle,
            $validated,
            $request->file('proof_photo')
        );

        return response()->json([
            'message' => 'Catatan servis berhasil disimpan.',
            'data' => $record,
        ], 201);
    }

    public function show(ServiceRecord $serviceRecord): JsonResponse
    {
        Gate::authorize('view', $serviceRecord);

        return response()->json([
            'data' => $serviceRecord->load(['motorcycle', 'diagnosis', 'damage']),
        ]);
    }

    public function update(UpdateServiceRecordRequest $request, ServiceRecord $serviceRecord): JsonResponse
    {
        Gate::authorize('update', $serviceRecord);

        $updated = $this->serviceRecordService->update(
            $serviceRecord,
            $request->validated(),
            $request->file('proof_photo')
        );

        return response()->json([
            'message' => 'Catatan servis berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(ServiceRecord $serviceRecord): JsonResponse
    {
        Gate::authorize('delete', $serviceRecord);

        $this->serviceRecordService->delete($serviceRecord);

        return response()->json([
            'message' => 'Catatan servis berhasil dihapus.',
        ]);
    }
}
