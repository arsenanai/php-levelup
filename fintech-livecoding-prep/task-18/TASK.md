# Task 18: Payment Intent Lifecycle State Machine

## Context
A payment goes through well-defined states: created, requires action, processing, succeeded, failed, refunded. Invalid transitions (e.g., succeeded → failed) must be rejected. This is the core of Stripe's Payment Intent model.

## Problem
Implement a `PaymentStateMachine` that enforces valid state transitions.

```php
enum PaymentStatus {
    case REQUIRES_PAYMENT_METHOD;
    case REQUIRES_CONFIRMATION;
    case REQUIRES_ACTION;
    case PROCESSING;
    case SUCCEEDED;
    case FAILED;
    case CANCELED;
    case REFUNDED;
    case PARTIALLY_REFUNDED;
}

class PaymentStateMachine {
    public function transition(string $paymentId, PaymentStatus $newStatus, array $context = []): void;
    public function getValidTransitions(string $paymentId): array;
    public function getStatus(string $paymentId): PaymentStatus;
    public function canTransition(string $paymentId, PaymentStatus $newStatus): bool;
}
```

- `transition()` validates and executes a state change. Throws `InvalidTransitionException` if disallowed.
- Valid transitions:
  - REQUIRES_PAYMENT_METHOD → REQUIRES_CONFIRMATION, CANCELED
  - REQUIRES_CONFIRMATION → REQUIRES_ACTION, PROCESSING, FAILED, CANCELED
  - REQUIRES_ACTION → PROCESSING, FAILED
  - PROCESSING → SUCCEEDED, FAILED
  - SUCCEEDED → REFUNDED, PARTIALLY_REFUNDED
  - PARTIALLY_REFUNDED → REFUNDED, PARTIALLY_REFUNDED
- Each transition can have guard conditions (e.g., refund requires a reason).

## Constraints
- Thread-safe: concurrent transitions for the same payment must be handled.
- Full audit trail: each transition is recorded with timestamp and reason.
- Use PHP 8 `match` expression for transition validation (not if-else chains).
- `PaymentStatus` enum must have a `transitions(): array` method using `match` that returns valid next states.
- Implement `__set_state()` on the transition record class to support `var_export()`.

## Bonus
- Add async webhook dispatch on status change.
- Implement timeout transitions (e.g., REQUIRES_ACTION → FAILED after 15 min).

## Evaluation Criteria
- Correct state machine implementation
- Guard condition enforcement
- Immutable transition history
- Clean enum/map-based design (not if-else spaghetti)
