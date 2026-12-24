# Task 14: Asynchronous Ledger Batch Queue

## Context
A payment processor processes millions of transactions per day via async workers. Multiple workers process ledger entries concurrently, but per-account operations must be strictly sequential to prevent race conditions.

## Problem
Implement an `AccountSequentialQueue` that guarantees sequential processing per account while allowing parallel processing across different accounts.

```php
class AccountSequentialQueue {
    public function enqueue(string $accountId, LedgerEntry $entry): void;
    public function dequeue(): ?array; // returns [accountId, [entries...]]
    public function complete(string $accountId): void;
}
```

- `enqueue()` adds a ledger entry to the queue for a specific account.
- `dequeue()` returns the next batch: a single account ID and all its pending entries (single account at a time). Returns null if no work.
- `complete()` marks processing done for an account, allowing the next batch for that account to be dequeued.
- Must ensure fairness: accounts with many entries shouldn't starve others.

## Constraints
- 1M+ entries per day across 100K+ accounts.
- No external message broker — pure PHP in-memory.
- Workers poll `dequeue()` in a loop.

## Bonus
- Add priority levels (e.g., high-value transactions processed first).
- Implement a poison message handling strategy.

## Evaluation Criteria
- Per-account sequential guarantee
- Cross-account parallelism
- Fairness and starvation prevention
- Thread-safety awareness (even in single-process PHP)
