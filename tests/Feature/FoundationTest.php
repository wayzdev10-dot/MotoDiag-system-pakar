<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_laravel_boots_and_welcome_page_loads(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('MotoDiag');
    }

    public function test_health_endpoint_reports_database_connected(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'service' => 'motordiag-laravel',
                'database' => 'connected',
            ]);
    }

    public function test_testing_database_uses_dedicated_motordiag_test_schema(): void
    {
        $databaseName = DB::connection()->getDatabaseName();

        $this->assertSame('motordiag_test', $databaseName);
    }

    public function test_motordiag_config_is_loaded(): void
    {
        $this->assertNotEmpty(config('motordiag.expert_system.url'));
        $this->assertNotEmpty(config('motordiag.disclaimer'));
        $this->assertIsArray(config('motordiag.high_risk_categories'));
    }
}
