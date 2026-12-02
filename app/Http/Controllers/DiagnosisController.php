<?php

namespace App\Http\Controllers;

use App\Exceptions\ExpertSystemException;
use App\Http\Requests\Diagnosis\StoreDiagnosisRequest;
use App\Models\Diagnosis;
use App\Models\Motorcycle;
use App\Models\Symptom;
use App\Services\DiagnosisService;
use App\Services\HistoryService;
use App\Services\MotorcycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DiagnosisController extends Controller
{
    public function __construct(
        private readonly DiagnosisService $diagnosisService,
        private readonly HistoryService $historyService,
        private readonly MotorcycleService $motorcycleService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        [
            'motorcycles' => $motorcycles,
            'selectedMotorcycleId' => $selectedMotorcycleId,
        ] = $this->motorcycleService->resolveSelectionForUser(
            $user,
            $request->filled('motorcycle_id') ? $request->integer('motorcycle_id') : null
        );

        $query = Diagnosis::with(['motorcycle', 'results.damage', 'serviceRecords'])
            ->where('user_id', $user->id)
            ->latest('diagnosis_date')
            ->latest('id');

        if ($selectedMotorcycleId) {
            $query->where('motorcycle_id', $selectedMotorcycleId);
        }

        $diagnoses = $query->paginate(10)->withQueryString();

        return view('diagnoses.index', compact('diagnoses', 'motorcycles', 'selectedMotorcycleId'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $motorcycles = $user->motorcycles()->orderByDesc('is_active')->orderBy('brand')->get();
        $activeMotorcycle = $user->activeMotorcycle();

        $symptoms = Symptom::active()->orderBy('code')->get();

        return view('diagnoses.create', compact('motorcycles', 'activeMotorcycle', 'symptoms'));
    }

    public function store(StoreDiagnosisRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $motorcycle = Motorcycle::findOrFail($validated['motorcycle_id']);
        Gate::authorize('view', $motorcycle);

        try {
            $diagnosis = $this->diagnosisService->execute($request->user(), $motorcycle, $validated);
        } catch (ExpertSystemException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage().' (Jawaban Anda telah tersimpan dengan status gagal diproses, sistem tidak membuat hasil diagnosis palsu.)');
        }

        return redirect()
            ->route('diagnoses.show', $diagnosis)
            ->with('success', 'Proses diagnosis Forward Chaining selesai.');
    }

    public function show(Diagnosis $diagnosis): View
    {
        Gate::authorize('view', $diagnosis);

        $diagnosis->load(['motorcycle', 'details.symptom', 'results.damage', 'results.rule', 'serviceRecords']);
        $groupedResults = $this->diagnosisService->groupResultsByDamage($diagnosis);
        $safetyAlert = $this->diagnosisService->detectSafetyAlert($diagnosis);
        $relatedHistory = $this->historyService->findRelatedHistory($diagnosis);

        return view('diagnoses.show', compact('diagnosis', 'groupedResults', 'safetyAlert', 'relatedHistory'));
    }
}
