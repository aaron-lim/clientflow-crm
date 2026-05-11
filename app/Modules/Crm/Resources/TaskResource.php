<?php

namespace App\Modules\Crm\Resources;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Task
 */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company' => $this->whenLoaded('company', fn (): ?array => $this->company ? [
                'id' => $this->company->id,
                'name' => $this->company->name,
            ] : null),
            'contact' => $this->whenLoaded('contact', fn (): ?array => $this->contact ? [
                'id' => $this->contact->id,
                'first_name' => $this->contact->first_name,
                'last_name' => $this->contact->last_name,
                'email' => $this->contact->email,
            ] : null),
            'deal' => $this->whenLoaded('deal', fn (): ?array => $this->deal ? [
                'id' => $this->deal->id,
                'title' => $this->deal->title,
                'stage' => $this->deal->stage,
            ] : null),
            'assigned_to' => $this->whenLoaded('assignedTo', fn (): array => [
                'id' => $this->assignedTo->id,
                'name' => $this->assignedTo->name,
                'email' => $this->assignedTo->email,
                'role' => $this->assignedTo->role,
            ]),
            'title' => $this->title,
            'description' => $this->description,
            'due_date' => $this->due_date?->toDateString(),
            'priority' => $this->priority,
            'status' => $this->status,
            'completed_at' => $this->completed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
