# Task 12: Semaphore-based Bank Payout Rate Limiter

## Context
Bank APIs enforce strict concurrent connection limits (e.g., 5 simultaneous connections per API key). Exceeding this causes connection drops and failed payouts. A semaphore-based rate limiter controls this.

## Problem
Implement a `ConcurrentRequestLimiter` using a semaphore pattern to limit concurrent connections to a bank API.

```php
class ConcurrentRequestLimiter {
    public function __construct(private int $maxConcurrent) {}
    public function acquire(float $timeoutSec = 5.0): bool;
    public function release(): void;
    public function execute(callable $callback): mixed;
}
```

- `acquire()` blocks until a slot is available or timeout expires.
- `release()` frees a slot.
- `execute()` is a convenience method that acquires, runs the callback, and releases in a finally block.
- Must handle the case where the callback throws (always release).

## Constraints
- $maxConcurrent is typically 5-10 per bank partner.
- Calls can be from multiple processes/threads — use shared atomic counter (in-memory simulated).
- Fairness: no single caller should starve.

## Bonus
- Implement a queue with timeout ordering (FIFO).
- Add metrics tracking: max concurrent usage, rejection rate, avg wait time.

## Evaluation Criteria
- Correct semaphore semantics
- Timeout handling
- Graceful error recovery
- Fairness consideration
