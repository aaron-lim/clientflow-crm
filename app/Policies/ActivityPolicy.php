<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canViewCrmData();
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->canViewCrmData();
    }
}
