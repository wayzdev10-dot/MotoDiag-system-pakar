<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ExpenseSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseApiController extends Controller
{
    public function __construct(
        private readonly ExpenseSummaryService $expenseService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $selectedMotorcycleId = $request->filled('motorcycle_id')
            ? $request->integer('motorcycle_id')
            : null;
        $fromDate = $request->string('from')->toString() ?: null;
        $toDate = $request->string('to')->toString() ?: null;

        $summary = $this->expenseService->summarize($request->user(), $selectedMotorcycleId, $fromDate, $toDate);

        return response()->json(['data' => $summary]);
    }
}
