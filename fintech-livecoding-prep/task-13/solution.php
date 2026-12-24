<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task13;

class Operation
{
    public function __construct(
        public readonly string $id,
        public readonly string $walletId,
        public readonly string $type,
        public readonly float $amount,
        public readonly \DateTimeImmutable $timestamp,
    ) {}
}

class WalletRepository
{
    private array $wallets = [];
    private array $operations = [];
    private array $locks = [];
    private array $lockOwners = [];
    private array $txHeldLocks = [];
    private array $lockTimestamps = [];
    private array $lockWaiters = [];
    private array $txStack = [];
    private int $txLevel = 0;
    private int $lockTimeoutMs = 5000;

    public function beginTransaction(): void
    {
        $this->txStack[] = [
            'wallets' => $this->wallets,
            'operations' => $this->operations,
        ];
        $this->txLevel++;
    }

    public function commit(): void
    {
        if ($this->txLevel === 0) {
            throw new \RuntimeException('No active transaction');
        }
        array_pop($this->txStack);
        $this->txLevel--;
        if ($this->txLevel === 0) {
            $this->clearLocks();
        }
    }

    public function rollback(): void
    {
        if ($this->txLevel === 0) {
            throw new \RuntimeException('No active transaction');
        }
        $snapshot = array_pop($this->txStack);
        $this->wallets = $snapshot['wallets'];
        $this->operations = $snapshot['operations'];
        $this->txLevel--;
        if ($this->txLevel === 0) {
            $this->clearLocks();
        }
    }

    private function clearLocks(): void
    {
        $this->locks = [];
        $this->lockOwners = [];
        $this->txHeldLocks = [];
        $this->lockWaiters = [];
        $this->lockTimestamps = [];
    }

    public function findAndLock(string $walletId): ?array
    {
        if ($this->txLevel === 0) {
            throw new \RuntimeException('No active transaction');
        }

        $now = microtime(true) * 1000;
        foreach ($this->lockTimestamps as $id => $ts) {
            if (($now - $ts) > $this->lockTimeoutMs) {
                unset($this->locks[$id], $this->lockTimestamps[$id]);
                // Simplified cleanup for timeout
            }
        }

        if (isset($this->locks[$walletId])) {
            if (($this->lockOwners[$walletId] ?? null) === $this->txLevel) {
                return ['balance' => $this->wallets[$walletId], 'walletId' => $walletId];
            }

            foreach (($this->txHeldLocks[$this->txLevel] ?? []) as $heldId) {
                $this->lockWaiters[$heldId] = $walletId;
            }

            $this->detectDeadlock($walletId);
            return null;
        }

        if (!isset($this->wallets[$walletId])) {
            return null;
        }

        $this->locks[$walletId] = true;
        $this->lockOwners[$walletId] = $this->txLevel;
        $this->txHeldLocks[$this->txLevel][] = $walletId;
        $this->lockTimestamps[$walletId] = $now;
        return ['balance' => $this->wallets[$walletId], 'walletId' => $walletId];
    }

    private function detectDeadlock(string $walletId): void
    {
        $visited = [];
        $this->deadlockDfs($walletId, $visited);
    }

    private function deadlockDfs(string $current, array &$visited): void
    {
        if (isset($visited[$current])) {
            throw new \RuntimeException('Deadlock detected');
        }
        $visited[$current] = true;

        if (isset($this->lockWaiters[$current])) {
            $this->deadlockDfs($this->lockWaiters[$current], $visited);
        }

        // We also need to check if the owner of $current is waiting for something
        $owner = $this->lockOwners[$current] ?? null;
        if ($owner !== null) {
            foreach (($this->txHeldLocks[$owner] ?? []) as $heldId) {
                if (isset($this->lockWaiters[$heldId])) {
                    $this->deadlockDfs($this->lockWaiters[$heldId], $visited);
                }
            }
        }
    }

    public function setLockTimeout(int $milliseconds): void
    {
        $this->lockTimeoutMs = $milliseconds;
    }

    public function updateBalance(string $walletId, float $newBalance): void
    {
        if ($this->txLevel === 0) {
            throw new \RuntimeException('No active transaction');
        }
        $this->wallets[$walletId] = (int) $newBalance;
    }

    public function addOperation(Operation $operation): void
    {
        if ($this->txLevel === 0) {
            throw new \RuntimeException('No active transaction');
        }
        $this->operations[] = $operation;
        if ($operation->type === 'credit') {
            $this->wallets[$operation->walletId] = ($this->wallets[$operation->walletId] ?? 0) + (int)$operation->amount;
        } elseif ($operation->type === 'debit') {
            $this->wallets[$operation->walletId] = ($this->wallets[$operation->walletId] ?? 0) - (int)$operation->amount;
        }
    }
}
