# Task 16: Immutable Ledger Append-Only Chain

## Context
Financial audit trails must be tamper-evident. An immutable ledger chains each entry to the previous one via cryptographic hashing, making retro-active modification detectable.

## Problem
Implement a `HashChainLedger` where each entry links to the previous entry's hash.

```php
class HashChainLedger {
    public function append(string $accountId, string $data): string; // returns entry hash
    public function verifyChain(): bool;
    public function getEntry(string $hash): ?LedgerEntry;
    public function getLastHash(): string;
}
```

- `append()` creates a new ledger entry containing:
  - `data` (arbitrary string)
  - `previousHash` (hash of last entry, or null for genesis)
  - `timestamp`
  - `hash` = `hash(previousHash . data . timestamp)`
  - Returns the entry's hash.
- `verifyChain()` walks the entire chain backwards and verifies all hashes. Returns false if tampering detected.
- `getEntry()` retrieves an entry by its hash.

## Constraints
- Use `hash('sha256', ...)`.
- Genesis entry has `previousHash = null`.
- Ledger entry class must implement `__serialize()` and `__unserialize()` for storage/persistence.
- Each entry must implement `__debugInfo()` to expose only non-sensitive fields in dumps.

## Bonus
- Detect the exact point of tampering (return the first invalid entry).
- Implement pruning: archive old entries into a Merkle tree for compact verification.

## Evaluation Criteria
- Correct hash chaining
- Chain verification logic
- Immutability guarantees
- Understanding of why this matters in fintech
