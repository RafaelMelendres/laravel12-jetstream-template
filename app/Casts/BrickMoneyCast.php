<?php

namespace App\Casts;

use Brick\Money\Money;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Cast for storing money as integer minor units (centavos) in a BIGINT column
 * and exposing `Brick\Money\Money` in the model. Sustains SC-001 by routing
 * every monetary calculation through `brick/money` allocation rules
 * (research D-06).
 *
 * Defaults to BRL. To override per-column, configure casts like
 * `'amount' => BrickMoneyCast::class.':USD'`.
 *
 * @implements CastsAttributes<Money, Money|int|string|float|null>
 */
class BrickMoneyCast implements CastsAttributes
{
    public function __construct(protected string $currency = 'BRL') {}

    /**
     * BIGINT minor units → Money.
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Money
    {
        if ($value === null) {
            return null;
        }

        return Money::ofMinor((int) $value, $this->currency);
    }

    /**
     * Money | int | string | float → BIGINT minor units.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?int
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof Money) {
            $this->assertSameCurrency($value);

            return (int) $value->getMinorAmount()->toInt();
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) || is_float($value)) {
            return (int) Money::of((string) $value, $this->currency)
                ->getMinorAmount()
                ->toInt();
        }

        throw new \InvalidArgumentException(
            'BrickMoneyCast: unsupported value type for column "'.$key.
            '" — expected Money | int (centavos) | numeric string | float.'
        );
    }

    protected function assertSameCurrency(Money $value): void
    {
        if ($value->getCurrency()->getCurrencyCode() !== $this->currency) {
            throw new \InvalidArgumentException(
                'BrickMoneyCast: currency mismatch — column expects '.$this->currency.
                ', got '.$value->getCurrency()->getCurrencyCode().'.'
            );
        }
    }
}
