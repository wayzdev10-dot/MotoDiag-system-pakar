<?php

namespace App\Jobs;

use App\Services\ReminderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessDueReminders implements ShouldQueue
{
    use Queueable;

    public function handle(ReminderService $reminderService): void
    {
        $summary = $reminderService->processDueReminders();

        Log::info('Processed maintenance reminders', $summary);
    }
}
