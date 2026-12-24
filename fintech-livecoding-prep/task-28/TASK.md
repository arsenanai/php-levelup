# Task 28: Transaction Deadlock Resolution Handler

## Context
In high-concurrency fintech systems, database deadlocks (SQLSTATE 40001) are inevitable. A robust system detects deadlocks and retries with backoff instead of failing the operation entirely.

## Problem
Implement a `DeadlockRetryHandler` that wraps database operations and automatically retries on deadlock detection.

```php
class DeadlockRetryHandler {
    public function __construct(
        private int $maxRetries = 3,
        private int $baseDelayMs = 100,
        private bool $useJitter = true,
    );

    public function execute(callable $dbOperation): mixed;
    public function getRetryCount(): int;
    public function getStats(): array;
}

class DeadlockException extends \RuntimeException {
    public function __construct(
        string $message,
        public readonly int $sqlState,
        public readonly ?string $query,
    );
}
```

- `execute()` runs the callable. Catches `DeadlockException` (check for SQLSTATE '40001') and retries.
- Retry delay: `baseDelayMs * 2^attempt` + optional random jitter (±25%).
- After `$maxRetries`, re-throw the exception.
- The callable receives a retry attempt number (1-indexed) for logging.

## Constraints
- Must handle nested retry handlers (don't retry inside a retry).
- Must preserve the original exception stack trace.
- Idempotent operations only (you can't retry non-idempotent work).

## Bonus
- Add a circuit breaker that stops retrying if deadlocks exceed a threshold in a time window.
- Log deadlock victim queries for DBA analysis.

## Evaluation Criteria
- Correct retry logic with backoff
- Jitter implementation
- Exception preservation
- Edge cases: max retries, concurrent retries
