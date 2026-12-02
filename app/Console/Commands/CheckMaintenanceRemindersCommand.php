<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class CheckMaintenanceRemindersCommand extends Command
{
    protected $signature = 'reminders:check';

    protected $description = 'Evaluasi status pengingat perawatan motor berdasarkan tanggal dan kilometer tanpa duplikasi.';

    public function handle(ReminderService $reminderService): int
    {
        $summary = $reminderService->processDueReminders();

        $this->info(sprintf(
            'Evaluated: %d | Updated: %d | Notified: %d',
            $summary['evaluated'],
            $summary['updated'],
            $summary['notified']
        ));

        return self::SUCCESS;
    }
}
