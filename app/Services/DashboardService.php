<?php

namespace App\Services;

use App\Models\Reminder;
use App\Models\User;

class DashboardService
{
    public function __construct(
        private readonly OilChangeService $oilChangeService,
        private readonly ReminderService $reminderService,
        private readonly ExpenseSummaryService $expenseSummaryService
    ) {}

    public function build(User $user): array
    {
        $motorcycles = $user->motorcycles()
            ->orderByDesc('is_active')
            ->orderBy('brand')
            ->get();

        $activeMotorcycle = $motorcycles->firstWhere('is_active', true) ?? $motorcycles->first();

        if (! $activeMotorcycle) {
            return [
                'motorcycles' => $motorcycles,
                'active_motorcycle' => null,
                'latest_odometer' => null,
                'oil_monitoring' => null,
                'upcoming_reminders' => collect(),
                'recent_diagnoses' => collect(),
                'recent_services' => collect(),
                'expense_summary' => [
                    'month_total' => 0.0,
                    'year_total' => 0.0,
                    'all_time_total' => 0.0,
                    'oil_total' => 0.0,
                    'service_total' => 0.0,
                ],
            ];
        }

        $this->reminderService->syncForMotorcycle($activeMotorcycle);

        $latestOdometer = $activeMotorcycle->odometerLogs()
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        $oilMonitoring = $this->oilChangeService->getMonitoringSummary($activeMotorcycle);

        $upcomingReminders = $activeMotorcycle->reminders()
            ->whereNotIn('status', [Reminder::STATUS_COMPLETED, Reminder::STATUS_DISMISSED])
            ->orderByRaw("FIELD(status, 'overdue', 'due', 'upcoming', 'active')")
            ->orderBy('target_date')
            ->take(5)
            ->get();

        $recentDiagnoses = $activeMotorcycle->diagnoses()
            ->with(['results.damage:id,code,name,severity'])
            ->latest('diagnosis_date')
            ->latest('id')
            ->take(5)
            ->get();

        $recentServices = $activeMotorcycle->serviceRecords()
            ->with(['damage:id,code,name'])
            ->latest('service_date')
            ->latest('id')
            ->take(5)
            ->get();

        $expenseSummary = $this->expenseSummaryService->summarize($user, $activeMotorcycle->id);

        return [
            'motorcycles' => $motorcycles,
            'active_motorcycle' => $activeMotorcycle,
            'latest_odometer' => $latestOdometer,
            'oil_monitoring' => $oilMonitoring,
            'upcoming_reminders' => $upcomingReminders,
            'recent_diagnoses' => $recentDiagnoses,
            'recent_services' => $recentServices,
            'expense_summary' => $expenseSummary,
        ];
    }
}
