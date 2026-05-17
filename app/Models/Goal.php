<?php

namespace App\Models;

use App\Concerns\BelongsToCurrentTeam;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * User savings goal — accumulates progress toward a target. Archived
 * via `archived_at` (soft archive) so historical Wrapped snapshots
 * keep referencing it.
 */
class Goal extends Model
{
    use BelongsToCurrentTeam;

    /** @use HasFactory<\Database\Factories\GoalFactory> */
    use HasFactory;

    protected $fillable = [
        'team_id',
        'user_id',
        'name',
        'target_amount_cents',
        'accumulated_amount_cents',
        'due_date',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'target_amount_cents' => 'integer',
            'accumulated_amount_cents' => 'integer',
            'due_date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function progressPercent(): float
    {
        if ($this->target_amount_cents <= 0) {
            return 0.0;
        }

        return min(100.0, ($this->accumulated_amount_cents / $this->target_amount_cents) * 100);
    }

    /** @return Attribute<Money, never> */
    protected function targetAmount(): Attribute
    {
        return Attribute::get(fn (): Money => Money::ofMinor($this->target_amount_cents, 'BRL'));
    }

    /** @return Attribute<Money, never> */
    protected function accumulatedAmount(): Attribute
    {
        return Attribute::get(fn (): Money => Money::ofMinor($this->accumulated_amount_cents, 'BRL'));
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
