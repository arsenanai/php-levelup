# Task 13: Pessimistic Locking Wallet Repository

## Context
A MySQL-backed wallet table can suffer from race conditions when multiple PHP requests try to debit the same wallet simultaneously. `SELECT ... FOR UPDATE` prevents this.

## Problem
Implement a `WalletRepository` that uses pessimistic row-level locking (simulated in-memory) to ensure concurrent debit requests don't cause double-spending.

```php
class WalletRepository {
    public function beginTransaction(): void;
    public function commit(): void;
    public function rollback(): void;

    public function findAndLock(string $walletId): ?array;
    public function updateBalance(string $walletId, float $newBalance): void;
    public function addOperation(Operation $operation): void;
}
```

- `findAndLock()` simulates `SELECT ... FOR UPDATE` — marks the row as locked. Subsequent calls to findAndLock for the same wallet return null until released (via commit/rollback).
- `updateBalance()` updates the wallet balance.
- `addOperation()` appends an immutable operation record.
- All changes are transactional (visible only after commit).

## Constraints
- Lock must be released on commit or rollback.
- Must detect deadlocks (two transactions waiting on each other's locks).
- Support nested transaction savepoints.

## Bonus
- Implement a deadlock detection mechanism with victim selection.
- Add a lock timeout that auto-aborts the transaction.

## Evaluation Criteria
- Pessimistic locking semantics
- Transaction atomicity
- Deadlock detection
- Clean repository pattern
