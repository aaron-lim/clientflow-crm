<?php

namespace App\Models;

use Database\Factories\DealFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'contact_id', 'title', 'value', 'stage', 'expected_close_date', 'owner_id', 'notes'])]
class Deal extends Model
{
    /** @use HasFactory<DealFactory> */
    use HasFactory;

    public const string STAGE_NEW_LEAD = 'new_lead';

    public const string STAGE_CONTACTED = 'contacted';

    public const string STAGE_PROPOSAL_SENT = 'proposal_sent';

    public const string STAGE_NEGOTIATION = 'negotiation';

    public const string STAGE_WON = 'won';

    public const string STAGE_LOST = 'lost';

    /**
     * @return array<int, string>
     */
    public static function stages(): array
    {
        return [
            self::STAGE_NEW_LEAD,
            self::STAGE_CONTACTED,
            self::STAGE_PROPOSAL_SENT,
            self::STAGE_NEGOTIATION,
            self::STAGE_WON,
            self::STAGE_LOST,
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'expected_close_date' => 'date',
        ];
    }
}
