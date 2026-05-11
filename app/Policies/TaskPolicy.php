<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canViewCrmData();
    }

    public function view(User $user, Task $task): bool
    {
        return $user->canViewCrmData();
    }

    public function create(User $user): bool
    {
        return $user->canManageCrmData();
    }

    public function update(User $user, Task $task): bool
    {
        return $user->canManageCrmData();
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->canManageCrmData();
    }
}
