<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ExpertSystemException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Diagnosis\StoreDiagnosisRequest;
use App\Models\Diagnosis;
use App\Models\Motorcycle;
use App\Services\DiagnosisService;
use App\Services\HistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DiagnosisApiController extends Controller
{
    public function __construct(
        private readonly DiagnosisService $diagnosisService,
        private readonly HistoryService $historyService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Diagnosis::with(['motorcycle:id,brand,model,plate_no', 'results.damage:id,code,name,severity,system_category'])
            ->where('user_id', $request->user()->id)
            ->latest('diagnosis_date')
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

    public function store(StoreDiagnosisRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $motorcycle = Motorcycle::findOrFail($validated['motorcycle_id']);
        Gate::authorize('view', $motorcycle);

        try {
            $diagnosis = $this->diagnosisService->execute($request->user(), $motorcycle, $validated);
        } catch (ExpertSystemException $e) {
            return response()->json([
                'code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->httpStatus);
        }

        return response()->json([
            'data' => $this->formatDiagnosis($diagnosis),
        ], 201);
    }

    public function show(Diagnosis $diagnosis): JsonResponse
    {
        Gate::authorize('view', $diagnosis);

        $diagnosis->load(['motorcycle', 'details.symptom', 'results.damage', 'results.rule']);

        return response()->json([
            'data' => $this->formatDiagnosis($diagnosis),
        ]);
    }

    private function formatDiagnosis(Diagnosis $diagnosis): array
    {
        $grouped = $this->diagnosisService->groupResultsByDamage($diagnosis);
        $safetyAlert = $this->diagnosisService->detectSafetyAlert($diagnosis);
        $relatedHistory = $this->historyService->findRelatedHistory($diagnosis);

        return [
            'diagnosis_id' => $diagnosis->id,
            'motorcycle_id' => $diagnosis->motorcycle_id,
            'complaint' => $diagnosis->complaint,
            'km_at_diagnosis' => $diagnosis->km_at_diagnosis,
            'diagnosis_date' => $diagnosis->diagnosis_date?->toIso8601String(),
            'status' => $diagnosis->status,
            'safety_warning' => $safetyAlert,
            'results' => array_map(fn (array $item) => [
                'damage_code' => $item['damage_code'],
                'damage_name' => $item['damage_name'],
                'system_category' => $item['system_category'],
                'severity' => $item['severity'],
                'result_status' => $item['result_status'],
                'matched_rules' => array_column($item['matched_rules'], 'code'),
                'matched_symptoms' => array_column($item['matched_symptoms'], 'code'),
                'causes' => $item['causes'],
                'recommended_action' => $item['recommended_action'],
                'safety_warning' => $item['safety_warning'],
            ], $grouped),
            'related_history' => $relatedHistory,
            'disclaimer' => config('motordiag.disclaimer'),
        ];
    }
}
