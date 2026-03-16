<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Monitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class DispatchMonitorChecksCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_dispatches_jobs_for_due_monitors(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        Monitor::factory()->for($user)->create(['next_check_at' => now()->subMinute()]);
        Monitor::factory()->for($user)->create(['next_check_at' => now()->addHour()]);

        $this->artisan('monitors:dispatch-checks')
            ->assertSuccessful();

        Queue::assertPushed(\App\Jobs\CheckMonitorJob::class, 1);
    }

    public function test_command_outputs_message_when_no_monitors_due(): void
    {
        $this->artisan('monitors:dispatch-checks')
            ->expectsOutput('No monitors due for check.')
            ->assertSuccessful();
    }
}
