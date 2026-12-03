<?php

namespace Database\\Factories;

use App\\Enums\\MonitorState;
use App\\Enums\\MonitorStatus;
use App\\Models\\Monitor;
use App\\Models\\MonitorGroup;
use App\\Models\\User;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;

/** @extends Factory<Monitor> */
class MonitorFactory extends Factory
{
    protected $model = Monitor::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'group_id' => null,
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'url' => fake()->url(),
            'method' => 'GET',
            'headers' => null,
            'request_body' => null,
            'expected_status_codes' => [200],
            'status' => MonitorStatus::ACTIVE,
            'current_state' => MonitorState::UNKNOWN,
            'interval_seconds' => 60,
            'timeout_ms' => 5000,
            'next_check_at' => null,
            'last_check_at' => null,
            'consecutive_failures' => 0,
            'consecutive_successes' => 0,
        ];
    }

    public function forGroup(MonitorGroup $group): static
    {
        return $this->state(fn () => [
            'user_id' => $group->user_id,
            'group_id' => $group->getKey(),
        ]);
    }
}
