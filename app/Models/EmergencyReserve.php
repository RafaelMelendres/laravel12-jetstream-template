<?php

namespace App\Models;

use App\Concerns\BelongsToCurrentTeam;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Emergency reserve — one per user. The wizard creates this alongside
 * the first Goal so the user always has a safety bucket.
 */
class EmergencyReserve extends Model
{
    use BelongsToCurrentTeam;

    /** @use HasFactory<\Database\Factories\EmergencyReserveFactory> */
    use HasFactory;

    protected $fillable = [
        'team_id',
        'user_id',
        'target_amount_cents',
        'accumulated_amount_cents',
    ];

    protected function casts(): array
    {
        return [
            'target_amount_cents' => 'integer',
            'accumulated_amount_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
}
