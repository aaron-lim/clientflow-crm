<?php

namespace App\Domain\Crm\Services;

use App\Models\User;
use RuntimeException;

class DefaultCrmOwner
{
    public function resolve(): User
    {
        $owner = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->orderBy('id')
            ->first()
            ?? User::query()->orderBy('id')->first();

        if (! $owner) {
            throw new RuntimeException('Lead intake requires at least one CRM owner user.');
        }

        return $owner;
    }
}
