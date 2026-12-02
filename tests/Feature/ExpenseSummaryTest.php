<?php

namespace Tests\Feature;

use App\Models\Motorcycle;
use App\Models\OilChange;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\ExpenseSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExpenseSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_accurate_monthly_yearly_all_time_aggregation_without_double_counting(): void
    {
        $user = User::factory()->create();
        $moto = Motorcycle::factory()->create(['user_id' => $user->id]);

        // Current month (2026-12): oil 100k + completed service 250k = 350k
        OilChange::factory()->create([
            'motorcycle_id' => $moto->id,
            'price' => 100000,
            'change_date' => '2026-12-01',
        ]);
        ServiceRecord::factory()->create([
            'motorcycle_id' => $moto->id,
            'cost' => 250000,
            'service_date' => '2026-12-02',
            'status' => ServiceRecord::STATUS_COMPLETED,
        ]);

        // Cancelled service in current month -> MUST NOT be counted!
        ServiceRecord::factory()->create([
            'motorcycle_id' => $moto->id,
            'cost' => 999000,
            'service_date' => '2026-12-02',
            'status' => ServiceRecord::STATUS_CANCELLED,
        ]);

        // Earlier same year (2026-06): oil 80k
        OilChange::factory()->create([
            'motorcycle_id' => $moto->id,
            'price' => 80000,
            'change_date' => '2026-06-15',
        ]);

        // Previous year (2025-11): service 400k
        ServiceRecord::factory()->create([
            'motorcycle_id' => $moto->id,
            'cost' => 400000,
            'service_date' => '2025-11-10',
            'status' => ServiceRecord::STATUS_COMPLETED,
        ]);

        $summary = app(ExpenseSummaryService::class)->summarize($user, null, null, null, now()->parse('2026-12-03'));

        $this->assertEquals(350000.0, $summary['month_total']);
        $this->assertEquals(430000.0, $summary['year_total']);
        $this->assertEquals(830000.0, $summary['all_time_total']);
        $this->assertEquals(180000.0, $summary['oil_total']);
        $this->assertEquals(650000.0, $summary['service_total']);
        $this->assertCount(4, $summary['transactions']);

        // Date filter test (only Dec 2026)
        $filtered = app(ExpenseSummaryService::class)->summarize($user, null, '2026-12-01', '2026-12-31', now()->parse('2026-12-03'));
        $this->assertEquals(350000.0, $filtered['filtered_total']);
        $this->assertCount(2, $filtered['transactions']);

        // Web page renders real summary
        $this->actingAs($user)
            ->get(route('expenses.index'))
            ->assertStatus(200)
            ->assertSee('830.000');
    }

    public function test_expense_isolation_across_users(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $motoA = Motorcycle::factory()->create(['user_id' => $userA->id]);
        $motoB = Motorcycle::factory()->create(['user_id' => $userB->id]);

        OilChange::factory()->create(['motorcycle_id' => $motoA->id, 'price' => 90000, 'change_date' => now()->toDateString()]);
        OilChange::factory()->create(['motorcycle_id' => $motoB->id, 'price' => 500000, 'change_date' => now()->toDateString()]);

        Sanctum::actingAs($userA);
        $this->getJson('/api/v1/expenses')
            ->assertStatus(200)
            ->assertJsonPath('data.all_time_total', 90000);

        $this->getJson("/api/v1/expenses?motorcycle_id={$motoB->id}")->assertStatus(403);
        $this->actingAs($userA)->get(route('expenses.index', ['motorcycle_id' => $motoB->id]))->assertStatus(403);
    }
}
