<?php

namespace App\Domain\Crm\Services;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(?User $user, Model $subject, string $action, string $description, ?array $metadata = null): Activity
    {
        return Activity::query()->create([
            'user_id' => $user?->id,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}
