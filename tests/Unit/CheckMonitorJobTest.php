<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Jobs\CheckMonitorJob;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class CheckMonitorJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_creates_monitor_check_and_updates_monitor_when_up(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);

        $monitor = Monitor::factory()->create([
            'target' => 'https://example.com',
            'status' => 'unknown',
        ]);

        $job = new CheckMonitorJob($monitor);
        $job->handle();

        $this->assertDatabaseHas('monitor_checks', [
            'monitor_id' => $monitor->id,
            'status' => 'up',
        ]);
        $monitor->refresh();
        $this->assertSame('up', $monitor->status);
        $this->assertNotNull($monitor->last_checked_at);
        $this->assertNotNull($monitor->next_check_at);
    }

    public function test_job_marks_monitor_down_when_http_error(): void
    {
        Http::fake(['*' => Http::response('error', 500)]);

        $monitor = Monitor::factory()->create([
            'target' => 'https://example.com',
            'expected_status_code' => 200,
        ]);

        $job = new CheckMonitorJob($monitor);
        $job->handle();

        $this->assertDatabaseHas('monitor_checks', [
            'monitor_id' => $monitor->id,
            'status' => 'down',
        ]);
        $monitor->refresh();
        $this->assertSame('down', $monitor->status);
    }

    public function test_job_keyword_check_fails_when_keyword_missing(): void
    {
        Http::fake(['*' => Http::response('hello world', 200)]);

        $monitor = Monitor::factory()->create([
            'target' => 'https://example.com',
            'type' => 'keyword',
            'expected_keyword' => 'required-text',
        ]);

        $job = new CheckMonitorJob($monitor);
        $job->handle();

        $this->assertDatabaseHas('monitor_checks', [
            'monitor_id' => $monitor->id,
            'status' => 'down',
        ]);
    }

    public function test_job_keyword_check_succeeds_when_keyword_present(): void
    {
        Http::fake(['*' => Http::response('page with required-text inside', 200)]);

        $monitor = Monitor::factory()->create([
            'target' => 'https://example.com',
            'type' => 'keyword',
            'expected_keyword' => 'required-text',
        ]);

        $job = new CheckMonitorJob($monitor);
        $job->handle();

        $this->assertDatabaseHas('monitor_checks', [
            'monitor_id' => $monitor->id,
            'status' => 'up',
        ]);
    }

    public function test_job_retries_before_marking_down(): void
    {
        Http::fake(['*' => Http::response('error', 500)]);

        $monitor = Monitor::factory()->create([
            'target' => 'https://example.com',
            'expected_status_code' => 200,
            'retries' => 2,
            'retry_interval_seconds' => 60,
            'consecutive_failures' => 0,
        ]);

        $job = new CheckMonitorJob($monitor);
        $job->handle();

        $monitor->refresh();
        $this->assertSame(1, $monitor->consecutive_failures);
        $this->assertNotSame('down', $monitor->status);
        $this->assertTrue($monitor->next_check_at->isAfter(now()));
        $this->assertTrue($monitor->next_check_at->lte(now()->addSeconds(65)));
    }

    public function test_job_marks_down_after_retries_exhausted(): void
    {
        Http::fake(['*' => Http::response('error', 500)]);

        $monitor = Monitor::factory()->create([
            'target' => 'https://example.com',
            'expected_status_code' => 200,
            'retries' => 2,
            'retry_interval_seconds' => 60,
            'consecutive_failures' => 2,
        ]);

        $job = new CheckMonitorJob($monitor);
        $job->handle();

        $monitor->refresh();
        $this->assertSame('down', $monitor->status);
        $this->assertDatabaseHas('monitor_checks', ['monitor_id' => $monitor->id, 'status' => 'down']);
    }

    public function test_job_resets_consecutive_failures_on_recovery(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);

        $monitor = Monitor::factory()->create([
            'target' => 'https://example.com',
            'status' => 'down',
            'consecutive_failures' => 2,
        ]);

        $job = new CheckMonitorJob($monitor);
        $job->handle();

        $monitor->refresh();
        $this->assertSame('up', $monitor->status);
        $this->assertSame(0, $monitor->consecutive_failures);
    }
}
