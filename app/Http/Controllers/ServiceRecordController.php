<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServiceRecord\StoreServiceRecordRequest;
use App\Http\Requests\ServiceRecord\UpdateServiceRecordRequest;
use App\Models\Damage;
use App\Models\Diagnosis;
use App\Models\Motorcycle;
use App\Models\ServiceRecord;
use App\Services\MotorcycleService;
use App\Services\ServiceRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ServiceRecordController extends Controller
{
    public function __construct(
        private readonly ServiceRecordService $serviceRecordService,
        private readonly MotorcycleService $motorcycleService
    ) {}

    public function index(Request $request): View
    {
        [
            'motorcycles' => $motorcycles,
            'selectedMotorcycleId' => $selectedMotorcycleId,
        ] = $this->motorcycleService->resolveSelectionForUser(
            $request->user(),
            $request->filled('motorcycle_id') ? $request->integer('motorcycle_id') : null
        );

        $query = ServiceRecord::with(['motorcycle', 'diagnosis', 'damage'])
            ->whereIn('motorcycle_id', $motorcycles->pluck('id'))
            ->latest('service_date')
            ->latest('id');

        if ($selectedMotorcycleId) {
            $query->where('motorcycle_id', $selectedMotorcycleId);
        }

        $records = $query->paginate(12)->withQueryString();

        return view('service-records.index', compact('records', 'motorcycles', 'selectedMotorcycleId'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $motorcycles = $user->motorcycles()->orderByDesc('is_active')->orderBy('brand')->get();
        $activeMotorcycle = $user->activeMotorcycle();
        $diagnoses = Diagnosis::where('user_id', $user->id)->latest('diagnosis_date')->take(30)->get();
        $damages = Damage::active()->orderBy('code')->get();

        $prefillDiagnosisId = $request->integer('diagnosis_id') ?: null;
        $prefillDamageId = $request->integer('damage_id') ?: null;
        $prefillMotorcycleId = $request->integer('motorcycle_id') ?: $activeMotorcycle?->id;

        return view('service-records.create', compact(
            'motorcycles',
            'diagnoses',
            'damages',
            'prefillDiagnosisId',
            'prefillDamageId',
            'prefillMotorcycleId'
        ));
    }

    public function store(StoreServiceRecordRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $motorcycle = Motorcycle::findOrFail($validated['motorcycle_id']);
        Gate::authorize('view', $motorcycle);

        $this->serviceRecordService->create(
            $request->user(),
            $motorcycle,
            $validated,
            $request->file('proof_photo')
        );

        return redirect()
            ->route('service-records.index', ['motorcycle_id' => $motorcycle->id])
            ->with('success', 'Catatan servis & perbaikan berhasil disimpan.');
    }

    public function edit(Request $request, ServiceRecord $serviceRecord): View
    {
        Gate::authorize('update', $serviceRecord);

        $user = $request->user();
        $diagnoses = Diagnosis::where('user_id', $user->id)
            ->where('motorcycle_id', $serviceRecord->motorcycle_id)
            ->latest('diagnosis_date')
            ->get();
        $damages = Damage::active()->orderBy('code')->get();

        return view('service-records.edit', compact('serviceRecord', 'diagnoses', 'damages'));
    }

    public function update(UpdateServiceRecordRequest $request, ServiceRecord $serviceRecord): RedirectResponse
    {
        Gate::authorize('update', $serviceRecord);

        $this->serviceRecordService->update(
            $serviceRecord,
            $request->validated(),
            $request->file('proof_photo')
        );

        return redirect()
            ->route('service-records.index', ['motorcycle_id' => $serviceRecord->motorcycle_id])
            ->with('success', 'Catatan servis berhasil diperbarui.');
    }

    public function destroy(ServiceRecord $serviceRecord): RedirectResponse
    {
        Gate::authorize('delete', $serviceRecord);

        $motoId = $serviceRecord->motorcycle_id;
        $this->serviceRecordService->delete($serviceRecord);

        return redirect()
            ->route('service-records.index', ['motorcycle_id' => $motoId])
            ->with('success', 'Catatan servis berhasil dihapus.');
    }
}
