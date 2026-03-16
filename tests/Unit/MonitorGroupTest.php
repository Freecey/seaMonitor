<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Monitor;
use App\Models\MonitorGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MonitorGroupTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_status_is_up_when_no_monitors(): void
    {
        $user = User::factory()->create();
        $group = MonitorGroup::create(['user_id' => $user->id, 'name' => 'Empty']);

        $this->assertSame('up', $group->getStatus());
    }

    public function test_group_status_is_up_when_all_monitors_up(): void
    {
        $user = User::factory()->create();
        $group = MonitorGroup::create(['user_id' => $user->id, 'name' => 'G']);
        Monitor::factory()->for($user)->for($group, 'monitorGroup')->count(2)->create(['status' => 'up']);

        $this->assertSame('up', $group->getStatus());
    }

    public function test_group_status_is_down_when_all_monitors_down(): void
    {
        $user = User::factory()->create();
        $group = MonitorGroup::create(['user_id' => $user->id, 'name' => 'G']);
        Monitor::factory()->for($user)->for($group, 'monitorGroup')->count(2)->create(['status' => 'down']);

        $this->assertSame('down', $group->getStatus());
    }

    public function test_group_status_is_degraded_when_mixed(): void
    {
        $user = User::factory()->create();
        $group = MonitorGroup::create(['user_id' => $user->id, 'name' => 'G']);
        Monitor::factory()->for($user)->for($group, 'monitorGroup')->create(['status' => 'up']);
        Monitor::factory()->for($user)->for($group, 'monitorGroup')->create(['status' => 'down']);

        $this->assertSame('degraded', $group->getStatus());
    }
}
