<?php

namespace Database\\Factories;

use App\\Models\\MonitorGroup;
use App\\Models\\User;
use Illuminate\\Database\\Eloquent\\Factories\\Factory;

/** @extends Factory<MonitorGroup> */
class MonitorGroupFactory extends Factory
{
    protected $model = MonitorGroup::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
