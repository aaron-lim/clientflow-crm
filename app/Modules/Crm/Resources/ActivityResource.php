<?php

namespace App\Modules\Crm\Resources;

use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin Activity
 */
class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => $this->whenLoaded('user', fn (): ?array => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'role' => $this->user->role,
            ] : null),
            'subject' => [
                'type' => Str::of(class_basename($this->subject_type))->snake()->toString(),
                'id' => $this->subject_id,
                'label' => $this->subjectLabel(),
            ],
            'action' => $this->action,
            'description' => $this->description,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function subjectLabel(): ?string
    {
        if (! $this->relationLoaded('subject') || ! $this->subject) {
            return null;
        }

        $label = $this->subject->name
            ?? $this->subject->title
            ?? trim((string) (($this->subject->first_name ?? '').' '.($this->subject->last_name ?? '')));

        return $label !== '' ? $label : null;
    }
}
