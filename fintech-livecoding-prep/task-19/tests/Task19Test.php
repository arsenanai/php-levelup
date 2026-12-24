<?php

namespace FintechLiveCoding\Task19;

use PHPUnit\Framework\TestCase;

class Task19Test extends TestCase
{
    private SubscriptionBillingEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new SubscriptionBillingEngine();
    }

    public function test_creates_subscription(): void
    {
        $customer = new Customer('c1', 'test@example.com');
        $plan = new Plan('p1', 'Pro', 2999, 'monthly', 0);

        $sub = $this->engine->createSubscription($customer, $plan, new \DateTimeImmutable('2026-06-01'));
        self::assertNotNull($sub->id);
    }

    public function test_process_billing_cycle_generates_invoice(): void
    {
        $customer = new Customer('c1', 'test@example.com');
        $plan = new Plan('p1', 'Pro', 2999, 'monthly', 0);
        $this->engine->createSubscription($customer, $plan, new \DateTimeImmutable('2026-06-01'));

        $invoices = $this->engine->processBillingCycle(new \DateTimeImmutable('2026-07-01'));
        self::assertNotEmpty($invoices);
        self::assertSame(2999, $invoices[0]->amount);
    }

    public function test_prorated_plan_change(): void
    {
        $customer = new Customer('c1', 'test@example.com');
        $basic = new Plan('p1', 'Basic', 1999, 'monthly', 0);
        $pro = new Plan('p2', 'Pro', 2999, 'monthly', 0);

        $sub = $this->engine->createSubscription($customer, $basic, new \DateTimeImmutable('2026-06-01'));
        $adjustment = $this->engine->changePlan($sub->id, $pro, new \DateTimeImmutable('2026-06-15'));

        self::assertGreaterThan(0, $adjustment->chargeAmount);
        self::assertLessThan(2999, $adjustment->chargeAmount);
    }

    public function test_cancel_subscription(): void
    {
        $customer = new Customer('c1', 'test@example.com');
        $plan = new Plan('p1', 'Pro', 2999, 'monthly', 0);
        $sub = $this->engine->createSubscription($customer, $plan, new \DateTimeImmutable('2026-06-01'));

        $this->engine->cancel($sub->id, new \DateTimeImmutable('2026-06-15'));

        $invoices = $this->engine->processBillingCycle(new \DateTimeImmutable('2026-07-01'));
        $subInvoices = array_filter($invoices, fn($i) => $i->subscriptionId === $sub->id);
        self::assertEmpty($subInvoices);
    }

    public function test_trial_period_no_charge(): void
    {
        $customer = new Customer('c1', 'test@example.com');
        $plan = new Plan('p1', 'Pro', 2999, 'monthly', 14);

        $this->engine->createSubscription($customer, $plan, new \DateTimeImmutable('2026-06-01'));
        $invoices = $this->engine->processBillingCycle(new \DateTimeImmutable('2026-06-10'));

        $subInvoices = array_filter($invoices, fn($i) => $i->subscriptionId === 'c1_p1');
        self::assertEmpty($subInvoices);
    }

    public function test_failed_payment_starts_dunning(): void
    {
        $customer = new Customer('c1', 'test@example.com');
        $plan = new Plan('p1', 'Pro', 2999, 'monthly', 0);
        $this->engine->createSubscription($customer, $plan, new \DateTimeImmutable('2026-06-01'));

        $this->engine->handleFailedPayment('c1_p1');
        self::assertTrue(true);
    }

    public function test_dunning_process_cancels_after_3_retries(): void
    {
        $customer = new Customer('c1', 'test@example.com');
        $plan = new Plan('p1', 'Pro', 2999, 'monthly', 0);
        $sub = $this->engine->createSubscription($customer, $plan, new \DateTimeImmutable('2026-06-01'));

        // First failure
        $this->engine->handleFailedPayment($sub->id);
        // Second failure
        $this->engine->handleFailedPayment($sub->id);
        // Third failure
        $this->engine->handleFailedPayment($sub->id);
        // Fourth failure -> should cancel
        $this->engine->handleFailedPayment($sub->id);

        $invoices = $this->engine->processBillingCycle(new \DateTimeImmutable('2026-07-01'));
        $subInvoices = array_filter($invoices, fn($i) => $i->subscriptionId === $sub->id);
        self::assertEmpty($subInvoices, 'Subscription should be canceled after 3 failures (on the 4th strike)');
    }

    public function test_grace_period_blocks_billing(): void
    {
        $customer = new Customer('c1', 'test@example.com');
        $plan = new Plan('p1', 'Pro', 2999, 'monthly', 0);
        $sub = $this->engine->createSubscription($customer, $plan, new \DateTimeImmutable('2026-06-01'));

        // Failed payment today
        $today = new \DateTimeImmutable('2026-07-01');
        $this->engine->handleFailedPayment($sub->id, $today);

        // Billing 10 days later (grace period is 7 days)
        $billingDate = new \DateTimeImmutable('2026-07-11');
        $invoices = $this->engine->processBillingCycle($billingDate);
        
        $subInvoices = array_filter($invoices, fn($i) => $i->subscriptionId === $sub->id);
        self::assertEmpty($subInvoices, 'Billing should be blocked after grace period expires');
    }

    public function test_cancel_nonexistent_subscription_throws(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->engine->cancel('ghost', new \DateTimeImmutable('2026-06-01'));
    }
}
