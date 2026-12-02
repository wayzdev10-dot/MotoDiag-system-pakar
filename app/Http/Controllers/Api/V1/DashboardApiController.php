<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $data = $this->dashboardService->build($request->user());

        return response()->json([
            'data' => [
                'active_motorcycle' => $data['active_motorcycle'],
                'motorcycles_count' => $data['motorcycles']->count(),
                'latest_odometer' => $data['latest_odometer'],
                'oil_monitoring' => $data['oil_monitoring'],
                'upcoming_reminders' => $data['upcoming_reminders'],
                'recent_diagnoses' => $data['recent_diagnoses'],
                'recent_services' => $data['recent_services'],
                'expense_summary' => [
                    'month_total' => $data['expense_summary']['month_total'],
                    'year_total' => $data['expense_summary']['year_total'],
                    'all_time_total' => $data['expense_summary']['all_time_total'],
                ],
            ],
        ]);
    }
}
