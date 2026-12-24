<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task29;

class IdempotencyMiddleware
{
    private int $ttlHours;
    private array $cache = [];
    private array $locks = [];

    public function __construct(int $ttlHours = 24)
    {
        $this->ttlHours = $ttlHours;
    }

    public function execute(string $idempotencyKey, array $requestBody, callable $operation): array
    {
        $this->pruneExpired();

        $requestHash = $this->hashRequestBody($requestBody);

        $this->acquireLock($idempotencyKey);

        try {
            if (isset($this->cache[$idempotencyKey])) {
                if ($this->cache[$idempotencyKey]['requestHash'] !== $requestHash) {
                    throw new \RuntimeException('Idempotency key collision');
                }
                return $this->cache[$idempotencyKey]['response'];
            }

            $result = $operation();
            $expires = $this->ttlHours > 0 ? time() + ($this->ttlHours * 3600) : PHP_INT_MAX;

            $this->cache[$idempotencyKey] = [
                'response' => $result,
                'expires' => $expires,
                'requestHash' => $requestHash,
            ];

            return $result;
        } finally {
            $this->releaseLock($idempotencyKey);
        }
    }

    public function getCachedResponse(string $idempotencyKey): ?array
    {
        if (!isset($this->cache[$idempotencyKey])) {
            return null;
        }
        if (time() >= $this->cache[$idempotencyKey]['expires']) {
            unset($this->cache[$idempotencyKey]);
            return null;
        }
        return $this->cache[$idempotencyKey]['response'];
    }

    public function pruneExpired(): int
    {
        $count = 0;
        $now = time();
        foreach ($this->cache as $key => $entry) {
            if ($now >= $entry['expires']) {
                unset($this->cache[$key]);
                $count++;
            }
        }
        return $count;
    }

    private function acquireLock(string $key): void
    {
        $start = microtime(true);
        while (isset($this->locks[$key])) {
            if ((microtime(true) - $start) > 5.0) {
                throw new \RuntimeException('Could not acquire idempotency lock');
            }
            usleep(1000);
        }
        $this->locks[$key] = true;
    }

    private function releaseLock(string $key): void
    {
        unset($this->locks[$key]);
    }

    private function hashRequestBody(array $data): string
    {
        return hash('sha256', serialize($data));
    }
}
