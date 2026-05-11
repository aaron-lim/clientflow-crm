<?php

namespace App\Modules\LeadIntake\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'contact_first_name' => ['required', 'string', 'max:255'],
            'contact_last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'deal_title' => ['required', 'string', 'max:255'],
            'deal_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'source' => ['required', 'string', 'max:100'],
        ];
    }
}
