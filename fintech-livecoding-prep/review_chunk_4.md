# Fintech Live-Coding Prep Review: Tasks 16-20

## Task 16: Immutable Ledger Append-Only Chain
**1. Functional Correctness:**
- The chain appending logic and hash verification loop generally work.
- `verifyChain` iterates backward through the chain verifying hashes.

**2. Bugs, Edge Cases, & Performance:**
- **Missing Class:** The solution uses an associative array to store ledger entries instead of creating a `LedgerEntry` class as required. 
- **Missing Constraints:** Because it uses an array, it fails to implement the requested `__serialize()`, `__unserialize()`, and `__debugInfo()` methods on the entry.
- `verifyChain` does not detect orphan tampering if the `lastHash` pointer isn't updated. 

**3. Bonus Features:**
- Not implemented (no exact point of tampering detection, no pruning/Merkle tree).

**4. PHP 8.4 Best Practices:**
- Fails to use a dedicated class with typed properties for the ledger entry.
- Uses `DateTimeImmutable`, which is good.

**5. Verdict:** **FAIL** (Missing `LedgerEntry` class and required magic methods).

---

## Task 17: Dynamic Fee & FX Calculation Pipeline
**1. Functional Correctness:**
- The pipeline correctly calculates fees using a Chain of Responsibility/Pipeline pattern.
- The `__invoke` magic method is implemented for calculators.

**2. Bugs, Edge Cases, & Performance:**
- **Floating-point Constraint Violation:** The instructions explicitly state "Precision (no float rounding)". However, `ProcessingFeeCalculator` and `CrossBorderFeeCalculator` both take a `float $percent` and use `round($amount->amount * $this->percent / 100)`. In a true fintech application, percentages should be stored as basis points (integers) or handled via `BCMath` to avoid float approximation issues.
- `FeePipeline::sortedCalculators()` copies and sorts the array dynamically. This is okay, but sorting on insertion `addCalculator()` would be more performant than sorting on every `process()` call.

**3. Bonus Features:**
- Not implemented.

**4. PHP 8.4 Best Practices:**
- Uses readonly properties and constructor property promotion well.
- Clean use of interfaces.

**5. Verdict:** **CONDITIONAL PASS** (Architecturally sound, but violates the strict "no float rounding" constraint).

---

## Task 18: Payment Intent Lifecycle State Machine
**1. Functional Correctness:**
- Validates state transitions and throws an exception on invalid moves.
- Correctly implements the PHP 8 `match` expression inside the enum to define transitions.

**2. Bugs, Edge Cases, & Performance:**
- **Missing Class & Methods:** The constraints require a "transition record class" that implements `__set_state()`. The solution simply uses an associative array for the history (`$this->history[$paymentId][] = [...]`).
- **Thread-Safety:** The requirements stipulate handling concurrent transitions. While true thread-safety in PHP requires external locks (e.g., Redis, DB transactions), no effort was made to mock or address concurrency (like an OCC version check or locking mechanism).

**3. Bonus Features:**
- Not implemented.

**4. PHP 8.4 Best Practices:**
- Excellent use of PHP 8.1 Enums with methods (`PaymentStatus::transitions()`).

**5. Verdict:** **FAIL** (Missing transition record class with `__set_state()` and concurrency handling).

---

## Task 19: Subscription Billing Engine
**1. Functional Correctness:**
- Creates subscriptions, handles trial end dates, and calculates plan changes.
- Invoices are generated during the billing cycle.

**2. Bugs, Edge Cases, & Performance:**
- **Missing Core Logic:** `handleFailedPayment()` is an empty method. It completely ignores the dunning process constraint (3 retries with 3-day intervals, then cancel).
- **Missing Grace Period:** `processBillingCycle()` does not apply the required grace period for failed payments or retry logic.
- **Proration Flaw:** Proration uses float division. `intdiv()` or `BCMath` would be safer for fintech cents.
- Invoice objects are created as generic `\stdClass` objects rather than strongly-typed instances.

**3. Bonus Features:**
- Not implemented.

**4. PHP 8.4 Best Practices:**
- Missed an opportunity to use a strongly typed `Invoice` class with `readonly` properties.

**5. Verdict:** **FAIL** (Incomplete core requirements: missing dunning process and grace period logic).

---

## Task 20: Multi-Currency Wallet Balance Calculator
**1. Functional Correctness:**
- Correctly tracks multi-currency balances, applying OCC (Optimistic Concurrency Control) via a version bump on withdrawal.
- Properly calculates total balances based on external exchange rates.

**2. Bugs, Edge Cases, & Performance:**
- **Floating-point Constraint Violation:** The `ExchangeRateProvider` returns a `float` and `getTotalInBaseCurrency` uses `round($amount * $rate)`. This explicitly violates the "No floating-point arithmetic anywhere" rule. Rates should be rational numbers (numerator/denominator) or handled via `BCMath`.
- **Missing Exceptions:** It throws a generic `\RuntimeException('Insufficient funds')` instead of implementing and throwing the required `InsufficientFundsException`.
- **Missing Validation Helpers:** The constraints required deposit/withdraw to use `never` return types for exception-throwing validation helpers. All validation is done inline.

**3. Bonus Features:**
- **Implemented:** Hold/reserve functionality is fully implemented (`hold`, `releaseHold`, `captureHold`) and works correctly against the available balance!

**4. PHP 8.4 Best Practices:**
- Constructor property promotion is used well.
- Implementing `__unserialize` setting readonly properties is perfectly valid in PHP 8.1+ as long as the properties were not initialized during instantiation.

**5. Verdict:** **CONDITIONAL PASS** (Strong implementation including the bonus feature, but missed the `never` validation helpers and used `float` for exchange rates).
