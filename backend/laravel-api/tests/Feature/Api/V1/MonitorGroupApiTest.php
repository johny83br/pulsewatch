<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Monitor;
use App\Models\MonitorGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MonitorGroupApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/monitor-groups')->assertUnauthorized();
        $this->postJson('/api/v1/monitor-groups', ['name' => 'Production'])->assertUnauthorized();
    }

    public function test_user_can_create_group(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/monitor-groups', [
            'name' => 'Production',
            'description' => 'Production endpoints',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Production')
            ->assertJsonPath('data.monitors_count', 0);

        $this->assertDatabaseHas('monitor_groups', [
            'user_id' => $user->id,
            'name' => 'Production',
        ]);
    }

    public function test_user_only_lists_own_groups(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        MonitorGroup::factory()->create(['user_id' => $user->id, 'name' => 'Mine']);
        MonitorGroup::factory()->create(['user_id' => $other->id, 'name' => 'Theirs']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/monitor-groups')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mine');
    }

    public function test_user_cannot_access_another_users_group(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $group = MonitorGroup::factory()->create(['user_id' => $other->id]);
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/monitor-groups/{$group->id}")->assertNotFound();
        $this->patchJson("/api/v1/monitor-groups/{$group->id}", ['name' => 'Nope'])->assertNotFound();
        $this->deleteJson("/api/v1/monitor-groups/{$group->id}")->assertNotFound();
    }

    public function test_user_can_show_update_and_delete_group(): void
    {
        $user = User::factory()->create();
        $group = MonitorGroup::factory()->create(['user_id' => $user->id, 'name' => 'Staging']);
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/monitor-groups/{$group->id}")
            ->assertOk()->assertJsonPath('data.name', 'Staging');

        $this->patchJson("/api/v1/monitor-groups/{$group->id}", [
            'name' => 'Production',
            'description' => 'Main environment',
        ])->assertOk()->assertJsonPath('data.name', 'Production');

        $this->deleteJson("/api/v1/monitor-groups/{$group->id}")->assertNoContent();
        $this->assertDatabaseMissing('monitor_groups', ['id' => $group->id]);
    }

    public function test_deleting_group_keeps_monitors_and_clears_group_id(): void
    {
        $user = User::factory()->create();
        $group = MonitorGroup::factory()->create(['user_id' => $user->id]);
        $monitor = Monitor::factory()->create([
            'user_id' => $user->id,
            'group_id' => $group->id,
        ]);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/monitor-groups/{$group->id}")->assertNoContent();

        $this->assertDatabaseHas('monitors', [
            'id' => $monitor->id,
            'user_id' => $user->id,
            'group_id' => null,
        ]);
    }

    public function test_resource_returns_monitor_count(): void
    {
        $user = User::factory()->create();
        $group = MonitorGroup::factory()->create(['user_id' => $user->id]);
        Monitor::factory()->count(2)->create([
            'user_id' => $user->id,
            'group_id' => $group->id,
        ]);
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/monitor-groups/{$group->id}")
            ->assertOk()->assertJsonPath('data.monitors_count', 2);
    }

    public function test_invalid_payload_returns_validation_errors(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/monitor-groups', ['name' => str_repeat('x', 101)])
            ->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $group = MonitorGroup::factory()->create(['user_id' => $user->id]);
        $this->patchJson("/api/v1/monitor-groups/{$group->id}", ['name' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors(['name']);
    }
}
