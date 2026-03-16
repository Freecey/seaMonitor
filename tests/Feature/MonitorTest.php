<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Monitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MonitorTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_authenticated_user_can_see_monitors_index(): void
    {
        $response = $this->actingAs($this->user)->get(route('monitors.index'));
        $response->assertStatus(200);
        $response->assertSee('Monitors');
    }

    public function test_authenticated_user_can_see_create_form(): void
    {
        $response = $this->actingAs($this->user)->get(route('monitors.create'));
        $response->assertStatus(200);
        $response->assertSee('Nouveau monitor');
    }

    public function test_authenticated_user_can_create_monitor(): void
    {
        $response = $this->actingAs($this->user)->post(route('monitors.store'), [
            'name' => 'My Site',
            'target' => 'https://example.com',
            'type' => 'http',
            'interval_minutes' => 5,
            'timeout_seconds' => 15,
            'expected_status_code' => 200,
        ]);

        $response->assertRedirect(route('monitors.index'));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('monitors', [
            'user_id' => $this->user->id,
            'name' => 'My Site',
            'target' => 'https://example.com',
        ]);
    }

    public function test_authenticated_user_can_see_own_monitor(): void
    {
        $monitor = Monitor::factory()->for($this->user)->create(['name' => 'My Monitor']);

        $response = $this->actingAs($this->user)->get(route('monitors.show', $monitor));
        $response->assertStatus(200);
        $response->assertSee('My Monitor');
    }

    public function test_authenticated_user_cannot_see_other_user_monitor(): void
    {
        $otherUser = User::factory()->create();
        $monitor = Monitor::factory()->for($otherUser)->create();

        $response = $this->actingAs($this->user)->get(route('monitors.show', $monitor));
        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_update_own_monitor(): void
    {
        $monitor = Monitor::factory()->for($this->user)->create(['name' => 'Old Name']);

        $response = $this->actingAs($this->user)->patch(route('monitors.update', $monitor), [
            'name' => 'New Name',
            'target' => $monitor->target,
            'type' => 'http',
            'interval_minutes' => 10,
        ]);

        $response->assertRedirect(route('monitors.index'));
        $this->assertDatabaseHas('monitors', ['id' => $monitor->id, 'name' => 'New Name']);
    }

    public function test_authenticated_user_cannot_update_other_user_monitor(): void
    {
        $otherUser = User::factory()->create();
        $monitor = Monitor::factory()->for($otherUser)->create();

        $response = $this->actingAs($this->user)->patch(route('monitors.update', $monitor), [
            'name' => 'Hacked',
            'target' => $monitor->target,
            'type' => 'http',
            'interval_minutes' => 5,
        ]);
        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_delete_own_monitor(): void
    {
        $monitor = Monitor::factory()->for($this->user)->create();

        $response = $this->actingAs($this->user)->delete(route('monitors.destroy', $monitor));
        $response->assertRedirect(route('monitors.index'));
        $this->assertDatabaseMissing('monitors', ['id' => $monitor->id]);
    }

    public function test_authenticated_user_cannot_delete_other_user_monitor(): void
    {
        $otherUser = User::factory()->create();
        $monitor = Monitor::factory()->for($otherUser)->create();

        $response = $this->actingAs($this->user)->delete(route('monitors.destroy', $monitor));
        $response->assertStatus(403);
        $this->assertDatabaseHas('monitors', ['id' => $monitor->id]);
    }

    public function test_authenticated_user_can_export_own_monitor_checks(): void
    {
        $monitor = Monitor::factory()->for($this->user)->create();

        $response = $this->actingAs($this->user)->get(route('monitors.export-checks', $monitor));
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $response->assertHeader('content-disposition');
        $this->assertStringContainsString('checks-' . $monitor->id . '-', $response->headers->get('content-disposition'));
    }

    public function test_authenticated_user_cannot_export_other_user_monitor_checks(): void
    {
        $otherUser = User::factory()->create();
        $monitor = Monitor::factory()->for($otherUser)->create();

        $response = $this->actingAs($this->user)->get(route('monitors.export-checks', $monitor));
        $response->assertStatus(403);
    }
}
