<?php

namespace App\Policies;

use App\Models\Deal;
use App\Models\User;

class DealPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canViewCrmData();
    }

    public function view(User $user, Deal $deal): bool
    {
        return $user->canViewCrmData();
    }

    public function create(User $user): bool
    {
        return $user->canManageCrmData();
    }

    public function update(User $user, Deal $deal): bool
    {
        return $user->canManageCrmData();
    }

    public function delete(User $user, Deal $deal): bool
    {
        return $user->canManageCrmData();
    }
}
