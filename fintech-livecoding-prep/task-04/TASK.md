# Task 04: Fraud Ring Detection via Graph Cycle

## Context
Anti-money laundering (AML) systems must detect circular transaction patterns where money flows through multiple accounts and returns to the originator — a classic money laundering indicator.

## Problem
Given a stream of peer-to-peer transfers, implement a `FraudDetector` that detects cycles in the transaction graph.

```php
class FraudDetector {
    public function recordTransfer(string $from, string $to, float $amount): void;
    public function findCycles(int $maxDepth = 5): array;
    public function isPartOfRing(string $accountId): bool;
}
```

- `recordTransfer()` records a transfer from one account to another.
- `findCycles()` returns all cycles up to `$maxDepth` depth. Each cycle is `["A", "B", "C", "A"]` (money flows A→B→C→A).
- `isPartOfRing()` returns true if the account is part of at least one cycle.

## Constraints
- Millions of accounts, real-time detection expected.
- Depth limit prevents combinatorial explosion.
- Directed graph representation.

## Bonus
- Detect **self-loops** (A→A) separately.
- Weight cycles by total amount flowing through them (flag high-value cycles).
- Implement cycle detection that yields results incrementally (generator).

## Evaluation Criteria
- Correct graph cycle detection (DFS with back edges)
- Depth-limited search termination
- Time complexity awareness
- Clean separation of concerns
