<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task14;

class LedgerEntry
{
    public function __construct(
        public readonly string $id,
        public readonly string $accountId,
        public readonly int $amount,
    ) {}
}

class AccountSequentialQueue
{
    private array $queues = [];
    private array $inFlight = [];
    private array $accountIds = [];
    private int $lastIndex = -1;

    public function enqueue(string $accountId, LedgerEntry $entry): void
    {
        if (!isset($this->queues[$accountId])) {
            $this->queues[$accountId] = [];
            $this->accountIds[] = $accountId;
        }
        $this->queues[$accountId][] = $entry;
    }

    public function dequeue(): ?array
    {
        $count = count($this->accountIds);
        if ($count === 0) {
            return null;
        }

        for ($i = 0; $i < $count; $i++) {
            $this->lastIndex = ($this->lastIndex + 1) % $count;
            $accountId = $this->accountIds[$this->lastIndex];

            if (isset($this->inFlight[$accountId])) {
                continue;
            }

            if (empty($this->queues[$accountId])) {
                continue;
            }

            $this->inFlight[$accountId] = true;
            $batch = $this->queues[$accountId];
            $this->queues[$accountId] = [];
            return [$accountId, $batch];
        }

        return null;
    }

    public function complete(string $accountId): void
    {
        unset($this->inFlight[$accountId]);
    }
}
