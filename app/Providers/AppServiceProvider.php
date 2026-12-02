<?php

namespace App\Providers;

use App\Models\Reminder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        View::composer('layouts.app', function (BladeView $view): void {
            $urgentReminderCount = 0;

            if (Auth::check()) {
                $userId = Auth::id();
                $urgentReminderCount = Reminder::whereHas('motorcycle', function ($query) use ($userId): void {
                    $query->where('user_id', $userId);
                })
                    ->whereIn('status', [Reminder::STATUS_OVERDUE, Reminder::STATUS_DUE])
                    ->count();
            }

            $view->with('urgentReminderCount', $urgentReminderCount);
        });
    }
}
