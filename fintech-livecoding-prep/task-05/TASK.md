# Task 05: Fee Tier Interval Tree

## Context
Cross-border payments have complex fee structures. Different partner corridors have overlapping rate schedules that change dynamically. The system must efficiently find the applicable fee for any transaction amount.

## Problem
Implement an `IntervalTree` to store and query fee tiers defined by amount ranges.

```php
class FeeIntervalTree {
    public function addTier(float $min, float $max, float $feePercent): void;
    public function getApplicableFee(float $amount): ?float;
    public function removeTier(float $min, float $max): void;
}
```

- `addTier()` inserts a fee tier for transactions in range `[$min, $max)` (min inclusive, max exclusive).
- `getApplicableFee()` returns the fee percentage for a given amount. If multiple tiers overlap, return the one with the **highest fee percent** (safest for the platform).
- `removeTier()` removes a tier by exact bounds.
- If no tier matches, return null.

## Constraints
- 100K+ tiers in the tree.
- Query must be O(log N + K) where K is overlapping intervals.

## Bonus
- Handle overlapping tiers with explicit priority (not just max fee).
- Extend to support 2D intervals (amount × currency).

## Evaluation Criteria
- Correct interval tree or augmented BST implementation
- Overlapping interval resolution
- Edge cases: exact boundary, no match, exact match
- PHP data structure choices
