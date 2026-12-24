# Task 27: Running Balance with Window Functions

## Context
A user's transaction history must show a running balance. In SQL this is done with `SUM(amount) OVER (ORDER BY created_at)`. Implement the equivalent logic in PHP over an array of transactions.

## Problem
Implement a `RunningBalanceCalculator` that computes running balances for an account's transaction stream.

```php
class RunningBalanceCalculator {
    public function addTransaction(Transaction $tx): void;
    public function getRunningBalance(\DateTimeImmutable $asOf): int;
    public function getFullStatement(): array;
    public function getDailyBalances(\DateTimeImmutable $from, \DateTimeImmutable $to): array;
}
```

- `Transaction` has: `id`, `type` (debit/credit), `amount` (int, cents), `createdAt`.
- `getRunningBalance()` returns the balance as of a specific datetime.
- `getFullStatement()` returns chronological list: `[["tx_id" => ..., "amount" => ..., "running_balance" => ...], ...]`.
- `getDailyBalances()` returns end-of-day balance for each day in the range.

## Constraints
- Up to 1M transactions per account.
- Must handle debit (negative) and credit (positive) correctly.
- Initial balance is 0.

## Bonus
- Implement a paginated statement (cursor-based).
- Add `SUM` window frames: 7-day rolling total, 30-day rolling total.
- What SQL query would produce the same result?

## Evaluation Criteria
- Correct running balance calculation
- Date-range filtering efficiency
- Batch/offset awareness
- SQL knowledge demonstration
