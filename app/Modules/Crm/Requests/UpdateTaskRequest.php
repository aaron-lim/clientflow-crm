<?php

namespace App\Modules\Crm\Requests;

use App\Domain\Crm\Validation\CrmRelationRules;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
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
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'contact_id' => [
                'nullable',
                'integer',
                CrmRelationRules::optionalContactBelongsToCompany($this->input('company_id')),
            ],
            'deal_id' => [
                'nullable',
                'integer',
                CrmRelationRules::optionalDealMatchesSubjects($this->input('company_id'), $this->input('contact_id')),
            ],
            'assigned_to' => ['sometimes', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', Rule::in(Task::priorities())],
            'status' => ['required', Rule::in(Task::statuses())],
        ];
    }
}
