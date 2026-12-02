<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reminder\StoreReminderRequest;
use App\Http\Requests\Reminder\UpdateReminderRequest;
use App\Models\Motorcycle;
use App\Models\Reminder;
use App\Services\MotorcycleService;
use App\Services\ReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReminderController extends Controller
{
    public function __construct(
        private readonly ReminderService $reminderService,
        private readonly MotorcycleService $motorcycleService
    ) {}

    public function index(Request $request): View
    {
        [
            'motorcycles' => $motorcycles,
            'selectedMotorcycleId' => $selectedMotorcycleId,
            'selectedMotorcycle' => $selectedMotorcycle,
        ] = $this->motorcycleService->resolveSelectionForUser(
            $request->user(),
            $request->filled('motorcycle_id') ? $request->integer('motorcycle_id') : null
        );

        if ($selectedMotorcycle) {
            $this->reminderService->syncForMotorcycle($selectedMotorcycle);
        }

        $reminders = Reminder::with('motorcycle')
            ->whereIn('motorcycle_id', $motorcycles->pluck('id'))
            ->when($selectedMotorcycleId, fn ($q) => $q->where('motorcycle_id', $selectedMotorcycleId))
            ->orderByRaw("FIELD(status, 'overdue', 'due', 'upcoming', 'active', 'completed', 'dismissed')")
            ->orderBy('target_date')
            ->paginate(15)
            ->withQueryString();

        return view('reminders.index', compact('reminders', 'motorcycles', 'selectedMotorcycleId'));
    }

    public function store(StoreReminderRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $motorcycle = Motorcycle::findOrFail($validated['motorcycle_id']);
        Gate::authorize('view', $motorcycle);

        $this->reminderService->create($request->user(), $motorcycle, $validated);

        return redirect()
            ->route('reminders.index', ['motorcycle_id' => $motorcycle->id])
            ->with('success', 'Pengingat perawatan berhasil dibuat.');
    }

    public function update(UpdateReminderRequest $request, Reminder $reminder): RedirectResponse
    {
        Gate::authorize('update', $reminder);

        $this->reminderService->update($reminder, $request->validated());

        return back()->with('success', 'Pengingat berhasil diperbarui.');
    }

    public function complete(Reminder $reminder): RedirectResponse
    {
        Gate::authorize('update', $reminder);

        $this->reminderService->markCompleted($reminder);

        return back()->with('success', "Pengingat \"{$reminder->title}\" ditandai selesai.");
    }

    public function dismiss(Reminder $reminder): RedirectResponse
    {
        Gate::authorize('update', $reminder);

        $this->reminderService->markDismissed($reminder);

        return back()->with('success', "Pengingat \"{$reminder->title}\" dinonaktifkan.");
    }

    public function destroy(Reminder $reminder): RedirectResponse
    {
        Gate::authorize('delete', $reminder);

        $reminder->delete();

        return back()->with('success', 'Pengingat berhasil dihapus.');
    }
}
