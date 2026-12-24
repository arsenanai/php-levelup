# Task 09: Redis-backed Distributed Lock Manager

## Context
In a fintech system, concurrent withdrawal requests can cause double-spending. A distributed lock ensures only one process debits a wallet at a time. This is a classic race condition problem at companies like Stripe and Adyen.

## Problem
Implement a `DistributedLockManager` using Redis-style SET NX EX + Lua scripts (simulated in-memory for the interview).

```php
class DistributedLockManager {
    public function acquire(string $resource, string $owner, int $ttlMs): bool;
    public function release(string $resource, string $owner): bool;
    public function extend(string $resource, string $owner, int $additionalTtlMs): bool;
}
```

- `acquire()` atomically acquires a lock if it's not held. Returns true on success.
- `release()` only releases if called by the same `$owner` that acquired it (ownership token).
- `extend()` increases the TTL for an ongoing long operation.
- Lock is automatically released after TTL expires.
- Simulate Redis atomicity using a simple in-memory key-value store.

## Constraints
- Must prevent the "SETNX + EXPIRE" non-atomic gap problem.
- Must prevent a process releasing another process's lock.
- TTL must be configurable per operation.

## PHP Language Requirements
- Implement a `LockProxy` using `__call` magic method that wraps any object and automatically acquires/releases the lock around every method call.
- The proxy must forward all calls transparently (return values, exceptions).
- Use `__callStatic` for a static facade version.

## Bonus
- Implement retry logic with exponential backoff + jitter.
- Discuss fencing tokens and how they prevent safety violations when TTL expires mid-operation.

## Evaluation Criteria
- Atomic lock acquisition
- Ownership token verification
- TTL handling and extension
- Clean API design
- Understanding of distributed locking pitfalls
- Correct `__call`/`__callStatic` implementation
