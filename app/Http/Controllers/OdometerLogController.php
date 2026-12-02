<?php

namespace App\Http\Controllers;

use App\Exceptions\OdometerConflictException;
use App\Http\Requests\Odometer\StoreOdometerLogRequest;
use App\Models\Motorcycle;
use App\Models\OdometerLog;
use App\Services\MotorcycleService;
use App\Services\OdometerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OdometerLogController extends Controller
{
    public function __construct(
        private readonly OdometerService $odometerService,
        private readonly MotorcycleService $motorcycleService
    ) {}

    public function index(Request $request): View
    {
        [
            'motorcycles' => $motorcycles,
            'selectedMotorcycleId' => $selectedMotorcycleId,
            'selectedMotorcycle' => $selectedMotorcycle,
        ] = $this->motorcycleService->resolveSelectionForUser(
            $request->user(),
            $request->filled('motorcycle_id') ? $request->integer('motorcycle_id') : null
        );

        $logs = OdometerLog::with('motorcycle')
            ->whereIn('motorcycle_id', $motorcycles->pluck('id'))
            ->when($selectedMotorcycleId, fn ($q) => $q->where('motorcycle_id', $selectedMotorcycleId))
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('odometer-logs.index', compact('logs', 'motorcycles', 'selectedMotorcycleId', 'selectedMotorcycle'));
    }

    public function store(StoreOdometerLogRequest $request): RedirectResponse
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
            return back()
                ->withInput()
                ->withErrors(['reading_km' => $e->getMessage()])
                ->with('odometer_conflict', true);
        }

        return redirect()
            ->route('odometer-logs.index', ['motorcycle_id' => $motorcycle->id])
            ->with('success', 'Pembacaan odometer '.number_format($log->reading_km, 0, ',', '.').' km berhasil dicatat.');
    }
}
