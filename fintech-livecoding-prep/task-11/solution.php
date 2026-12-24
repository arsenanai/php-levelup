<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task11;

class VersionConflictException extends \RuntimeException {}

class LedgerResult {
    public function __construct(
        public readonly int $balance,
        public readonly int $version
    ) {}
}

class OptimisticLedger
{
    private array $accounts = [];

    public function createAccount(string $accountId): void
    {
        $this->accounts[$accountId] = ['balance' => 0, 'version' => 0];
    }

    public function credit(string $accountId, int $amount, int $expectedVersion): LedgerResult
    {
        if (!isset($this->accounts[$accountId])) {
            throw new \RuntimeException('Account not found');
        }
        $acc = &$this->accounts[$accountId];
        if ($acc['version'] !== $expectedVersion) {
            throw new VersionConflictException('Version mismatch');
        }
        $acc['balance'] += $amount;
        $acc['version']++;
        return new LedgerResult($acc['balance'], $acc['version']);
    }

    public function debit(string $accountId, int $amount, int $expectedVersion): LedgerResult
    {
        if (!isset($this->accounts[$accountId])) {
            throw new \RuntimeException('Account not found');
        }
        $acc = &$this->accounts[$accountId];
        if ($acc['version'] !== $expectedVersion) {
            throw new VersionConflictException('Version mismatch');
        }
        if ($acc['balance'] < $amount) {
            throw new \RuntimeException('Insufficient funds');
        }
        $acc['balance'] -= $amount;
        $acc['version']++;
        return new LedgerResult($acc['balance'], $acc['version']);
    }

    public function getBalance(string $accountId): array
    {
        if (!isset($this->accounts[$accountId])) {
            throw new \RuntimeException('Account not found');
        }
        return $this->accounts[$accountId];
    }
}
