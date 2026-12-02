<?php

namespace App\Http\Controllers;

use App\Http\Requests\Motorcycle\StoreMotorcycleRequest;
use App\Http\Requests\Motorcycle\UpdateMotorcycleRequest;
use App\Models\Motorcycle;
use App\Services\MotorcycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MotorcycleController extends Controller
{
    public function __construct(
        private readonly MotorcycleService $motorcycleService
    ) {}

    public function index(Request $request): View
    {
        $motorcycles = $request->user()
            ->motorcycles()
            ->withCount(['diagnoses', 'serviceRecords', 'oilChanges', 'odometerLogs'])
            ->orderByDesc('is_active')
            ->latest('id')
            ->get();

        return view('motorcycles.index', compact('motorcycles'));
    }

    public function create(): View
    {
        return view('motorcycles.create');
    }

    public function store(StoreMotorcycleRequest $request): RedirectResponse
    {
        $motorcycle = $this->motorcycleService->create(
            $request->user(),
            $request->validated(),
            $request->file('photo')
        );

        return redirect()
            ->route('motorcycles.show', $motorcycle)
            ->with('success', "Motor {$motorcycle->display_name} berhasil ditambahkan ke garasi.");
    }

    public function show(Motorcycle $motorcycle): View
    {
        Gate::authorize('view', $motorcycle);

        $motorcycle->loadCount(['diagnoses', 'serviceRecords', 'oilChanges', 'odometerLogs', 'reminders']);
        $latestOil = $motorcycle->oilChanges()->latest('change_date')->latest('id')->first();
        $recentOdometer = $motorcycle->odometerLogs()->latest('recorded_at')->latest('id')->take(5)->get();
        $recentDiagnoses = $motorcycle->diagnoses()->latest('diagnosis_date')->take(5)->get();

        return view('motorcycles.show', compact('motorcycle', 'latestOil', 'recentOdometer', 'recentDiagnoses'));
    }

    public function edit(Motorcycle $motorcycle): View
    {
        Gate::authorize('update', $motorcycle);

        return view('motorcycles.edit', compact('motorcycle'));
    }

    public function update(UpdateMotorcycleRequest $request, Motorcycle $motorcycle): RedirectResponse
    {
        Gate::authorize('update', $motorcycle);

        $this->motorcycleService->update(
            $motorcycle,
            $request->validated(),
            $request->file('photo')
        );

        return redirect()
            ->route('motorcycles.show', $motorcycle)
            ->with('success', 'Data motor berhasil diperbarui.');
    }

    public function activate(Request $request, Motorcycle $motorcycle): RedirectResponse
    {
        Gate::authorize('activate', $motorcycle);

        $this->motorcycleService->setActive($request->user(), $motorcycle);

        return back()->with('success', "{$motorcycle->display_name} ditetapkan sebagai motor aktif.");
    }

    public function destroy(Motorcycle $motorcycle): RedirectResponse
    {
        Gate::authorize('delete', $motorcycle);

        $name = $motorcycle->display_name;
        $this->motorcycleService->delete($motorcycle);

        return redirect()
            ->route('motorcycles.index')
            ->with('success', "Motor {$name} berhasil dihapus dari daftar aktif.");
    }
}
