<?php

namespace App\Domain\Crm\Events;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CompanyCreated
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Company $company,
        public ?User $user = null,
    ) {}
}
