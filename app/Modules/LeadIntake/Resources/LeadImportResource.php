<?php

namespace App\Modules\LeadIntake\Resources;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin array{company: Company, contact: Contact, deal: Deal}
 */
class LeadImportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Company $company */
        $company = $this->resource['company'];
        /** @var Contact $contact */
        $contact = $this->resource['contact'];
        /** @var Deal $deal */
        $deal = $this->resource['deal'];

        return [
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'status' => $company->status,
            ],
            'contact' => [
                'id' => $contact->id,
                'first_name' => $contact->first_name,
                'last_name' => $contact->last_name,
                'email' => $contact->email,
                'phone' => $contact->phone,
            ],
            'deal' => [
                'id' => $deal->id,
                'title' => $deal->title,
                'value' => $deal->value,
                'stage' => $deal->stage,
            ],
        ];
    }
}
