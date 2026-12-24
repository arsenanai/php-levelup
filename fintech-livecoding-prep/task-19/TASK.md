# Task 19: Subscription Billing Engine

## Context
SaaS fintech platforms charge recurring subscriptions. Billing must handle prorated upgrades, downgrades, free trials, grace periods for failed payments, and multi-tier plans.

## Problem
Implement a `SubscriptionBillingEngine` that handles the core billing logic.

```php
class SubscriptionBillingEngine {
    public function createSubscription(Customer $customer, Plan $plan, \DateTimeImmutable $startDate): Subscription;
    public function changePlan(string $subscriptionId, Plan $newPlan, \DateTimeImmutable $changeDate): BillingAdjustment;
    public function cancel(string $subscriptionId, \DateTimeImmutable $cancelDate): void;
    public function processBillingCycle(\DateTimeImmutable $cycleDate): array; // returns invoices
    public function handleFailedPayment(string $subscriptionId): void;
}
```

- `createSubscription()` creates a subscription with trial period support.
- `changePlan()` computes prorated credit for unused portion of old plan and charge for new plan.
- `processBillingCycle()` generates invoices for all active subscriptions. Applies grace period for failed payments (retry logic).
- `handleFailedPayment()` starts the dunning process (3 retries with 3-day intervals, then cancel).
- Plans have: interval (monthly/yearly), amount in cents, trial period days.

## Constraints
- Proration must be accurate to the day.
- No double-billing on plan change.
- Failed payment handling must be idempotent.

## Bonus
- Support quantity-based pricing (e.g., $10 per seat).
- Add coupon/discount application to specific cycles.

## Evaluation Criteria
- Proration accuracy
- Billing cycle processing correctness
- Grace period and dunning logic
- Idempotency in billing
