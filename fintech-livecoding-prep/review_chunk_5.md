# Code Review Report: Tasks 21-25

## Task 21: Token Bucket Rate Limiter
**1. Functional Correctness:**
The logic correctly calculates the refill amount based on elapsed time and enforces the capacity. The lazy refill implementation is mathematically sound and handles bursts well.

**2. Bugs, Edge Cases, and Performance:**
- **Constraint Violation:** The task requires that "Time must be mockable for testing." However, the solution relies on the global `time()` function directly. You should inject a `ClockInterface` (e.g., PSR-20) to make time deterministic in tests.
- **Thread Safety:** The in-memory array approach is not thread-safe across multiple PHP workers. While acceptable for a basic implementation, an interview discussion would require explaining how to adapt this for Redis or APCu with atomic operations.

**3. Bonus Features:**
- Neither sliding window logging nor Redis distribution were implemented.

**4. PHP 8.4 Best Practices:**
- Uses constructor property promotion but omits `readonly` on configuration properties (`$capacity`, `$refillRate`, `$refillInterval`) which are immutable.

**5. Overall Verdict:** CONDITIONAL PASS. (Needs time mockability to meet constraints).

---

## Task 22: Payment Gateway Abstract Router
**1. Functional Correctness:**
The router successfully implements the Strategy pattern, prioritizing gateways based on cost and priority, and properly falls back to the next available gateway if one fails during `execute()`.

**2. Bugs, Edge Cases, and Performance:**
- **Constraint Violation:** The task requires demonstrating contravariance by having the `supports()` method accept a union type. However, the implemented `supports(PaymentMethod $method)` is strictly typed and invariant. You would need to type hint a broader union or `mixed` type in the child classes to demonstrate contravariance.
- The `usort` implementation correctly sorts by cost and priority.

**3. Bonus Features:**
- **Circuit Breaker:** Successfully implemented per-gateway. Excellent addition!
- Traffic splitting for A/B testing was not implemented.

**4. PHP 8.4 Best Practices:**
- Good use of `readonly` classes and properties for DTOs (`ChargeRequest`, `ChargeResponse`). 
- Gateway classes are properly marked `final`.

**5. Overall Verdict:** CONDITIONAL PASS. (Missing contravariance demonstration).

---

## Task 23: Webhook Dispatcher with Exponential Backoff
**1. Functional Correctness:**
The retry scheduling logic is solid. It correctly calculates exponential backoff based on the current retry count and limits it to 5 retries.

**2. Bugs, Edge Cases, and Performance:**
- **Jitter:** Implemented correctly (`mt_rand(-25, 25) / 100`).
- **Retry Logic:** `retryFailed()` calls `scheduleRetry()`, which works, but if the delivery was already at max retries, it just stays failed. It should theoretically reset the count or allow a manual override.

**3. Bonus Features:**
- **Webhook Signatures:** Successfully implemented HMAC-SHA256 signature generation and verification.
- **Idempotency:** Implemented via `executeWithIdempotency()`.
- Dead-letter queue was not implemented.

**4. PHP 8.4 Best Practices:**
- Makes excellent use of Enums (`DeliveryStatus`).
- Class properties use proper typing.

**5. Overall Verdict:** PASS.

---

## Task 24: Round-Robin Gateway Load Balancer
**1. Functional Correctness:**
Implements weighted round-robin and keeps track of healthy/unhealthy nodes.

**2. Bugs, Edge Cases, and Performance:**
- **Constraint Violation:** The task requires the `getNextTarget()` algorithm to be `O(1)` or `O(log N)`. The current implementation loops through all targets to build a `healthyTargets` array on every single call, making it `O(N)`. This will not scale well under high frequency if there are many targets. A better approach would be maintaining a separate array/tree of active targets.
- Dynamic target changes can cause an abrupt jump in the sequence because it relies on `$this->current % $total`, but this is acceptable for basic weighted round-robin.

**3. Bonus Features:**
- Smooth weighted round-robin (nginx-style) and latency-aware routing were not implemented.

**4. PHP 8.4 Best Practices:**
- Solid typing and array destructuring.

**5. Overall Verdict:** CONDITIONAL PASS / FAIL. (Does not meet the `O(1)` or `O(log N)` complexity constraint).

---

## Task 25: Circuit Breaker for Bank API Integration
**1. Functional Correctness:**
The circuit breaker implements the correct state transitions (CLOSED -> OPEN -> HALF_OPEN). It intercepts failures, tracks timeouts, and correctly probes external services in the half-open state.

**2. Bugs, Edge Cases, and Performance:**
- `checkStateTransition` relies on `microtime(true)`, which works, but injecting a clock would be cleaner for testing time-dependent transitions.
- Fully wraps the API call using `__invoke()`.

**3. Bonus Features:**
- Tracking slow calls and exposing metrics were not implemented.

**4. PHP 8.4 Best Practices:**
- Uses PHP 8.1+ Enums (`CircuitState`).
- Did not use constructor property promotion for the configuration variables, despite using it in earlier tasks. Missed opportunity for cleaner syntax: `public function __construct(private int $failureThreshold = 5, ...)`
- `mixed` return type on the callable is perfectly valid.

**5. Overall Verdict:** PASS.
