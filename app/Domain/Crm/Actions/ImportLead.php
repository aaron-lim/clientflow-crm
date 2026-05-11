<?php

namespace App\Domain\Crm\Actions;

use App\Domain\Crm\Events\LeadImported;
use App\Domain\Crm\Services\DefaultCrmOwner;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ImportLead
{
    public function __construct(private readonly DefaultCrmOwner $owners) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{company: Company, contact: Contact, deal: Deal}
     */
    public function handle(array $data, ?User $user = null): array
    {
        $owner = $this->owners->resolve();

        return DB::transaction(function () use ($data, $owner, $user): array {
            $company = Company::query()->firstOrCreate(
                ['name' => $data['company_name']],
                [
                    'status' => Company::STATUS_LEAD,
                    'owner_id' => $owner->id,
                ],
            );

            $contact = Contact::query()->where('email', $data['email'])->first();

            if ($contact) {
                $contact->fill([
                    'company_id' => $company->id,
                    'first_name' => $data['contact_first_name'],
                    'last_name' => $data['contact_last_name'],
                    'phone' => $data['phone'] ?? $contact->phone,
                ])->save();
            } else {
                $contact = Contact::query()->create([
                    'company_id' => $company->id,
                    'first_name' => $data['contact_first_name'],
                    'last_name' => $data['contact_last_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'owner_id' => $owner->id,
                ]);
            }

            $deal = Deal::query()->create([
                'company_id' => $company->id,
                'contact_id' => $contact->id,
                'title' => $data['deal_title'],
                'value' => $data['deal_value'] ?? 0,
                'stage' => Deal::STAGE_NEW_LEAD,
                'owner_id' => $owner->id,
            ]);

            event(new LeadImported($company, $contact, $deal, $user, [
                'source' => $data['source'],
            ]));

            return [
                'company' => $company,
                'contact' => $contact,
                'deal' => $deal,
            ];
        });
    }
}
