<?php

namespace FintechLiveCoding\Task20;

use PHPUnit\Framework\TestCase;

class Task20Test extends TestCase
{
    private MultiCurrencyWallet $wallet;
    private ExchangeRateProvider $rates;

    protected function setUp(): void
    {
        $this->wallet = new MultiCurrencyWallet();
        $this->rates = new class implements ExchangeRateProvider {
            public function getRate(string $from, string $to): string
            {
                $rates = [
                    'USD' => ['EUR' => '0.92', 'GBP' => '0.79'],
                    'EUR' => ['USD' => '1.09', 'GBP' => '0.86'],
                    'GBP' => ['USD' => '1.27', 'EUR' => '1.16'],
                ];
                return $rates[$from][$to] ?? '1.0';
            }
        };
    }

    public function test_deposit_increases_balance(): void
    {
        $this->wallet->deposit('w1', new Money(10000, 'USD'));
        $balances = $this->wallet->getBalances('w1');

        self::assertCount(1, $balances);
        self::assertSame('USD', $balances[0]['currency']);
        self::assertSame(10000, $balances[0]['amount']);
    }

    public function test_withdraw_decreases_balance(): void
    {
        $this->wallet->deposit('w1', new Money(10000, 'USD'));
        $this->wallet->withdraw('w1', new Money(4000, 'USD'), 0);

        $balances = $this->wallet->getBalances('w1');
        self::assertSame(6000, $balances[0]['amount']);
    }

    public function test_insufficient_funds_throws(): void
    {
        $this->wallet->deposit('w1', new Money(1000, 'USD'));
        $this->expectException(InsufficientFundsException::class);
        $this->wallet->withdraw('w1', new Money(5000, 'USD'), 0);
    }

    public function test_version_conflict_throws(): void
    {
        $this->wallet->deposit('w1', new Money(10000, 'USD'));
        $this->wallet->withdraw('w1', new Money(1000, 'USD'), 0);

        $this->expectException(VersionConflictException::class);
        $this->wallet->withdraw('w1', new Money(1000, 'USD'), 0);
    }

    public function test_multi_currency_deposits(): void
    {
        $this->wallet->deposit('w1', new Money(10000, 'USD'));
        $this->wallet->deposit('w1', new Money(5000, 'EUR'));

        $balances = $this->wallet->getBalances('w1');
        self::assertCount(2, $balances);
    }

    public function test_total_in_base_currency(): void
    {
        $this->wallet->deposit('w1', new Money(10000, 'USD'));
        $this->wallet->deposit('w1', new Money(5000, 'EUR'));

        $total = $this->wallet->getTotalInBaseCurrency('w1', 'USD', $this->rates);
        self::assertGreaterThan(10000, $total->amount);
    }

    public function test_different_decimal_places(): void
    {
        $this->wallet->deposit('w1', new Money(500, 'JPY'));
        $balances = $this->wallet->getBalances('w1');

        self::assertSame('JPY', $balances[0]['currency']);
        self::assertSame(500, $balances[0]['amount']);
    }

    public function test_empty_wallet_returns_empty_balances(): void
    {
        self::assertEmpty($this->wallet->getBalances('nonexistent'));
    }

    // ─── PHP Language: readonly, __toString, __serialize ───────────────

    public function test_money_has_readonly_properties(): void
    {
        $money = new Money(1000, 'USD');
        self::assertSame(1000, $money->amount);
        self::assertSame('USD', $money->currency);
    }

    public function test_money_to_string(): void
    {
        $money = new Money(12345, 'USD');
        self::assertSame('123.45 USD', (string)$money);
    }

    public function test_money_serialize_roundtrip(): void
    {
        $original = new Money(9999, 'EUR');
        $serialized = serialize($original);
        $restored = unserialize($serialized);

        self::assertSame($original->amount, $restored->amount);
        self::assertSame($original->currency, $restored->currency);
    }

    public function test_money_jpy_to_string(): void
    {
        $money = new Money(500, 'JPY');
        self::assertSame('500 JPY', (string)$money);
    }
}
