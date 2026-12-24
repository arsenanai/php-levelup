# Task 21: Token Bucket Rate Limiter

## Context
Fintech APIs must protect downstream systems from traffic surges. A token bucket rate limiter allows bursts while enforcing a sustained rate — used by Stripe, Adyen, and Plaid.

## Problem
Implement a `TokenBucketRateLimiter` that limits requests per client key.

```php
class TokenBucketRateLimiter {
    public function __construct(
        private int $capacity,       // max burst size
        private int $refillRate,     // tokens added per second
        private int $refillInterval, // refill interval in seconds
    );

    public function consume(string $clientId, int $tokens = 1): bool;
    public function getAvailableTokens(string $clientId): int;
    public function reset(string $clientId): void;
}
```

- `consume()` tries to remove `$tokens` from the bucket. Returns `true` if allowed, `false` if rate limited.
- Tokens refill at `$refillRate` per `$refillInterval` seconds, up to `$capacity`.
- Must be efficient for millions of clients (lazy refill per-request, not a cron job).

## Constraints
- Memory efficient — don't pre-allocate buckets for inactive clients.
- Time must be mockable for testing.
- Thread-safe design (discuss how you'd handle this in multi-worker PHP).

## Bonus
- Add sliding window logging for accurate rate limit headers (`X-RateLimit-Remaining`, `X-RateLimit-Reset`).
- Implement a distributed version using Redis.

## Evaluation Criteria
- Correct token bucket math
- Lazy refill implementation
- Burst allowance behavior
- Clean interface design
