<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Monitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MonitorApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitor_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/monitors')->assertUnauthorized();
        $this->postJson('/api/v1/monitors', [])->assertUnauthorized();
    }

    public function test_user_can_create_a_monitor_and_sensitive_fields_are_not_returned(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/monitors', [
            'name' => 'Website',
            'url' => 'https://example.com/health',
            'method' => 'GET',
            'headers' => ['Authorization' => 'Bearer secret-token'],
            'request_body' => ['probe' => true],
            'expected_status_codes' => [200, 204],
            'interval_seconds' => 60,
            'timeout_ms' => 5000,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'Website')
            ->assertJsonPath('data.status', 'ACTIVE')
            ->assertJsonPath('data.current_state', 'UNKNOWN')
            ->assertJsonMissingPath('data.headers')
            ->assertJsonMissingPath('data.request_body');

        $this->assertDatabaseHas('monitors', [
            'user_id' => $user->id,
            'name' => 'Website',
        ]);
    }

    public function test_user_only_sees_their_own_monitors(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        Monitor::factory()->count(2)->create(['user_id' => $owner->id]);
        Monitor::factory()->create(['user_id' => $otherUser->id]);

        Sanctum::actingAs($owner);

        $this->getJson('/api/v1/monitors')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_user_cannot_view_or_update_another_users_monitor(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $monitor = Monitor::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($otherUser);

        $this->getJson("/api/v1/monitors/{$monitor->id}")->assertNotFound();

        $this->patchJson("/api/v1/monitors/{$monitor->id}", [
            'name' => 'Unauthorized change',
        ])->assertNotFound();

        $this->assertDatabaseHas('monitors', [
            'id' => $monitor->id,
            'name' => $monitor->name,
        ]);
    }

    public function test_user_can_filter_monitors_by_status(): void
    {
        $user = User::factory()->create();
        Monitor::factory()->create(['user_id' => $user->id, 'status' => 'ACTIVE']);
        Monitor::factory()->create(['user_id' => $user->id, 'status' => 'PAUSED']);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/monitors?status=PAUSED')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'PAUSED');
    }

    public function test_user_can_pause_and_activate_a_monitor(): void
    {
        $user = User::factory()->create();
        $monitor = Monitor::factory()->create([
            'user_id' => $user->id,
            'status' => 'ACTIVE',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/monitors/{$monitor->id}/pause")
            ->assertOk()
            ->assertJsonPath('data.status', 'PAUSED');

        $this->postJson("/api/v1/monitors/{$monitor->id}/activate")
            ->assertOk()
            ->assertJsonPath('data.status', 'ACTIVE');
    }

    public function test_user_can_soft_delete_their_monitor(): void
    {
        $user = User::factory()->create();
        $monitor = Monitor::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/monitors/{$monitor->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('monitors', ['id' => $monitor->id]);
    }

    public function test_invalid_monitor_payload_returns_validation_errors(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/monitors', [
            'name' => '',
            'url' => 'not-a-url',
            'method' => 'TRACE',
            'interval_seconds' => 0,
            'timeout_ms' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'url',
                'method',
                'interval_seconds',
                'timeout_ms',
            ]);
    }
}
