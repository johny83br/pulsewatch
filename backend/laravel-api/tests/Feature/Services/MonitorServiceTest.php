<?php

namespace Tests\Feature\Services;

use App\Enums\MonitorState;
use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\MonitorGroup;
use App\Models\User;
use App\Services\MonitorService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MonitorServiceTest extends TestCase
{
    use RefreshDatabase;

    private MonitorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(MonitorService::class);
    }

    public function test_it_creates_monitor_with_controlled_defaults(): void
    {
        $user = User::factory()->create();
        $monitor = $this->service->create($user, [
            'name' => 'API principal',
            'url' => 'https://example.com/health',
            'status' => 'PAUSED',
            'current_state' => 'DOWN',
            'user_id' => fake()->uuid(),
            'interval_seconds' => 120,
        ]);

        $this->assertSame($user->getKey(), $monitor->user_id);
        $this->assertSame('API principal', $monitor->name);
        $this->assertSame(120, $monitor->interval_seconds);
        $this->assertSame(MonitorStatus::ACTIVE, $monitor->status);
        $this->assertSame(MonitorState::UNKNOWN, $monitor->current_state);
    }

    public function test_it_creates_monitor_in_users_group(): void
    {
        $user = User::factory()->create();
        $group = $this->createGroup($user);
        $monitor = $this->service->create($user, [
            'group_id' => $group->getKey(),
            'name' => 'API pagamentos',
            'url' => 'https://example.com/payments',
        ]);

        $this->assertSame($group->getKey(), $monitor->group_id);
    }

    public function test_it_rejects_foreign_group_on_create(): void
    {
        $user = User::factory()->create();
        $foreignGroup = $this->createGroup(User::factory()->create());

        $this->expectException(ValidationException::class);
        $this->service->create($user, [
            'group_id' => $foreignGroup->getKey(),
            'name' => 'Inválido',
            'url' => 'https://example.com',
        ]);
    }

    public function test_it_updates_writable_attributes_only(): void
    {
        $user = User::factory()->create();
        $monitor = $this->createMonitor($user);

        $updated = $this->service->update($user, $monitor->getKey(), [
            'name' => 'Nome atualizado',
            'interval_seconds' => 180,
            'status' => 'PAUSED',
            'current_state' => 'DOWN',
            'user_id' => fake()->uuid(),
        ]);

        $this->assertSame('Nome atualizado', $updated->name);
        $this->assertSame(180, $updated->interval_seconds);
        $this->assertSame($user->getKey(), $updated->user_id);
        $this->assertSame(MonitorStatus::ACTIVE, $updated->status);
        $this->assertSame(MonitorState::UNKNOWN, $updated->current_state);
    }

    public function test_it_can_remove_group_from_monitor(): void
    {
        $user = User::factory()->create();
        $group = $this->createGroup($user);
        $monitor = $this->createMonitor($user, ['group_id' => $group->getKey()]);

        $updated = $this->service->update($user, $monitor->getKey(), ['group_id' => null]);

        $this->assertNull($updated->group_id);
    }

    public function test_it_rejects_foreign_group_on_update(): void
    {
        $user = User::factory()->create();
        $monitor = $this->createMonitor($user);
        $foreignGroup = $this->createGroup(User::factory()->create());

        $this->expectException(ValidationException::class);
        $this->service->update($user, $monitor->getKey(), [
            'group_id' => $foreignGroup->getKey(),
        ]);
    }

    public function test_pause_preserves_current_state(): void
    {
        $user = User::factory()->create();
        $monitor = $this->createMonitor($user, ['current_state' => MonitorState::DOWN]);

        $paused = $this->service->pause($user, $monitor->getKey());

        $this->assertSame(MonitorStatus::PAUSED, $paused->status);
        $this->assertSame(MonitorState::DOWN, $paused->current_state);
    }

    public function test_activate_preserves_current_state(): void
    {
        $user = User::factory()->create();
        $monitor = $this->createMonitor($user, [
            'status' => MonitorStatus::PAUSED,
            'current_state' => MonitorState::DEGRADED,
        ]);

        $active = $this->service->activate($user, $monitor->getKey());

        $this->assertSame(MonitorStatus::ACTIVE, $active->status);
        $this->assertSame(MonitorState::DEGRADED, $active->current_state);
    }

    public function test_it_soft_deletes_monitor(): void
    {
        $user = User::factory()->create();
        $monitor = $this->createMonitor($user);

        $this->assertTrue($this->service->delete($user, $monitor->getKey()));
        $this->assertSoftDeleted('monitors', ['id' => $monitor->getKey()]);
        $this->assertNull(Monitor::query()->find($monitor->getKey()));
    }

    public function test_it_does_not_allow_access_to_another_users_monitor(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $monitor = $this->createMonitor($owner);

        $this->expectException(ModelNotFoundException::class);
        $this->service->pause($otherUser, $monitor->getKey());
    }

    public function test_it_does_not_find_soft_deleted_monitor(): void
    {
        $user = User::factory()->create();
        $monitor = $this->createMonitor($user);
        $monitor->delete();

        $this->expectException(ModelNotFoundException::class);
        $this->service->activate($user, $monitor->getKey());
    }

    private function createGroup(User $user): MonitorGroup
    {
        return MonitorGroup::query()->create([
            'user_id' => $user->getKey(),
            'name' => fake()->unique()->words(2, true),
            'description' => null,
        ]);
    }


    private function createMonitor(User $user, array $attributes = []): Monitor
    {
        $currentState = $attributes['current_state'] ?? MonitorState::UNKNOWN;

        unset($attributes['current_state']);

        $monitor = new Monitor(array_merge([
            'user_id' => $user->getKey(),
            'group_id' => null,
            'name' => 'Monitor de teste',
            'url' => 'https://example.com/health',
            'method' => 'GET',
            'headers' => null,
            'request_body' => null,
            'expected_status_codes' => [200],
            'status' => MonitorStatus::ACTIVE,
            'interval_seconds' => 60,
            'timeout_ms' => 5000,
            'consecutive_failures' => 0,
            'consecutive_successes' => 0,
        ], $attributes));

        // current_state é um campo interno, protegido contra mass assignment.
        $monitor->forceFill([
            'current_state' => $currentState,
        ]);

        $monitor->save();

        return $monitor;
    }
}
