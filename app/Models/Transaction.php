<?php

namespace App\Models;

use App\Concerns\BelongsToCurrentTeam;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transaction — single income or expense event. Mutations cascade into
 * MonthlyClose recomputation for every month >= occurred_at (FR-008).
 */
class Transaction extends Model
{
    use BelongsToCurrentTeam;

    /** @use HasFactory<\Database\Factories\TransactionFactory> */
    use HasFactory;

    public const KIND_INCOME = 'income';

    public const KIND_EXPENSE = 'expense';

    protected $fillable = [
        'team_id',
        'user_id',
        'kind',
        'amount_cents',
        'occurred_at',
        'category_id',
        'parcelamento_group_id',
        'installment_number',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'installment_number' => 'integer',
            'occurred_at' => 'date',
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

    /** @return BelongsTo<ParcelamentoGroup, $this> */
    public function parcelamentoGroup(): BelongsTo
    {
        return $this->belongsTo(ParcelamentoGroup::class);
    }

    public function isIncome(): bool
    {
        return $this->kind === self::KIND_INCOME;
    }

    public function isExpense(): bool
    {
        return $this->kind === self::KIND_EXPENSE;
    }

    public function isParcelamento(): bool
    {
        return $this->parcelamento_group_id !== null;
    }

    /** @return Attribute<Money, never> */
    protected function amount(): Attribute
    {
        return Attribute::get(fn (): Money => Money::ofMinor($this->amount_cents, 'BRL'));
    }
}
