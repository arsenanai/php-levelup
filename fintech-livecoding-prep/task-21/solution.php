<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task21;

interface ClockInterface
{
    public function now(): int;
}

class SystemClock implements ClockInterface
{
    public function now(): int
    {
        return time();
    }
}

class TokenBucketRateLimiter
{
    private array $buckets = [];

    public function __construct(
        private readonly int $capacity,
        private readonly int $refillRate,
        private readonly int $refillInterval,
        private readonly ClockInterface $clock,
    ) {
    }

    public function consume(string $clientId, int $tokens = 1): bool
    {
        $this->lazyRefill($clientId);

        if ($this->buckets[$clientId]['tokens'] >= $tokens) {
            $this->buckets[$clientId]['tokens'] -= $tokens;
            return true;
        }
        return false;
    }

    public function getAvailableTokens(string $clientId): int
    {
        $this->lazyRefill($clientId);
        return $this->buckets[$clientId]['tokens'] ?? $this->capacity;
    }

    public function reset(string $clientId): void
    {
        unset($this->buckets[$clientId]);
    }

    private function lazyRefill(string $clientId): void
    {
        $now = $this->clock->now();
        if (!isset($this->buckets[$clientId])) {
            $this->buckets[$clientId] = [
                'tokens' => $this->capacity,
                'lastRefill' => $now,
            ];
            return;
        }

        $elapsed = $now - $this->buckets[$clientId]['lastRefill'];
        $intervalsPassed = intdiv($elapsed, $this->refillInterval);
        if ($intervalsPassed > 0) {
            $newTokens = $intervalsPassed * $this->refillRate;
            $this->buckets[$clientId]['tokens'] = min(
                $this->capacity,
                $this->buckets[$clientId]['tokens'] + $newTokens
            );
            $this->buckets[$clientId]['lastRefill'] += $intervalsPassed * $this->refillInterval;
        }
    }
}
