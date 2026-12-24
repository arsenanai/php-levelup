# Task 10: Atomic Multi-Wallet Transfer

## Context
A transfer between two wallets must be atomic: debit sender, credit receiver. Without proper ordering, two concurrent transfers in opposite directions (A→B and B→A) can deadlock.

## Problem
Implement a `WalletTransferService` that handles concurrent transfers without deadlocks.

```php
class WalletTransferService {
    public function transfer(string $fromWalletId, string $toWalletId, Money $amount): TransferResult;

    public function getBalance(string $walletId): Money;
}
```

- `transfer()` must:
  1. Lock wallets in a **consistent global order** (by wallet ID) to prevent deadlocks.
  2. Check sufficient balance.
  3. Debit sender, credit receiver atomically.
- Use a simulated in-memory lock manager (from task 09) or simple mutex-like mechanism.
- Must handle concurrent transfers correctly.

## Constraints
- Thousands of transfers per second.
- Lock ordering must be deterministic.
- Rollback on failure.

## Bonus
- Implement a retry mechanism for lock acquisition failures.
- Add transfer history (audit trail).

## Evaluation Criteria
- Deadlock prevention via deterministic lock ordering
- Atomicity of debit + credit
- Race condition awareness
- Clean separation of locking vs. business logic
