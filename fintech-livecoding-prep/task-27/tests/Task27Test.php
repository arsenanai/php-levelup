<?php

namespace FintechLiveCoding\Task27;

use PHPUnit\Framework\TestCase;

class Task27Test extends TestCase
{
    private RunningBalanceCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new RunningBalanceCalculator();
    }

    public function test_single_credit(): void
    {
        $this->calc->addTransaction(new Transaction('t1', 'credit', 1000, new \DateTimeImmutable('2026-06-01 10:00:00')));
        $statement = $this->calc->getFullStatement();

        self::assertCount(1, $statement);
        self::assertSame(1000, $statement[0]['running_balance']);
    }

    public function test_running_balance_accumulates(): void
    {
        $this->calc->addTransaction(new Transaction('t1', 'credit', 1000, new \DateTimeImmutable('2026-06-01 10:00:00')));
        $this->calc->addTransaction(new Transaction('t2', 'debit', 300, new \DateTimeImmutable('2026-06-01 11:00:00')));
        $this->calc->addTransaction(new Transaction('t3', 'credit', 500, new \DateTimeImmutable('2026-06-01 12:00:00')));

        $statement = $this->calc->getFullStatement();

        self::assertCount(3, $statement);
        self::assertSame(1000, $statement[0]['running_balance']);
        self::assertSame(700, $statement[1]['running_balance']);
        self::assertSame(1200, $statement[2]['running_balance']);
    }

    public function test_get_balance_as_of(): void
    {
        $this->calc->addTransaction(new Transaction('t1', 'credit', 1000, new \DateTimeImmutable('2026-06-01 10:00:00')));
        $this->calc->addTransaction(new Transaction('t2', 'credit', 500, new \DateTimeImmutable('2026-06-01 12:00:00')));

        $balance = $this->calc->getRunningBalance(new \DateTimeImmutable('2026-06-01 11:00:00'));
        self::assertSame(1000, $balance);
    }

    public function test_get_balance_after_all(): void
    {
        $this->calc->addTransaction(new Transaction('t1', 'credit', 1000, new \DateTimeImmutable('2026-06-01 10:00:00')));
        $this->calc->addTransaction(new Transaction('t2', 'debit', 400, new \DateTimeImmutable('2026-06-01 11:00:00')));

        $balance = $this->calc->getRunningBalance(new \DateTimeImmutable('2026-06-02 00:00:00'));
        self::assertSame(600, $balance);
    }

    public function test_daily_balances(): void
    {
        $this->calc->addTransaction(new Transaction('t1', 'credit', 1000, new \DateTimeImmutable('2026-06-01 10:00:00')));
        $this->calc->addTransaction(new Transaction('t2', 'debit', 300, new \DateTimeImmutable('2026-06-02 10:00:00')));

        $daily = $this->calc->getDailyBalances(
            new \DateTimeImmutable('2026-06-01'),
            new \DateTimeImmutable('2026-06-03')
        );

        self::assertCount(3, $daily);
        self::assertSame(1000, $daily[0]['balance']);
        self::assertSame(700, $daily[1]['balance']);
        self::assertSame(700, $daily[2]['balance']);
    }

    public function test_empty_returns_empty_statement(): void
    {
        self::assertEmpty($this->calc->getFullStatement());
    }

    public function test_empty_balance_is_zero(): void
    {
        self::assertSame(0, $this->calc->getRunningBalance(new \DateTimeImmutable('2026-06-01')));
    }

    public function test_handles_out_of_order_transactions(): void
    {
        $this->calc->addTransaction(new Transaction('t2', 'credit', 500, new \DateTimeImmutable('2026-06-01 12:00:00')));
        $this->calc->addTransaction(new Transaction('t1', 'credit', 1000, new \DateTimeImmutable('2026-06-01 10:00:00')));

        $statement = $this->calc->getFullStatement();
        
        self::assertCount(2, $statement);
        self::assertSame('t1', $statement[0]['tx_id'], 'Should be sorted by createdAt');
        self::assertSame(1000, $statement[0]['running_balance']);
        self::assertSame(1500, $statement[1]['running_balance']);
    }
}
