<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    /**
     * @param  array<string, mixed>|null  $properties
     */
    public function record(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        ?array $properties = null,
        ?User $user = null,
        ?string $ipAddress = null,
    ): ActivityLog {
        $user ??= Auth::user();

        if ($ipAddress === null && app()->bound('request')) {
            $ipAddress = request()->ip();
        }

        return ActivityLog::query()->create([
            'user_id' => $user?->getKey(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $properties,
            'ip_address' => $ipAddress,
            'created_at' => CarbonImmutable::now('UTC'),
        ]);
    }
}
