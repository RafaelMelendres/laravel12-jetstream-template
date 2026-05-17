<?php

namespace App\Models;

use App\Concerns\BelongsToCurrentTeam;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trophy — engagement badge per user. `slug` is the canonical token
 * (first_goal, 30_day_streak, ...). Awarded via the AwardTrophy action.
 */
class Trophy extends Model
{
    use BelongsToCurrentTeam;

    /** @use HasFactory<\Database\Factories\TrophyFactory> */
    use HasFactory;

    public const SLUG_FIRST_GOAL = 'first_goal';

    public const SLUG_30_DAY_STREAK = '30_day_streak';

    public const SLUG_FIRST_EMERGENCY_RESERVE = 'first_emergency_reserve';

    public const SLUG_WRAPPED_FIRST_MONTH = 'wrapped_first_month';

    protected $fillable = [
        'team_id',
        'user_id',
        'slug',
        'earned_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'earned_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
