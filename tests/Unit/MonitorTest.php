<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MonitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_next_check_updates_next_check_at(): void
    {
        $monitor = Monitor::factory()->create([
            'interval_minutes' => 5,
            'next_check_at' => null,
        ]);

        $monitor->scheduleNextCheck();

        $monitor->refresh();
        $this->assertNotNull($monitor->next_check_at);
        $this->assertTrue($monitor->next_check_at->isAfter(now()));
    }

    public function test_uptime_stats_returns_null_when_no_checks(): void
    {
        $monitor = Monitor::factory()->create();

        $stats = $monitor->getUptimeStats();

        $this->assertSame(['24h' => null, '7d' => null, '30d' => null], $stats);
    }

    public function test_uptime_stats_returns_percentages_when_checks_exist(): void
    {
        $monitor = Monitor::factory()->create();
        MonitorCheck::create([
            'monitor_id' => $monitor->id,
            'status' => 'up',
            'response_time_ms' => 100,
            'status_code' => 200,
            'checked_at' => now(),
        ]);
        MonitorCheck::create([
            'monitor_id' => $monitor->id,
            'status' => 'down',
            'response_time_ms' => null,
            'status_code' => null,
            'checked_at' => now()->subHour(),
        ]);

        $stats = $monitor->getUptimeStats();

        $this->assertNotNull($stats['24h']);
        $this->assertGreaterThanOrEqual(0, $stats['24h']);
        $this->assertLessThanOrEqual(100, $stats['24h']);
        $this->assertSame(50.0, $stats['24h']);
    }
}
