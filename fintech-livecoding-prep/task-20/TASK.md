# Task 20: Multi-Currency Wallet Balance Calculator

## Context
A global fintech platform holds balances in multiple currencies for each user. The wallet system must store amounts in minor units (cents/satoshis) to avoid floating-point errors and evaluate total worth across currencies.

## Problem
Implement a `MultiCurrencyWallet` that handles precise balance calculations.

```php
class Money {
    public function __construct(
        public readonly int $amount,   // in minor units (cents)
        public readonly string $currency // ISO 4217: "USD", "EUR", "GBP"
    );
}

class MultiCurrencyWallet {
    public function deposit(string $walletId, Money $amount): void;
    public function withdraw(string $walletId, Money $amount, int $expectedVersion): void;
    public function getBalances(string $walletId): array; // [["currency" => "USD", "amount" => 1000], ...]
    public function getTotalInBaseCurrency(string $walletId, string $baseCurrency, ExchangeRateProvider $rates): Money;
}
```

- `deposit()` adds funds in the specified currency.
- `withdraw()` removes funds using OCC (version check). Throws `InsufficientFundsException` or `VersionConflictException`.
- `getTotalInBaseCurrency()` converts all balances to a base currency using provided rates and returns the sum.
- Must handle currencies with different decimal places (JPY has 0, USD has 2, BHD has 3, BTC has 8).

## Constraints
- No floating-point arithmetic anywhere. Use BCMath or integer math.
- Withdrawals must be atomic and conflict-free.
- Exchange rates are provided by an external `ExchangeRateProvider` interface.
- `Money` value object must: use `readonly` properties, constructor property promotion, implement `__toString()`, and implement `__serialize()`/`__unserialize()` for cacheability.
- Deposit/withdraw methods must use `never` return type for exception-throwing validation helpers.

## Bonus
- Implement currency rounding rules (e.g., always round in favor of the platform).
- Add balance hold/reserve functionality (e.g., hold $50 for a pending transaction).

## Evaluation Criteria
- Money value object correctness
- Multi-currency handling
- Decimal place awareness
- BCMath/integer precision
