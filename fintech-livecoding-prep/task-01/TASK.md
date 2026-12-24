# Task 01: Transaction Velocity Alerting (Sliding Window)

## Context
You work at a fintech payment processor. Your fraud detection system needs to flag merchant accounts when they process transactions too rapidly — a classic signal for card-not-present (CNP) fraud or testing attacks.

## Problem
Implement a `TransactionVelocityChecker` that tracks transaction counts per merchant within a sliding 60-second window.

```php
class TransactionVelocityChecker {
    public function isAllowed(string $merchantId, int $maxTransactions, \DateTimeImmutable $now): bool;
    public function recordTransaction(string $merchantId, \DateTimeImmutable $now): void;
}
```

- `recordTransaction()` logs a transaction for a merchant at a given timestamp.
- `isAllowed()` returns `true` if the merchant's transaction count in the last 60 seconds is strictly less than `$maxTransactions`.
- Must be time- and memory-efficient. Old entries must be cleaned up.
- Assume timestamps arrive in chronological order but may have sub-second gaps.

## Constraints
- Up to 10M merchants, millions of transactions per day.
- O(1) amortized per operation.
- No external storage — pure in-memory solution.

## Bonus
- What happens if timestamps arrive out of order? How would you handle it?
- Extend to support per-payment-method counters (e.g., different limits for credit vs. debit).

## Evaluation Criteria
- Correct sliding window logic
- Memory management (pruning stale entries)
- Edge cases: empty windows, boundary conditions, burst behavior
- Clean OOP design
