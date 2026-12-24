<?php

namespace FintechLiveCoding\Task15;

use PHPUnit\Framework\TestCase;

class Task15Test extends TestCase
{
    private DoubleEntryLedger $ledger;

    protected function setUp(): void
    {
        $this->ledger = new DoubleEntryLedger();
        $this->ledger->createAccount('cash', AccountType::ASSET);
        $this->ledger->createAccount('revenue', AccountType::REVENUE);
        $this->ledger->createAccount('receivables', AccountType::ASSET);
        $this->ledger->createAccount('equity', AccountType::EQUITY);
    }

    public function test_posts_balanced_entry(): void
    {
        $entry = new JournalEntry('Sale', [
            ['accountId' => 'cash', 'amount' => new Money(10000, 'USD')],
        ], [
            ['accountId' => 'revenue', 'amount' => new Money(10000, 'USD')],
        ]);

        $this->ledger->postEntry($entry);
        self::assertSame(10000, $this->ledger->getAccountBalance('cash')->amount);
    }

    public function test_throws_on_imbalanced_entry(): void
    {
        $this->expectException(ImbalancedTransactionException::class);

        $entry = new JournalEntry('Bad', [
            ['accountId' => 'cash', 'amount' => new Money(10000, 'USD')],
        ], [
            ['accountId' => 'revenue', 'amount' => new Money(9000, 'USD')],
        ]);

        $this->ledger->postEntry($entry);
    }

    public function test_asset_balance_is_positive(): void
    {
        $entry = new JournalEntry('Deposit', [
            ['accountId' => 'cash', 'amount' => new Money(5000, 'USD')],
        ], [
            ['accountId' => 'equity', 'amount' => new Money(5000, 'USD')],
        ]);

        $this->ledger->postEntry($entry);
        self::assertSame(5000, $this->ledger->getAccountBalance('cash')->amount);
    }

    public function test_revenue_balance_is_positive_normal(): void
    {
        $entry = new JournalEntry('Sale', [
            ['accountId' => 'cash', 'amount' => new Money(3000, 'USD')],
        ], [
            ['accountId' => 'revenue', 'amount' => new Money(3000, 'USD')],
        ]);

        $this->ledger->postEntry($entry);
        // Revenue is Credit-normal, so a Credit of 3000 should show as 3000
        self::assertSame(3000, $this->ledger->getAccountBalance('revenue')->amount);
    }

    public function test_get_balances_as_of(): void
    {
        $this->ledger->createAccount('liability', AccountType::LIABILITY);
        
        $date1 = new \DateTimeImmutable('2026-01-01');
        $entry1 = new JournalEntry('Initial', [
            ['accountId' => 'cash', 'amount' => new Money(1000, 'USD')],
        ], [
            ['accountId' => 'equity', 'amount' => new Money(1000, 'USD')],
        ]);
        $this->ledger->postEntry($entry1, $date1);

        $date2 = new \DateTimeImmutable('2026-02-01');
        $entry2 = new JournalEntry('Later', [
            ['accountId' => 'cash', 'amount' => new Money(500, 'USD')],
        ], [
            ['accountId' => 'liability', 'amount' => new Money(500, 'USD')],
        ]);
        $this->ledger->postEntry($entry2, $date2);

        // Balance as of 2026-01-15 should only include entry1
        $balances = $this->ledger->getBalancesAsOf(new \DateTimeImmutable('2026-01-15'));
        
        $cashBalance = 0;
        foreach ($balances as $b) {
            if ($b['accountId'] === 'cash') $cashBalance = $b['balance'];
        }
        self::assertSame(1000, $cashBalance);

        // Balance as of 2026-02-15 should include both
        $balances2 = $this->ledger->getBalancesAsOf(new \DateTimeImmutable('2026-02-15'));
        $cashBalance2 = 0;
        foreach ($balances2 as $b) {
            if ($b['accountId'] === 'cash') $cashBalance2 = $b['balance'];
        }
        self::assertSame(1500, $cashBalance2);
    }

    public function test_trial_balance_sums_to_zero(): void
    {
        $entry = new JournalEntry('Sale', [
            ['accountId' => 'cash', 'amount' => new Money(1000, 'USD')],
        ], [
            ['accountId' => 'revenue', 'amount' => new Money(1000, 'USD')],
        ]);
        $this->ledger->postEntry($entry);

        $trial = $this->ledger->getTrialBalance();
        $total = 0;
        foreach ($trial as $row) {
            $total += $row['balance'];
        }
        self::assertSame(0, $total);
    }

    public function test_throws_on_nonexistent_account(): void
    {
        $this->expectException(\RuntimeException::class);

        $entry = new JournalEntry('Bad', [
            ['accountId' => 'ghost', 'amount' => new Money(100, 'USD')],
        ], [
            ['accountId' => 'revenue', 'amount' => new Money(100, 'USD')],
        ]);
        $this->ledger->postEntry($entry);
    }

    public function test_multiple_debits_and_credits(): void
    {
        $entry = new JournalEntry('Split', [
            ['accountId' => 'cash', 'amount' => new Money(600, 'USD')],
            ['accountId' => 'receivables', 'amount' => new Money(400, 'USD')],
        ], [
            ['accountId' => 'revenue', 'amount' => new Money(1000, 'USD')],
        ]);

        $this->ledger->postEntry($entry);
        self::assertSame(600, $this->ledger->getAccountBalance('cash')->amount);
        self::assertSame(400, $this->ledger->getAccountBalance('receivables')->amount);
        self::assertSame(1000, $this->ledger->getAccountBalance('revenue')->amount);
    }

    // ─── PHP Language: Magic methods ───────────────────────────────────

    public function test_money_to_string(): void
    {
        $money = new Money(12345, 'USD');
        self::assertSame('123.45 USD', (string)$money);
    }

    public function test_money_jpy_to_string(): void
    {
        $money = new Money(500, 'JPY');
        self::assertSame('500 JPY', (string)$money);
    }

    public function test_money_zero_to_string(): void
    {
        $money = new Money(0, 'EUR');
        self::assertSame('0.00 EUR', (string)$money);
    }

    public function test_journal_entry_cannot_be_cloned(): void
    {
        $entry = new JournalEntry('Test', [
            ['accountId' => 'cash', 'amount' => new Money(100, 'USD')],
        ], [
            ['accountId' => 'revenue', 'amount' => new Money(100, 'USD')],
        ]);

        $this->expectException(\RuntimeException::class);
        $clone = clone $entry;
    }
}
