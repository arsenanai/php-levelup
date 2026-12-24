# Task 15: Double-Entry Bookkeeping Engine

## Context
Every financial system must ensure accounting integrity. Double-entry bookkeeping guarantees that every transaction maintains the equation: Assets = Liabilities + Equity. Debits must always equal credits.

## Problem
Implement a `DoubleEntryLedger` that enforces double-entry accounting rules.

```php
class DoubleEntryLedger {
    public function createAccount(string $accountId, AccountType $type): void;
    public function postEntry(JournalEntry $entry): void;
    public function getAccountBalance(string $accountId): Money;
    public function getTrialBalance(): array;
}
```

- `AccountType` is an enum: `ASSET`, `LIABILITY`, `EQUITY`, `REVENUE`, `EXPENSE`.
- A `JournalEntry` contains:
  - `string $description`
  - `array $debits` — `[["accountId" => ..., "amount" => Money], ...]`
  - `array $credits` — same structure
- `postEntry()` must validate that total debits == total credits. If not, throw `ImbalancedTransactionException`.
- `getAccountBalance()` returns the account balance considering normal balance sides (assets/expenses normal debit, liabilities/equity/revenue normal credit).
- `getTrialBalance()` returns all accounts with their current balances.

## Constraints
- No floating-point operations — use integer cents (Money value object).
- Must prevent posting to non-existent accounts.
- `Money` must implement `__toString()` returning `"100.00 USD"` format.
- `Money` must use `__debugInfo()` to show amount and currency in var_dump.
- `JournalEntry` must be non-cloneable (throw on `__clone`).

## Bonus
- Implement reversing entries.
- Add date-range balance reporting.

## Evaluation Criteria
- Accounting correctness
- Debits == credits enforcement
- Normal balance direction handling
- Immutability of posted entries
