<?php

namespace App\Models;

use App\Concerns\BelongsToCurrentTeam;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Parcelamento — credit-installment purchase split into N transactions.
 * Edits/deletes on a member Transaction trigger the "esta parcela / esta
 * + futuras" choice modal (FR-009).
 */
class ParcelamentoGroup extends Model
{
    use BelongsToCurrentTeam;

    /** @use HasFactory<\Database\Factories\ParcelamentoGroupFactory> */
    use HasFactory;

    protected $fillable = [
        'team_id',
        'user_id',
        'description',
        'total_installments',
        'installment_amount_cents',
        'total_amount_cents',
        'purchased_at',
        'category_id',
    ];

    protected function casts(): array
    {
        return [
            'total_installments' => 'integer',
            'installment_amount_cents' => 'integer',
            'total_amount_cents' => 'integer',
            'purchased_at' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** @return Attribute<Money, never> */
    protected function installmentAmount(): Attribute
    {
        return Attribute::get(fn (): Money => Money::ofMinor($this->installment_amount_cents, 'BRL'));
    }

    /** @return Attribute<Money, never> */
    protected function totalAmount(): Attribute
    {
        return Attribute::get(fn (): Money => Money::ofMinor($this->total_amount_cents, 'BRL'));
    }
}
