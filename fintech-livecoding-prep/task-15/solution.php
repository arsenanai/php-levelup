<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task15;

enum AccountType
{
    case ASSET;
    case LIABILITY;
    case EQUITY;
    case REVENUE;
    case EXPENSE;

    public function isDebitNormal(): bool
    {
        return match ($this) {
            self::ASSET, self::EXPENSE => true,
            self::LIABILITY, self::EQUITY, self::REVENUE => false,
        };
    }
}

class ImbalancedTransactionException extends \RuntimeException {}

class Money
{
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
    ) {}

    public function __toString(): string
    {
        $decimals = match ($this->currency) {
            'JPY', 'KRW', 'VND' => 0,
            'BHD', 'JOD', 'KWD', 'OMR' => 3,
            default => 2,
        };
        if ($decimals === 0) {
            return (string) $this->amount . ' ' . $this->currency;
        }
        $divisor = 10 ** $decimals;
        $whole = intdiv($this->amount, $divisor);
        $fraction = abs($this->amount % $divisor);
        return sprintf('%d.%0' . $decimals . 'd %s', $whole, $fraction, $this->currency);
    }

    public function __debugInfo(): array
    {
        return ['amount' => $this->amount, 'currency' => $this->currency];
    }
}

class JournalEntry
{
    public function __construct(
        public readonly string $description,
        public readonly array $debits,
        public readonly array $credits,
    ) {}

    public function __clone(): void
    {
        throw new \RuntimeException('JournalEntry cannot be cloned');
    }
}

class LedgerTransaction {
    public function __construct(
        public readonly JournalEntry $entry,
        public readonly \DateTimeImmutable $timestamp
    ) {}
}

class DoubleEntryLedger
{
    private array $accounts = [];
    /** @var LedgerTransaction[] */
    private array $transactions = [];

    public function createAccount(string $accountId, AccountType $type): void
    {
        $this->accounts[$accountId] = $type;
    }

    public function postEntry(JournalEntry $entry, ?\DateTimeImmutable $timestamp = null): void
    {
        $totalDebits = 0;
        $totalCredits = 0;

        foreach ($entry->debits as $d) {
            if (!isset($this->accounts[$d['accountId']])) {
                throw new \RuntimeException('Account not found: ' . $d['accountId']);
            }
            $totalDebits += $d['amount']->amount;
        }
        foreach ($entry->credits as $c) {
            if (!isset($this->accounts[$c['accountId']])) {
                throw new \RuntimeException('Account not found: ' . $c['accountId']);
            }
            $totalCredits += $c['amount']->amount;
        }

        if ($totalDebits !== $totalCredits) {
            throw new ImbalancedTransactionException('Debits must equal credits');
        }

        $this->transactions[] = new LedgerTransaction($entry, $timestamp ?? new \DateTimeImmutable());
    }

    public function getAccountBalance(string $accountId, ?\DateTimeImmutable $asOf = null): Money
    {
        if (!isset($this->accounts[$accountId])) {
            throw new \RuntimeException('Account not found');
        }

        $type = $this->accounts[$accountId];
        $net = 0;

        foreach ($this->transactions as $tx) {
            if ($asOf !== null && $tx->timestamp > $asOf) {
                continue;
            }

            foreach ($tx->entry->debits as $d) {
                if ($d['accountId'] === $accountId) {
                    $net += $d['amount']->amount;
                }
            }
            foreach ($tx->entry->credits as $c) {
                if ($c['accountId'] === $accountId) {
                    $net -= $c['amount']->amount;
                }
            }
        }

        if (!$type->isDebitNormal()) {
            $net = -$net;
        }

        return new Money($net, 'USD');
    }

    public function getTrialBalance(): array
    {
        $result = [];
        foreach ($this->accounts as $id => $type) {
            $balance = $this->getAccountBalance($id);
            // Trial balance usually shows net debit as positive, net credit as negative
            // to ensure they sum to zero. 
            // So we bypass the "normal side" display logic for trial balance.
            $rawNet = 0;
            foreach ($this->transactions as $tx) {
                foreach ($tx->entry->debits as $d) {
                    if ($d['accountId'] === $id) $rawNet += $d['amount']->amount;
                }
                foreach ($tx->entry->credits as $c) {
                    if ($c['accountId'] === $id) $rawNet -= $c['amount']->amount;
                }
            }
            $result[] = ['accountId' => $id, 'type' => $type, 'balance' => $rawNet];
        }
        return $result;
    }

    public function reverseEntry(JournalEntry $entry, ?\DateTimeImmutable $timestamp = null): JournalEntry
    {
        $reversal = new JournalEntry(
            'Reversal: ' . $entry->description,
            $entry->credits,
            $entry->debits,
        );
        $this->postEntry($reversal, $timestamp);
        return $reversal;
    }

    public function getBalancesAsOf(\DateTimeImmutable $date): array
    {
        $result = [];
        foreach ($this->accounts as $id => $type) {
            $balance = $this->getAccountBalance($id, $date);
            $result[] = ['accountId' => $id, 'type' => $type, 'balance' => $balance->amount];
        }
        return $result;
    }
}
