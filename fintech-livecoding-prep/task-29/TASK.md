# Task 29: Idempotent API Middleware

## Context
Payment APIs must be safe to retry. If a client times out but the transaction succeeded, the retry must not create a duplicate payment. Idempotency keys solve this — a core concept at Stripe (Idempotency-Key header).

## Problem
Implement an `IdempotencyMiddleware` that ensures each unique request key is processed exactly once.

```php
class IdempotencyMiddleware {
    public function __construct(private int $ttlHours = 24);

    public function execute(string $idempotencyKey, callable $operation): array;
    public function getCachedResponse(string $idempotencyKey): ?array;
    public function pruneExpired(): int;
}
```

- `execute()` checks if the key has been seen:
  - **New key**: run the `$operation`, store response + status code, return result.
  - **Existing key**: return the stored response without running `$operation`.
- Keys expire after `$ttlHours`.
- Key collision (same key, different request body) should throw an error — the caller is misusing the API.

## Constraints
- Thread-safe — two concurrent requests with the same key must not both execute.
- Storage is in-memory (simulate Redis).
- Must handle cache stampede (thundering herd on the same key).

## Bonus
- Store the request body hash alongside the response to detect key misuse.
- Implement a lock-per-key to serialize concurrent identical requests.

## Evaluation Criteria
- Correct deduplication logic
- First-writer-wins semantics
- Concurrent request safety
- TTL/pruning
