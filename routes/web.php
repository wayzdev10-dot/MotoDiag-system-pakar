<?php

use App\Http\Controllers\Admin\KnowledgeBaseController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiagnosisController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\MotorcycleController;
use App\Http\Controllers\OdometerLogController;
use App\Http\Controllers\OilChangeController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ServiceRecordController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/files/{type}/{id}/{field?}', [PrivateFileController::class, 'show'])->name('files.show');

    Route::resource('motorcycles', MotorcycleController::class);
    Route::patch('/motorcycles/{motorcycle}/activate', [MotorcycleController::class, 'activate'])->name('motorcycles.activate');

    Route::get('/diagnoses', [DiagnosisController::class, 'index'])->name('diagnoses.index');
    Route::get('/diagnoses/create', [DiagnosisController::class, 'create'])->name('diagnoses.create');
    Route::post('/diagnoses', [DiagnosisController::class, 'store'])->name('diagnoses.store');
    Route::get('/diagnoses/{diagnosis}', [DiagnosisController::class, 'show'])->name('diagnoses.show');

    Route::resource('service-records', ServiceRecordController::class)->except(['show']);

    Route::get('/odometer-logs', [OdometerLogController::class, 'index'])->name('odometer-logs.index');
    Route::post('/odometer-logs', [OdometerLogController::class, 'store'])->name('odometer-logs.store');

    Route::resource('oil-changes', OilChangeController::class)->except(['show']);

    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('/reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::put('/reminders/{reminder}', [ReminderController::class, 'update'])->name('reminders.update');
    Route::patch('/reminders/{reminder}/complete', [ReminderController::class, 'complete'])->name('reminders.complete');
    Route::patch('/reminders/{reminder}/dismiss', [ReminderController::class, 'dismiss'])->name('reminders.dismiss');
    Route::delete('/reminders/{reminder}', [ReminderController::class, 'destroy'])->name('reminders.destroy');

    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');

    Route::middleware('role:admin,expert')->prefix('admin/knowledge-base')->name('admin.knowledge-base.')->group(function (): void {
        Route::get('/', [KnowledgeBaseController::class, 'index'])->name('index');

        Route::post('/symptoms', [KnowledgeBaseController::class, 'storeSymptom'])->name('symptoms.store');
        Route::put('/symptoms/{symptom}', [KnowledgeBaseController::class, 'updateSymptom'])->name('symptoms.update');
        Route::delete('/symptoms/{symptom}', [KnowledgeBaseController::class, 'destroySymptom'])->name('symptoms.destroy');

        Route::post('/damages', [KnowledgeBaseController::class, 'storeDamage'])->name('damages.store');
        Route::put('/damages/{damage}', [KnowledgeBaseController::class, 'updateDamage'])->name('damages.update');
        Route::delete('/damages/{damage}', [KnowledgeBaseController::class, 'destroyDamage'])->name('damages.destroy');

        Route::post('/rules', [KnowledgeBaseController::class, 'storeRule'])->name('rules.store');
        Route::put('/rules/{rule}', [KnowledgeBaseController::class, 'updateRule'])->name('rules.update');
        Route::patch('/rules/{rule}/approval', [KnowledgeBaseController::class, 'updateRuleApproval'])->name('rules.approval');
        Route::patch('/rules/{rule}/toggle', [KnowledgeBaseController::class, 'toggleRuleActive'])->name('rules.toggle');
        Route::delete('/rules/{rule}', [KnowledgeBaseController::class, 'destroyRule'])->name('rules.destroy');
    });
});
