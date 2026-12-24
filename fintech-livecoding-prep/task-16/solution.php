<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task16;

class LedgerEntry
{
    public function __construct(
        public readonly string $accountId,
        public readonly string $data,
        public readonly ?string $previousHash,
        public readonly string $timestamp,
        public readonly string $hash
    ) {}

    public function __serialize(): array
    {
        return [
            'accountId' => $this->accountId,
            'data' => $this->data,
            'previousHash' => $this->previousHash,
            'timestamp' => $this->timestamp,
            'hash' => $this->hash,
        ];
    }

    public function __unserialize(array $data): void
    {
        // Use reflection or standard assignment if allowed.
        // In PHP 8.1+, readonly properties can only be initialized once.
        // __unserialize is called on a fresh object, so it should be fine to set them.
        $reflection = new \ReflectionClass($this);
        foreach ($data as $key => $value) {
            $prop = $reflection->getProperty($key);
            $prop->setAccessible(true);
            $prop->setValue($this, $value);
        }
    }

    public function __debugInfo(): array
    {
        return [
            'accountId' => $this->accountId,
            'timestamp' => $this->timestamp,
            'hash' => $this->hash,
        ];
    }
}

class HashChainLedger
{
    /** @var array<string, LedgerEntry> */
    private array $entries = [];
    private ?string $lastHash = null;

    public function append(string $accountId, string $data): string
    {
        $timestamp = (new \DateTimeImmutable())->format('Y-m-d\TH:i:s.u');
        $previousHash = $this->lastHash;
        $hash = hash('sha256', ($previousHash ?? '') . $data . $timestamp);

        $entry = new LedgerEntry($accountId, $data, $previousHash, $timestamp, $hash);
        $this->entries[$hash] = $entry;
        $this->lastHash = $hash;
        return $hash;
    }

    public function verifyChain(): bool
    {
        $currentHash = $this->lastHash;
        while ($currentHash !== null) {
            $entry = $this->entries[$currentHash] ?? null;
            if ($entry === null) {
                return false;
            }
            $expectedHash = hash('sha256', ($entry->previousHash ?? '') . $entry->data . $entry->timestamp);
            if ($expectedHash !== $currentHash) {
                return false;
            }
            $currentHash = $entry->previousHash;
        }
        return true;
    }

    public function getEntry(string $hash): ?LedgerEntry
    {
        return $this->entries[$hash] ?? null;
    }

    public function getLastHash(): string
    {
        return $this->lastHash ?? '';
    }
}
