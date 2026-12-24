# Task 25: Circuit Breaker for Bank API Integration

## Context
External bank APIs can fail or become slow. A circuit breaker prevents cascading failures by failing fast when a downstream service is unhealthy, instead of wasting resources on doomed calls.

## Problem
Implement a `CircuitBreaker` wrapping any external API call.

```php
class CircuitBreaker {
    public function __construct(
        private int $failureThreshold = 5,
        private int $timeoutMs = 30000,
        private int $halfOpenMaxRequests = 3,
    );

    public function call(callable $apiCall): mixed;
    public function getState(): CircuitState;
    public function reset(): void;
}

enum CircuitState {
    case CLOSED;    // normal operation
    case OPEN;      // failing fast
    case HALF_OPEN; // testing the waters
}
```

- **CLOSED**: calls pass through. Track failures. When `$failureThreshold` consecutive failures reached → OPEN.
- **OPEN**: all calls fail immediately with `CircuitOpenException`. After `$timeoutMs` → HALF_OPEN.
- **HALF_OPEN**: allow limited calls (`$halfOpenMaxRequests`). If any succeeds → CLOSED (reset failure count). If any fails → OPEN again.
- Must track failure counts, success counts, and last failure time.

## Constraints
- Thread-safe (or discuss how to make it so in multi-worker PHP).
- Mock the actual API call for testing.
- CircuitBreaker must be invocable (`__invoke`) for use as a callable wrapper.
- The callable passed to circuit breaker must use proper union type declarations.

## Bonus
- Track slow calls as failures (response > 5s).
- Expose metrics: failure rate, request count, state transitions.

## Evaluation Criteria
- Correct state machine transitions
- Threshold and timeout behavior
- Half-open probe logic
- Clean wrapping of external calls
