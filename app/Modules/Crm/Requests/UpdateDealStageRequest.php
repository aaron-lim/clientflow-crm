<?php

namespace App\Modules\Crm\Requests;

use App\Models\Deal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDealStageRequest extends FormRequest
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
            'stage' => ['required', Rule::in(Deal::stages())],
        ];
    }
}
