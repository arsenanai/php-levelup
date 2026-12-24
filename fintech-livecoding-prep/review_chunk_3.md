# Fintech Livecoding Prep - Review Chunk 3 (Tasks 11-15)

## Task 11: Optimistic Concurrency Control Ledger
**1. Functional Correctness:** 
The solution implements the basic mechanics of OCC (version checking and incrementing). However, the interface requires `credit` and `debit` to return a `LedgerResult` object, but the solution returns an array.

**2. Bugs, Edge Cases, or Performance Issues:** 
- **Critical Bug:** The float `$amount` is cast to an `int` during addition/subtraction (`(int)($acc['balance'] + $amount)`). This will truncate decimals, leading to a loss of precision, which is unacceptable in a financial application. 
- Returning an array instead of a strict DTO/class bypasses type safety.

**3. Bonus Features:** 
- Retry loop in the service layer: **Not Implemented**.
- `getHistory` method: **Not Implemented**.

**4. PHP 8.4 Best Practices:** 
- The codebase lacks modern features like Property Hooks or readonly classes for the results (since `LedgerResult` was omitted entirely). 

**5. Overall Verdict:** **FAIL**
The floating-point truncation bug and failure to follow the defined interface contract lead to a fail.

---

## Task 12: Semaphore-based Bank Payout Rate Limiter
**1. Functional Correctness:** 
The solution correctly implements the semaphore pattern to limit concurrency, and `execute()` correctly wraps the acquire/release in a `try...finally` block to ensure slots are freed upon exceptions.

**2. Bugs, Edge Cases, or Performance Issues:** 
- Polling via `usleep` is acceptable for a simulated in-memory exercise, but CPU intensive. 
- **Fairness:** The implementation lacks a queue. Because multiple blocked callers just wake up and try to acquire the lock concurrently, there's no guarantee of FIFO order. A caller might starve if others keep grabbing the lock first.

**3. Bonus Features:** 
- Timeout ordering queue (FIFO): **Not Implemented**.
- Metrics tracking: **Not Implemented**.

**4. PHP 8.4 Best Practices:** 
- Missed an opportunity to use Constructor Property Promotion for `$maxConcurrent`.

**5. Overall Verdict:** **CONDITIONAL PASS**
Functionally it restricts concurrency, but misses fairness guarantees and modern PHP syntax features.

---

## Task 13: Pessimistic Locking Wallet Repository
**1. Functional Correctness:** 
The repository simulates `findAndLock` correctly for basic non-blocking "NOWAIT" semantics. Transaction stacking is managed adequately.

**2. Bugs, Edge Cases, or Performance Issues:** 
- **Broken Deadlock Detection:** The `detectDeadlock()` method relies on the `$this->lockWaiters` array, but this array is **never populated** anywhere in the codebase. Therefore, deadlock detection is effectively dead code.
- `findAndLock` is specified to return `null` if locked, which is fine, but since it doesn't queue waiters, deadlocks of the type where threads hold locks and wait for others are impossible to simulate or detect accurately anyway.

**3. Bonus Features:** 
- Deadlock detection with victim selection: **Attempted but completely broken**.
- Lock timeout: **Implemented**.

**4. PHP 8.4 Best Practices:** 
- `Operation` class uses PHP 8.1+ `readonly` properties correctly.

**5. Overall Verdict:** **FAIL**
The core bonus feature (deadlock detection) is essentially dead code, and the transaction management lacks robustness for actual waiting locks.

---

## Task 14: Asynchronous Ledger Batch Queue
**1. Functional Correctness:** 
The `inFlight` mechanism correctly ensures that only one batch per account is processed at any given time, allowing for per-account sequential processing and cross-account parallelism.

**2. Bugs, Edge Cases, or Performance Issues:** 
- **Starvation Risk:** `dequeue()` iterates over the `$this->queues` array using `foreach`. In PHP, array iteration order is insertion order. When an account's queue is emptied, its key remains in the same position in the array. If a high-volume account continuously receives new entries, it will consistently be picked up first in the loop, potentially starving newer accounts at the end of the array. The queue should be `unset` and re-appended to push it to the back.

**3. Bonus Features:** 
- Priority levels: **Not Implemented**.
- Poison message strategy: **Not Implemented**.

**4. PHP 8.4 Best Practices:** 
- Uses modern `readonly` properties for `LedgerEntry`.

**5. Overall Verdict:** **CONDITIONAL PASS**
The parallel isolation works, but the starvation edge case is a significant flaw in a high-throughput system.

---

## Task 15: Double-Entry Bookkeeping Engine
**1. Functional Correctness:** 
Validates debits against credits successfully. However, it fails on a core accounting requirement: `getAccountBalance()`.

**2. Bugs, Edge Cases, or Performance Issues:** 
- **Accounting Bug:** `getAccountBalance()` always returns `debits - credits` indiscriminately. The task explicitly requires considering normal balance sides (Assets/Expenses = normal debit, Liabilities/Equity/Revenue = normal credit). If an account is a Liability, a positive balance should represent `credits - debits`.
- Hardcodes the currency to `'USD'` in `getAccountBalance()`, which is an inflexible assumption not specified by the task.

**3. Bonus Features:** 
- Reversing entries: **Implemented**.
- Date-range balance reporting (`getBalancesAsOf`): **Implemented incorrectly** (it completely ignores the `$date` parameter and just returns the current trial balance).

**4. PHP 8.4 Best Practices:** 
- Good use of `enum` for `AccountType`.
- Uses `match` nicely for decimal precision calculation in `Money`.

**5. Overall Verdict:** **FAIL**
Failing to account for normal balance direction is a critical domain logic failure for a double-entry ledger. Date range reporting is also stubbed out but non-functional.
