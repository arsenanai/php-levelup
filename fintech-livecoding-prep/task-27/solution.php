<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task27;

class Transaction
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly int $amount,
        public readonly \DateTimeImmutable $createdAt,
    ) {}
}

class RunningBalanceCalculator
{
    /** @var Transaction[] */
    private array $transactions = [];
    private bool $isSorted = true;

    public function addTransaction(Transaction $tx): void
    {
        if (!empty($this->transactions) && end($this->transactions)->createdAt > $tx->createdAt) {
            $this->isSorted = false;
        }
        $this->transactions[] = $tx;
    }

    private function ensureSorted(): void
    {
        if (!$this->isSorted) {
            usort($this->transactions, fn($a, $b) => $a->createdAt <=> $b->createdAt);
            $this->isSorted = true;
        }
    }

    public function getRunningBalance(\DateTimeImmutable $asOf): int
    {
        $balance = 0;
        foreach ($this->transactions as $tx) {
            if ($tx->createdAt <= $asOf) {
                $balance += $tx->type === 'credit' ? $tx->amount : -$tx->amount;
            }
        }
        return $balance;
    }

    public function getFullStatement(): array
    {
        $this->ensureSorted();
        $balance = 0;
        $statement = [];
        foreach ($this->transactions as $tx) {
            $balance += $tx->type === 'credit' ? $tx->amount : -$tx->amount;
            $statement[] = [
                'tx_id' => $tx->id,
                'amount' => $tx->type === 'credit' ? $tx->amount : -$tx->amount,
                'running_balance' => $balance,
            ];
        }
        return $statement;
    }

    public function getDailyBalances(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $this->ensureSorted();
        
        $daily = [];
        $currentDate = $from;
        $txIndex = 0;
        $runningBalance = 0;
        
        // Initial balance before 'from'
        foreach ($this->transactions as $tx) {
            if ($tx->createdAt < $from) {
                $runningBalance += $tx->type === 'credit' ? $tx->amount : -$tx->amount;
                $txIndex++;
            } else {
                break;
            }
        }
        
        while ($currentDate <= $to) {
            // End of day is start of next day (exclusive)
            $dayEnd = $currentDate->modify('+1 day');
            
            while ($txIndex < count($this->transactions) && $this->transactions[$txIndex]->createdAt < $dayEnd) {
                $tx = $this->transactions[$txIndex];
                // We already handled tx before 'from'
                $runningBalance += $tx->type === 'credit' ? $tx->amount : -$tx->amount;
                $txIndex++;
            }
            
            $daily[] = [
                'date' => $currentDate->format('Y-m-d'),
                'balance' => $runningBalance,
            ];
            $currentDate = $currentDate->modify('+1 day');
        }

        return $daily;
    }
}
