<?php

namespace App\Domain\Crm\Actions;

use App\Models\Company;

class UpdateCompany
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Company $company, array $data): Company
    {
        $company->update($data);

        return $company;
    }
}
