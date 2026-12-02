<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reminder\StoreReminderRequest;
use App\Http\Requests\Reminder\UpdateReminderRequest;
use App\Models\Motorcycle;
use App\Models\Reminder;
use App\Services\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReminderApiController extends Controller
{
    public function __construct(
        private readonly ReminderService $reminderService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $motoIds = $request->user()->motorcycles()->pluck('id');
        $query = Reminder::with('motorcycle:id,brand,model,last_odometer_km')
            ->whereIn('motorcycle_id', $motoIds)
            ->orderByRaw("FIELD(status, 'overdue', 'due', 'upcoming', 'active', 'completed', 'dismissed')")
            ->orderBy('target_date');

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

    public function store(StoreReminderRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $motorcycle = Motorcycle::findOrFail($validated['motorcycle_id']);
        Gate::authorize('view', $motorcycle);

        $reminder = $this->reminderService->create($request->user(), $motorcycle, $validated);

        return response()->json([
            'message' => 'Pengingat berhasil dibuat.',
            'data' => $reminder,
        ], 201);
    }

    public function show(Reminder $reminder): JsonResponse
    {
        Gate::authorize('view', $reminder);

        return response()->json(['data' => $reminder->load('motorcycle')]);
    }

    public function update(UpdateReminderRequest $request, Reminder $reminder): JsonResponse
    {
        Gate::authorize('update', $reminder);

        $updated = $this->reminderService->update($reminder, $request->validated());

        return response()->json([
            'message' => 'Pengingat berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(Reminder $reminder): JsonResponse
    {
        Gate::authorize('delete', $reminder);

        $reminder->delete();

        return response()->json(['message' => 'Pengingat berhasil dihapus.']);
    }
}
