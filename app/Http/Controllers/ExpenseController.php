<?php

namespace App\Http\Controllers;

use App\Services\ExpenseSummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly ExpenseSummaryService $expenseService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $motorcycles = $user->motorcycles()->orderByDesc('is_active')->orderBy('brand')->get();

        $selectedMotorcycleId = $request->filled('motorcycle_id')
            ? $request->integer('motorcycle_id')
            : null;
        $fromDate = $request->string('from')->toString() ?: null;
        $toDate = $request->string('to')->toString() ?: null;

        $summary = $this->expenseService->summarize($user, $selectedMotorcycleId, $fromDate, $toDate);

        return view('expenses.index', compact('summary', 'motorcycles', 'selectedMotorcycleId', 'fromDate', 'toDate'));
    }
}
