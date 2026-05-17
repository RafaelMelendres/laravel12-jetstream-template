<?php

namespace App\Models;

use App\Concerns\BelongsToCurrentTeam;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * EngagementEvent — append-only behavioural signal. Feeds the Gestor
 * heatmap (US-3) and Wrapped scoring. Retention policy: aggregate-only
 * per LGPD (research D-07).
 */
class EngagementEvent extends Model
{
    use BelongsToCurrentTeam;

    /** @use HasFactory<\Database\Factories\EngagementEventFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'team_id',
        'user_id',
        'event_type',
        'occurred_at',
        'properties',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'properties' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
