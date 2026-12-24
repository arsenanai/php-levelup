<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task12;

class ConcurrentRequestLimiter
{
    private int $maxConcurrent;
    private int $active = 0;

    public function __construct(int $maxConcurrent)
    {
        $this->maxConcurrent = $maxConcurrent;
    }

    public function acquire(float $timeoutSec = 5.0): bool
    {
        $start = hrtime(true);
        $timeoutNs = (int)($timeoutSec * 1e9);
        while ($this->active >= $this->maxConcurrent) {
            if ((hrtime(true) - $start) >= $timeoutNs) {
                return false;
            }
            usleep(1000);
        }
        $this->active++;
        return true;
    }

    public function release(): void
    {
        if ($this->active > 0) {
            $this->active--;
        }
    }

    public function execute(callable $callback): mixed
    {
        if (!$this->acquire(5.0)) {
            throw new \RuntimeException('Could not acquire concurrency slot');
        }
        try {
            return $callback();
        } finally {
            $this->release();
        }
    }
}
