# Task 07: Merge Reconciliation Intervals

## Context
Payment processors publish downtime schedules. A fintech aggregator needs to merge overlapping and adjacent downtime intervals from multiple processors to find the absolute windows when NO processor is available.

## Problem
Implement a `ReconciliationMerger` that merges overlapping and adjacent intervals from multiple sources.

```php
class ReconciliationMerger {
    public function addInterval(\DateTimeImmutable $start, \DateTimeImmutable $end, string $source): void;
    public function getMergedIntervals(): array;
    public function getCoveredTime(): \DateInterval;
}
```

- `addInterval()` records a downtime interval from a source.
- `getMergedIntervals()` returns all intervals merged — overlapping and adjacent intervals are collapsed into one.
  - E.g., `[10:00-10:30]` + `[10:30-11:00]` → `[10:00-11:00]`.
- `getCoveredTime()` returns the total duration covered by all merged intervals.

## Constraints
- Up to 1M intervals from 50+ sources.
- Intervals arrive in arbitrary order.
- Must handle intervals that span midnight.

## Bonus
- Return gaps between intervals (uptime windows).
- Support per-source filtering: "Show me merged intervals for Stripe AND Adyen only."

## Evaluation Criteria
- Correct interval merging logic
- Adjacent interval handling
- Performance on large sets
- Edge cases: empty set, single interval, full-day coverage
