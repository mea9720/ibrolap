<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ActivityLog> */
class ActivityLogFactory extends Factory
{
    protected $model = ActivityLog::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => 'product.updated',
            'subject_type' => null,
            'subject_id' => null,
            'description' => null,
            'properties' => null,
            'ip_address' => fake()->ipv4(),
            'created_at' => now(),
        ];
    }
}
