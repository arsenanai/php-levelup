<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task28;

class DeadlockException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly string|int $sqlState,
        public readonly ?string $query = null,
    ) {
        parent::__construct($message);
    }
}

class DeadlockRetryHandler
{
    private int $maxRetries;
    private int $baseDelayMs;
    private bool $useJitter;
    private int $lastRetryCount = 0;
    private int $totalAttempts = 0;
    private int $totalRetries = 0;
    private bool $failed = false;

    private static bool $inRetry = false;

    public function __construct(
        int $maxRetries = 3,
        int $baseDelayMs = 100,
        bool $useJitter = true,
    ) {
        $this->maxRetries = $maxRetries;
        $this->baseDelayMs = $baseDelayMs;
        $this->useJitter = $useJitter;
    }

    public function execute(callable $dbOperation): mixed
    {
        if (self::$inRetry) {
            return $dbOperation(1);
        }

        self::$inRetry = true;
        $attempt = 0;

        try {
            while (true) {
                $attempt++;
                $this->totalAttempts++;

                try {
                    $result = $dbOperation($attempt);
                    $this->lastRetryCount = $attempt - 1;
                    $this->failed = false;
                    return $result;
                } catch (DeadlockException $e) {
                    if ((string)$e->sqlState !== '40001') {
                        throw $e;
                    }
                    if ($attempt > $this->maxRetries) {
                        $this->failed = true;
                        $this->lastRetryCount = $attempt - 1;
                        throw $e;
                    }
                    $this->totalRetries++;

                    $delay = $this->baseDelayMs * (2 ** ($attempt - 1));
                    if ($this->useJitter) {
                        $jitter = mt_rand(-25, 25) / 100;
                        $delay = (int) round($delay * (1 + $jitter));
                    }

                    usleep($delay * 1000);
                }
            }
        } finally {
            self::$inRetry = false;
        }
    }

    public function getRetryCount(): int
    {
        return $this->lastRetryCount;
    }

    public function getStats(): array
    {
        return [
            'total_attempts' => $this->totalAttempts,
            'total_retries' => $this->totalRetries,
            'failed' => $this->failed,
        ];
    }
}
