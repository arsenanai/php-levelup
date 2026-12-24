# Task 11: Optimistic Concurrency Control Ledger

## Context
For read-heavy, low-contention ledgers, optimistic concurrency control (OCC) is more performant than pessimistic locking. Each ledger entry carries a version number; updates check that the version hasn't changed.

## Problem
Implement an `OptimisticLedger` that uses version numbers to prevent lost updates.

```php
class OptimisticLedger {
    public function createAccount(string $accountId): void;
    public function credit(string $accountId, float $amount, int $expectedVersion): LedgerResult;
    public function debit(string $accountId, float $amount, int $expectedVersion): LedgerResult;
    public function getBalance(string $accountId): array; // returns ["balance" => ..., "version" => ...]
}
```

- Each account has a balance and a monotonically increasing version number.
- `credit()` and `debit()` accept an `$expectedVersion`. If the current version doesn't match, throw a `VersionConflictException`.
- On success, increment the version and return the new state.
- The caller (service layer) retries on conflict.

## Constraints
- No locks on read operations.
- Must detect all write-write conflicts.
- Version must never go backwards.

## Bonus
- Implement the retry loop in the service layer.
- Add a `getHistory(string $accountId): array` method that returns all ledger entries.

## Evaluation Criteria
- Correct OCC implementation
- Version conflict detection
- Atomic compare-and-swap semantics
- Understanding of when OCC is appropriate vs. pessimistic locking
