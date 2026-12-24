# Task 17: Dynamic Fee & FX Calculation Pipeline

## Context
Payment processors apply multiple fees (processing fee, cross-border fee, FX markup) in sequence. The calculation must be precise and composable — new fees are added without modifying existing code.

## Problem
Implement a `FeeCalculationPipeline` using the Chain of Responsibility / Pipeline pattern.

```php
interface FeeCalculatorInterface {
    public function calculate(Transaction $tx, Money $amount): CalculationResult;
}

class FeePipeline {
    public function addCalculator(FeeCalculatorInterface $calculator, int $priority): void;
    public function process(Transaction $tx, Money $amount): Money; // returns final net
    public function breakdown(Transaction $tx, Money $amount): array;
}
```

- `addCalculator()` registers a fee calculator with a priority (lower runs first).
- `process()` runs all calculators in priority order, feeding each the remaining amount.
- `breakdown()` returns `[["name" => "FX Fee", "amount" => 1.50], ...]` for transparency.
- Implement at least:
  1. `ProcessingFeeCalculator` — percentage + flat fee
  2. `CrossBorderFeeCalculator` — additional % for international
  3. `FxMarkupCalculator` — applies FX rate + markup

## Constraints
- All monetary values in cents (integer).
- Calculators must be independently testable.
- New calculators must be addable without modifying pipeline code.
- Implement `FeeCalculatorInterface` as an `__invoke`-able interface (each calculator is a callable).
- Calculators must be invocable directly: `$calculator($tx, $amount)`.

## Bonus
- Add fee caps (min/max per transaction).
- Implement a `FeeWaiverCalculator` that skips fees for premium merchants.

## Evaluation Criteria
- Pipeline/composability pattern
- Precision (no float rounding)
- Extensibility
- Clean separation of concerns
