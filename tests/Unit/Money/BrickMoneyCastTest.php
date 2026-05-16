<?php

namespace Tests\Unit\Money;

use App\Casts\BrickMoneyCast;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\TestCase;

class BrickMoneyCastTest extends TestCase
{
    private BrickMoneyCast $cast;

    private Model $fakeModel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cast = new BrickMoneyCast('BRL');
        $this->fakeModel = new class extends Model {};
    }

    public function test_get_converts_integer_minor_units_to_money(): void
    {
        $money = $this->cast->get($this->fakeModel, 'amount', 4990, []);

        $this->assertInstanceOf(Money::class, $money);
        $this->assertSame('49.90', (string) $money->getAmount());
        $this->assertSame('BRL', $money->getCurrency()->getCurrencyCode());
    }

    public function test_get_returns_null_for_null_value(): void
    {
        $this->assertNull($this->cast->get($this->fakeModel, 'amount', null, []));
    }

    public function test_set_accepts_money_instance_in_same_currency(): void
    {
        $money = Money::of('100.00', 'BRL');
        $stored = $this->cast->set($this->fakeModel, 'amount', $money, []);

        $this->assertSame(10000, $stored);
    }

    public function test_set_rejects_money_in_different_currency(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/currency mismatch/');

        $usd = Money::of('100.00', 'USD');
        $this->cast->set($this->fakeModel, 'amount', $usd, []);
    }

    public function test_set_accepts_int_minor_units(): void
    {
        $stored = $this->cast->set($this->fakeModel, 'amount', 4990, []);

        $this->assertSame(4990, $stored);
    }

    public function test_set_accepts_numeric_string(): void
    {
        $stored = $this->cast->set($this->fakeModel, 'amount', '49.90', []);

        $this->assertSame(4990, $stored);
    }

    public function test_set_accepts_float_and_rounds_to_minor_units(): void
    {
        $stored = $this->cast->set($this->fakeModel, 'amount', 49.90, []);

        $this->assertSame(4990, $stored);
    }

    public function test_set_rejects_unsupported_types(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/unsupported value type/');

        $this->cast->set($this->fakeModel, 'amount', ['array'], []);
    }

    public function test_round_trip_preserves_cents_exactly(): void
    {
        $original = Money::of('1234.56', 'BRL');
        $stored = $this->cast->set($this->fakeModel, 'amount', $original, []);
        $loaded = $this->cast->get($this->fakeModel, 'amount', $stored, []);

        $this->assertSame((string) $original->getAmount(), (string) $loaded->getAmount());
        $this->assertSame(
            $original->getCurrency()->getCurrencyCode(),
            $loaded->getCurrency()->getCurrencyCode()
        );
    }

    public function test_allocate_demonstrates_no_centavo_lost_invariant(): void
    {
        // 100,00 split 33/33/34 (classic edge case from
        // contracts/payment-split-resolution C8) — brick/money's
        // largest-remainder allocate guarantees the sum is preserved.
        $gross = Money::of('100.00', 'BRL');
        $parts = $gross->allocate(33, 33, 34);

        $sum = $parts[0]->plus($parts[1])->plus($parts[2]);
        $this->assertTrue($sum->isEqualTo($gross), 'allocation drops a cent');
    }
}
