<?php

namespace App\Http\Controllers;

use App\Http\Requests\OilChange\StoreOilChangeRequest;
use App\Http\Requests\OilChange\UpdateOilChangeRequest;
use App\Models\Motorcycle;
use App\Models\OilChange;
use App\Services\MotorcycleService;
use App\Services\OilChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OilChangeController extends Controller
{
    public function __construct(
        private readonly OilChangeService $oilChangeService,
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
        $monitoring = $selectedMotorcycle
            ? $this->oilChangeService->getMonitoringSummary($selectedMotorcycle)
            : null;

        $oilChanges = OilChange::with(['motorcycle', 'odometerLog'])
            ->whereIn('motorcycle_id', $motorcycles->pluck('id'))
            ->when($selectedMotorcycleId, fn ($q) => $q->where('motorcycle_id', $selectedMotorcycleId))
            ->orderByDesc('change_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('oil-changes.index', compact('oilChanges', 'motorcycles', 'selectedMotorcycleId', 'selectedMotorcycle', 'monitoring'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $motorcycles = $user->motorcycles()->orderByDesc('is_active')->orderBy('brand')->get();
        $selectedMotorcycleId = $request->integer('motorcycle_id') ?: $user->activeMotorcycle()?->id;

        return view('oil-changes.create', compact('motorcycles', 'selectedMotorcycleId'));
    }

    public function store(StoreOilChangeRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $motorcycle = Motorcycle::findOrFail($validated['motorcycle_id']);
        Gate::authorize('view', $motorcycle);

        $this->oilChangeService->create(
            $request->user(),
            $motorcycle,
            $validated,
            $request->file('oil_photo'),
            $request->file('odometer_photo'),
            $request->file('receipt_photo')
        );

        return redirect()
            ->route('oil-changes.index', ['motorcycle_id' => $motorcycle->id])
            ->with('success', 'Catatan penggantian oli berhasil disimpan.');
    }

    public function edit(OilChange $oilChange): View
    {
        Gate::authorize('update', $oilChange);

        return view('oil-changes.edit', compact('oilChange'));
    }

    public function update(UpdateOilChangeRequest $request, OilChange $oilChange): RedirectResponse
    {
        Gate::authorize('update', $oilChange);

        $this->oilChangeService->update(
            $oilChange,
            $request->validated(),
            $request->file('oil_photo'),
            $request->file('receipt_photo')
        );

        return redirect()
            ->route('oil-changes.index', ['motorcycle_id' => $oilChange->motorcycle_id])
            ->with('success', 'Catatan penggantian oli berhasil diperbarui.');
    }

    public function destroy(OilChange $oilChange): RedirectResponse
    {
        Gate::authorize('delete', $oilChange);

        $motoId = $oilChange->motorcycle_id;
        $this->oilChangeService->delete($oilChange);

        return redirect()
            ->route('oil-changes.index', ['motorcycle_id' => $motoId])
            ->with('success', 'Catatan penggantian oli berhasil dihapus.');
    }
}
