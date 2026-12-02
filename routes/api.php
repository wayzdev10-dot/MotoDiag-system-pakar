<?php

use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\DashboardApiController;
use App\Http\Controllers\Api\V1\DiagnosisApiController;
use App\Http\Controllers\Api\V1\ExpenseApiController;
use App\Http\Controllers\Api\V1\MotorcycleApiController;
use App\Http\Controllers\Api\V1\OdometerLogApiController;
use App\Http\Controllers\Api\V1\OilChangeApiController;
use App\Http\Controllers\Api\V1\ReminderApiController;
use App\Http\Controllers\Api\V1\ServiceRecordApiController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('/health', function () {
        $dbOk = true;
        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $dbOk = false;
        }

        return response()->json([
            'status' => $dbOk ? 'ok' : 'degraded',
            'service' => 'motordiag-laravel',
            'database' => $dbOk ? 'connected' : 'disconnected',
            'timestamp' => now()->toIso8601String(),
        ], $dbOk ? 200 : 503);
    })->name('health');

    Route::post('/register', [AuthApiController::class, 'register'])->middleware('throttle:10,1')->name('register');
    Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:10,1')->name('login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthApiController::class, 'logout'])->name('logout');
        Route::get('/user', [AuthApiController::class, 'user'])->name('user');

        Route::apiResource('motorcycles', MotorcycleApiController::class);
        Route::patch('/motorcycles/{motorcycle}/activate', [MotorcycleApiController::class, 'activate'])->name('motorcycles.activate');
        Route::get('/motorcycles/{motorcycle}/history', [MotorcycleApiController::class, 'history'])->name('motorcycles.history');

        Route::get('/diagnoses', [DiagnosisApiController::class, 'index'])->name('diagnoses.index');
        Route::post('/diagnoses', [DiagnosisApiController::class, 'store'])->name('diagnoses.store');
        Route::get('/diagnoses/{diagnosis}', [DiagnosisApiController::class, 'show'])->name('diagnoses.show');

        Route::apiResource('service-records', ServiceRecordApiController::class);
        Route::get('/motorcycles/{motorcycle}/service-records', [ServiceRecordApiController::class, 'byMotorcycle'])->name('motorcycles.service-records');

        Route::get('/odometer-logs', [OdometerLogApiController::class, 'index'])->name('odometer-logs.index');
        Route::post('/odometer-logs', [OdometerLogApiController::class, 'store'])->name('odometer-logs.store');

        Route::apiResource('oil-changes', OilChangeApiController::class);
        Route::get('/motorcycles/{motorcycle}/oil-changes', [OilChangeApiController::class, 'byMotorcycle'])->name('motorcycles.oil-changes');

        Route::apiResource('reminders', ReminderApiController::class);
        Route::get('/expenses', [ExpenseApiController::class, 'index'])->name('expenses.index');
        Route::get('/dashboard', DashboardApiController::class)->name('dashboard');
    });
});
