<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canViewCrmData();
    }

    public function view(User $user, Company $company): bool
    {
        return $user->canViewCrmData();
    }

    public function create(User $user): bool
    {
        return $user->canManageCrmData();
    }

    public function update(User $user, Company $company): bool
    {
        return $user->canManageCrmData();
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->canManageCrmData();
    }
}
