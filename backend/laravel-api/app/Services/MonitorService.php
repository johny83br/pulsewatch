<?php

namespace App\Services;

use App\Enums\MonitorState;
use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\MonitorGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MonitorService
{
    /**
     * Create a monitor owned by the given user.
     *
     * Input validation for format, URL, HTTP method, interval and timeout
     * belongs in a Form Request. This service enforces ownership invariants.
     */
    public function create(User $user, array $attributes): Monitor
    {
        $attributes = $this->onlyWritableAttributes($attributes);
        $this->assertGroupBelongsToUser($user, $attributes['group_id'] ?? null);

        return DB::transaction(function () use ($user, $attributes): Monitor {
            $monitor = $user->monitors()->make($attributes);
            $monitor->status = MonitorStatus::ACTIVE;
            $monitor->current_state = MonitorState::UNKNOWN;
            $monitor->save();

            return $monitor->refresh();
        });
    }

    /**
     * Update a monitor, ensuring it belongs to the given user.
     */
    public function update(User $user, string $monitorId, array $attributes): Monitor
    {
        $attributes = $this->onlyWritableAttributes($attributes);
        $monitor = $this->findOwnedMonitor($user, $monitorId);

        if (array_key_exists('group_id', $attributes)) {
            $this->assertGroupBelongsToUser($user, $attributes['group_id']);
        }

        return DB::transaction(function () use ($monitor, $attributes): Monitor {
            $monitor->fill($attributes);
            $monitor->save();

            return $monitor->refresh();
        });
    }

    /**
     * Pause a monitor without changing its last known operational state.
     */
    public function pause(User $user, string $monitorId): Monitor
    {
        $monitor = $this->findOwnedMonitor($user, $monitorId);

        if ($monitor->status !== MonitorStatus::PAUSED) {
            $monitor->status = MonitorStatus::PAUSED;
            $monitor->save();
        }

        return $monitor->refresh();
    }

    /**
     * Activate a monitor. Its current state remains unchanged until a new check.
     */
    public function activate(User $user, string $monitorId): Monitor
    {
        $monitor = $this->findOwnedMonitor($user, $monitorId);

        if ($monitor->status !== MonitorStatus::ACTIVE) {
            $monitor->status = MonitorStatus::ACTIVE;
            $monitor->save();
        }

        return $monitor->refresh();
    }

    /**
     * Soft-delete a monitor owned by the given user.
     */
    public function delete(User $user, string $monitorId): bool
    {
        $monitor = $this->findOwnedMonitor($user, $monitorId);

        return (bool) $monitor->delete();
    }

    private function findOwnedMonitor(User $user, string $monitorId): Monitor
    {
        $monitor = Monitor::query()
            ->where('user_id', $user->getKey())
            ->whereKey($monitorId)
            ->first();

        if (! $monitor) {
            throw (new ModelNotFoundException())->setModel(Monitor::class, [$monitorId]);
        }

        return $monitor;
    }

    private function assertGroupBelongsToUser(User $user, mixed $groupId): void
    {
        if ($groupId === null || $groupId === '') {
            return;
        }

        $belongsToUser = MonitorGroup::query()
            ->whereKey($groupId)
            ->where('user_id', $user->getKey())
            ->exists();

        if (! $belongsToUser) {
            throw ValidationException::withMessages([
                'group_id' => 'O grupo informado não existe ou não pertence ao usuário.',
            ]);
        }
    }

    /**
     * Keep ownership, lifecycle state and internal monitoring fields outside
     * of mass assignment. Those are controlled by this service or the engine.
     */
    private function onlyWritableAttributes(array $attributes): array
    {
        return array_intersect_key($attributes, array_flip([
            'group_id',
            'name',
            'description',
            'url',
            'method',
            'headers',
            'request_body',
            'expected_status_codes',
            'interval_seconds',
            'timeout_ms',
        ]));
    }
}
