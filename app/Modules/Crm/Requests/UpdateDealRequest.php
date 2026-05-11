<?php

namespace App\Modules\Crm\Requests;

use App\Domain\Crm\Validation\CrmRelationRules;
use App\Models\Deal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canManageCrmData();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'contact_id' => [
                'nullable',
                'integer',
                CrmRelationRules::contactBelongsToCompany($this->input('company_id')),
            ],
            'title' => ['required', 'string', 'max:255'],
            'value' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'stage' => ['required', Rule::in(Deal::stages())],
            'expected_close_date' => ['nullable', 'date'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
