<?php

namespace FintechLiveCoding\Task11;

use PHPUnit\Framework\TestCase;

class Task11Test extends TestCase
{
    private OptimisticLedger $ledger;

    protected function setUp(): void
    {
        $this->ledger = new OptimisticLedger();
        $this->ledger->createAccount('acc_123');
    }

    public function test_credit_succeeds_with_correct_version(): void
    {
        $result = $this->ledger->credit('acc_123', 1000, 0);
        self::assertEquals(1000, $result->balance);
        self::assertEquals(1, $result->version);
    }

    public function test_debit_succeeds_with_correct_version(): void
    {
        $this->ledger->credit('acc_123', 2000, 0);
        $result = $this->ledger->debit('acc_123', 500, 1);
        self::assertEquals(1500, $result->balance);
        self::assertEquals(2, $result->version);
    }

    public function test_throws_on_version_conflict(): void
    {
        $this->ledger->credit('acc_123', 1000, 0);
        $this->expectException(VersionConflictException::class);
        $this->ledger->credit('acc_123', 500, 0);
    }

    public function test_insufficient_funds_throws(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->ledger->debit('acc_123', 100, 0);
    }

    public function test_version_increments_monotonically(): void
    {
        $v1 = $this->ledger->credit('acc_123', 100, 0);
        $v2 = $this->ledger->credit('acc_123', 200, 1);
        $v3 = $this->ledger->debit('acc_123', 50, 2);

        self::assertEquals(1, $v1->version);
        self::assertEquals(2, $v2->version);
        self::assertEquals(3, $v3->version);
    }

    public function test_get_balance_returns_current_state(): void
    {
        $this->ledger->credit('acc_123', 1000, 0);
        $state = $this->ledger->getBalance('acc_123');
        self::assertEquals(1000, $state['balance']);
        self::assertEquals(1, $state['version']);
    }

    public function test_nonexistent_account_throws(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->ledger->credit('ghost', 100, 0);
    }

    public function test_multiple_sequential_operations(): void
    {
        $this->ledger->credit('acc_123', 1000, 0);
        $this->ledger->credit('acc_123', 500, 1);
        $this->ledger->debit('acc_123', 200, 2);

        $state = $this->ledger->getBalance('acc_123');
        self::assertEquals(1300, $state['balance']);
    }
}
