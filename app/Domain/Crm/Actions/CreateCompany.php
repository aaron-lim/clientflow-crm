<?php

namespace App\Domain\Crm\Actions;

use App\Domain\Crm\Events\CompanyCreated;
use App\Models\Company;
use App\Models\User;

class CreateCompany
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $owner): Company
    {
        $data['owner_id'] ??= $owner->id;

        $company = Company::query()->create($data);

        event(new CompanyCreated($company, $owner));

        return $company;
    }
}
