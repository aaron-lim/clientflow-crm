<?php

namespace App\Models;

use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['user_id', 'subject_type', 'subject_id', 'action', 'description', 'metadata'])]
class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use HasFactory;

    public const string ACTION_COMPANY_CREATED = 'company.created';

    public const string ACTION_CONTACT_CREATED = 'contact.created';

    public const string ACTION_DEAL_CREATED = 'deal.created';

    public const string ACTION_DEAL_STAGE_CHANGED = 'deal.stage_changed';

    public const string ACTION_TASK_COMPLETED = 'task.completed';

    public const string ACTION_LEAD_IMPORTED = 'lead.imported';

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }
}
