# Task 22: Payment Gateway Abstract Router

## Context
A payment platform must route transactions to different gateways (Stripe, Adyen, Braintree) based on configurable criteria: card network, cost, availability, and region.

## Problem
Implement a `PaymentGatewayRouter` using the Strategy pattern.

```php
interface PaymentGateway {
    public function charge(ChargeRequest $request): ChargeResponse;
    public function supports(PaymentMethod $method): bool;
    public function isAvailable(): bool;
    public function getCost(): float; // per-transaction cost in cents
}

class PaymentGatewayRouter {
    public function addGateway(PaymentGateway $gateway, int $priority): void;
    public function route(ChargeRequest $request): PaymentGateway;
    public function execute(ChargeRequest $request): ChargeResponse;
}
```

- `route()` selects the best gateway considering:
  1. Must `support()` the payment method.
  2. Must be `isAvailable()` (healthy).
  3. Lowest cost among eligible.
  4. If equal cost, highest priority wins.
- `execute()` routes then charges. If the gateway fails, **failover** to the next best gateway.
- Implement at least 2 mock gateways: `StripeGateway` and `AdyenGateway`.

## Constraints
- Must not modify routing logic to add a new gateway.
- Failover must be transparent to the caller.
- Handle partial failures (gateway A charges but response is lost).
- Gateway implementations must be `final` classes to prevent inheritance abuse.
- Demonstrate covariance: `ChargeResponse` child types per gateway (e.g., `StripeChargeResponse extends ChargeResponse`).
- Demonstrate contravariance: gateway `supports()` method must accept a union type.

## Bonus
- Implement a circuit breaker per gateway (track failure rate, auto-disable).
- Add percentage-based traffic splitting for A/B testing.

## Evaluation Criteria
- Clean Strategy pattern
- Failover logic correctness
- Extensibility
- Error handling
