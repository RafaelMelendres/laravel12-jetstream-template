<?php

namespace App\Models;

use App\Concerns\BelongsToCurrentTeam;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * CampaignTag — opaque attribution token attached to signup URLs.
 *
 * - team_id            : owning tenant. SuperAdmin-issued global tags live
 *                        on the Matriz team.
 * - bound_to_user_id   : when set, the tag belongs to a specific Afiliado
 *                        and carries that user's referral attribution.
 * - expires_at         : optional TTL.
 *
 * Multi-tenant scope is applied (Principle I). SuperAdmin operations on
 * tags across tenants must explicitly bypass the scope (audited).
 */
class CampaignTag extends Model
{
    use BelongsToCurrentTeam;

    /** @use HasFactory<\Database\Factories\CampaignTagFactory> */
    use HasFactory;

    protected $fillable = [
        'team_id',
        'code',
        'campaign_label',
        'created_by_user_id',
        'bound_to_user_id',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function boundToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bound_to_user_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isAffiliateBound(): bool
    {
        return $this->bound_to_user_id !== null;
    }
}
