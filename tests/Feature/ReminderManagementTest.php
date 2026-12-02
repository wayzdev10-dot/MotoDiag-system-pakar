<?php

namespace Tests\Feature;

use App\Models\Motorcycle;
use App\Models\Reminder;
use App\Models\User;
use App\Services\ReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReminderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_date_reminder_transitions_active_upcoming_due_and_overdue(): void
    {
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id]);
        $service = app(ReminderService::class);

        $rem = Reminder::factory()->create([
            'motorcycle_id' => $moto->id,
            'reminder_type' => Reminder::TYPE_DATE,
            'target_date' => '2026-12-20',
            'target_km' => null,
            'lead_days' => 7,
            'status' => Reminder::STATUS_ACTIVE,
        ]);
        $rem->setRelation('motorcycle', $moto);

        $this->assertSame(Reminder::STATUS_ACTIVE, $service->evaluateStatus($rem, now()->parse('2026-12-10')));
        $this->assertSame(Reminder::STATUS_UPCOMING, $service->evaluateStatus($rem, now()->parse('2026-12-15')));
        $this->assertSame(Reminder::STATUS_DUE, $service->evaluateStatus($rem, now()->parse('2026-12-20')));
        $this->assertSame(Reminder::STATUS_OVERDUE, $service->evaluateStatus($rem, now()->parse('2026-12-22')));
    }

    public function test_kilometer_reminder_transitions_and_syncs_with_odometer_update(): void
    {
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'last_odometer_km' => 4000]);

        $this->actingAs($user)->post(route('reminders.store'), [
            'motorcycle_id' => $moto->id,
            'title' => 'Servis CVT',
            'reminder_type' => Reminder::TYPE_KILOMETER,
            'target_km' => 5000,
            'lead_km' => 300,
        ])->assertRedirect();

        $rem = Reminder::where('motorcycle_id', $moto->id)->firstOrFail();
        $this->assertSame(Reminder::STATUS_ACTIVE, $rem->status);

        // Update odometer to 4800 km (within 300 km lead) -> upcoming
        $this->actingAs($user)->post(route('odometer-logs.store'), [
            'motorcycle_id' => $moto->id,
            'reading_km' => 4800,
        ])->assertRedirect();
        $this->assertSame(Reminder::STATUS_UPCOMING, $rem->fresh()->status);

        // Update odometer to 5000 km -> due
        $this->actingAs($user)->post(route('odometer-logs.store'), [
            'motorcycle_id' => $moto->id,
            'reading_km' => 5000,
        ])->assertRedirect();
        $this->assertSame(Reminder::STATUS_DUE, $rem->fresh()->status);

        // Update odometer to 5200 km -> overdue
        $this->actingAs($user)->post(route('odometer-logs.store'), [
            'motorcycle_id' => $moto->id,
            'reading_km' => 5200,
        ])->assertRedirect();
        $this->assertSame(Reminder::STATUS_OVERDUE, $rem->fresh()->status);
    }

    public function test_combined_both_reminder_triggers_on_whichever_threshold_arrives_first_br011(): void
    {
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'last_odometer_km' => 3000]);
        $service = app(ReminderService::class);

        $rem = Reminder::factory()->create([
            'motorcycle_id' => $moto->id,
            'reminder_type' => Reminder::TYPE_BOTH,
            'target_date' => '2026-12-30',
            'lead_days' => 5,
            'target_km' => 5000,
            'lead_km' => 300,
            'status' => Reminder::STATUS_ACTIVE,
        ]);
        $rem->setRelation('motorcycle', $moto);

        // Case 1: Date far away (Dec 10), but km reached 5100 -> overdue via km!
        $moto->last_odometer_km = 5100;
        $this->assertSame(Reminder::STATUS_OVERDUE, $service->evaluateStatus($rem, now()->parse('2026-12-10')));

        // Case 2: Km far away (3000), but date reached Dec 30 -> due via date!
        $moto->last_odometer_km = 3000;
        $this->assertSame(Reminder::STATUS_DUE, $service->evaluateStatus($rem, now()->parse('2026-12-30')));
    }

    public function test_scheduler_command_is_idempotent_and_does_not_duplicate_notifications(): void
    {
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id, 'last_odometer_km' => 6000]);

        $rem = Reminder::factory()->create([
            'motorcycle_id' => $moto->id,
            'reminder_type' => Reminder::TYPE_KILOMETER,
            'target_km' => 6000,
            'target_date' => null,
            'status' => Reminder::STATUS_ACTIVE,
            'last_notified_at' => null,
        ]);

        // Run 1: updates status to due and records last_notified_at
        $exit1 = Artisan::call('reminders:check');
        $this->assertSame(0, $exit1);
        $rem->refresh();
        $this->assertSame(Reminder::STATUS_DUE, $rem->status);
        $firstNotified = $rem->last_notified_at;
        $this->assertNotNull($firstNotified);

        // Run 2 immediately: must NOT create duplicate reminder or re-notify within 24h
        $summary2 = app(ReminderService::class)->processDueReminders();
        $this->assertSame(0, $summary2['notified']);
        $this->assertSame(1, Reminder::count());
        $this->assertTrue($firstNotified->equalTo($rem->fresh()->last_notified_at));
    }

    public function test_complete_dismiss_validation_and_user_isolation(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $owner->id]);

        // Mode 'both' requires BOTH target_date and target_km
        $this->actingAs($owner)->post(route('reminders.store'), [
            'motorcycle_id' => $moto->id,
            'title' => 'Invalid Both',
            'reminder_type' => Reminder::TYPE_BOTH,
            'target_date' => '2026-12-30',
        ])->assertSessionHasErrors('target_km');

        $rem = Reminder::factory()->create(['motorcycle_id' => $moto->id, 'status' => Reminder::STATUS_DUE]);

        // Intruder blocked on Web and API
        $this->actingAs($intruder)->patch(route('reminders.complete', $rem))->assertStatus(403);
        $this->actingAs($intruder)->delete(route('reminders.destroy', $rem))->assertStatus(403);
        Sanctum::actingAs($intruder);
        $this->getJson("/api/v1/reminders/{$rem->id}")->assertStatus(403);

        // Owner marks completed -> scheduler keeps it completed
        $this->actingAs($owner)->patch(route('reminders.complete', $rem))->assertRedirect();
        $this->assertSame(Reminder::STATUS_COMPLETED, $rem->fresh()->status);

        app(ReminderService::class)->processDueReminders();
        $this->assertSame(Reminder::STATUS_COMPLETED, $rem->fresh()->status);
    }
}
