<?php

namespace App\Domain\Crm\Events;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LeadImported
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public Company $company,
        public Contact $contact,
        public Deal $deal,
        public ?User $user = null,
        public array $metadata = [],
    ) {}
}
