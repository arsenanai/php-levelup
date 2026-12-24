<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task19;

class Customer
{
    public function __construct(
        public readonly string $id,
        public readonly string $email,
    ) {}
}

class Plan
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $amountCents,
        public readonly string $interval,
        public readonly int $trialDays,
    ) {}
}

class Subscription
{
    public function __construct(
        public readonly string $id,
        public readonly string $customerId,
        public readonly string $planId,
        public readonly \DateTimeImmutable $startDate,
        public readonly ?\DateTimeImmutable $trialEnd = null,
        public readonly bool $active = true,
        public readonly int $failureCount = 0,
        public readonly ?\DateTimeImmutable $lastFailureDate = null,
    ) {}
}

class BillingAdjustment
{
    public function __construct(
        public readonly int $chargeAmount,
        public readonly int $creditAmount,
        public readonly string $description,
    ) {}
}

class SubscriptionBillingEngine
{
    private array $subscriptions = [];
    private array $invoiceCounter = [];
    private int $gracePeriodDays = 7;

    public function createSubscription(Customer $customer, Plan $plan, \DateTimeImmutable $startDate): Subscription
    {
        $id = $customer->id . '_' . $plan->id;
        $trialEnd = $plan->trialDays > 0 ? $startDate->modify("+{$plan->trialDays} days") : null;
        $sub = new Subscription($id, $customer->id, $plan->id, $startDate, $trialEnd);
        $this->subscriptions[$id] = [
            'subscription' => $sub,
            'plan' => $plan,
            'customer' => $customer,
        ];
        return $sub;
    }

    public function changePlan(string $subscriptionId, Plan $newPlan, \DateTimeImmutable $changeDate): BillingAdjustment
    {
        if (!isset($this->subscriptions[$subscriptionId])) {
            throw new \RuntimeException('Subscription not found');
        }

        $data = &$this->subscriptions[$subscriptionId];
        $oldPlan = $data['plan'];
        $sub = $data['subscription'];

        $start = $sub->startDate;
        $cycleEnd = $start->modify('+1 month');
        $daysInCycle = (int) $start->diff($cycleEnd)->days;
        if ($daysInCycle === 0) $daysInCycle = 30; // safety

        $daysUsed = (int) $start->diff($changeDate)->days;
        $daysRemaining = max(0, $daysInCycle - $daysUsed);

        // Accurate proration using integer cents (multiply first, then divide)
        $credit = intdiv($oldPlan->amountCents * $daysRemaining, $daysInCycle);
        $charge = intdiv($newPlan->amountCents * $daysRemaining, $daysInCycle);

        $adjustment = new BillingAdjustment(
            chargeAmount: max(0, $charge - $credit),
            creditAmount: max(0, $credit - $charge),
            description: "Plan change from {$oldPlan->name} to {$newPlan->name}",
        );

        $data['plan'] = $newPlan;
        $data['subscription'] = new Subscription(
            $sub->id, $sub->customerId, $newPlan->id, $changeDate, null, true,
        );

        return $adjustment;
    }

    public function cancel(string $subscriptionId, \DateTimeImmutable $cancelDate): void
    {
        if (!isset($this->subscriptions[$subscriptionId])) {
            throw new \RuntimeException('Subscription not found');
        }
        $data = &$this->subscriptions[$subscriptionId];
        $sub = $data['subscription'];
        $data['subscription'] = new Subscription(
            $sub->id, $sub->customerId, $sub->planId, $sub->startDate, $sub->trialEnd, false,
            $sub->failureCount, $sub->lastFailureDate
        );
    }

    public function processBillingCycle(\DateTimeImmutable $cycleDate): array
    {
        $invoices = [];
        foreach ($this->subscriptions as $id => $data) {
            $sub = $data['subscription'];
            $plan = $data['plan'];

            if (!$sub->active) {
                continue;
            }

            // Trial check
            if ($sub->trialEnd !== null && $cycleDate < $sub->trialEnd) {
                continue;
            }

            // Grace period check: if in dunning and past grace period, skip billing or it's handled by dunning
            if ($sub->failureCount > 0 && $sub->lastFailureDate !== null) {
                $graceEnd = $sub->lastFailureDate->modify("+{$this->gracePeriodDays} days");
                if ($cycleDate > $graceEnd) {
                    continue; // Skip billing for subscriptions past grace period
                }
            }

            $invoice = new \stdClass();
            $invoice->id = 'inv_' . ($this->invoiceCounter[$id] ?? 0);
            $this->invoiceCounter[$id] = ($this->invoiceCounter[$id] ?? 0) + 1;
            $invoice->subscriptionId = $id;
            $invoice->amount = $plan->amountCents;
            $invoice->currency = 'USD';
            $invoice->createdAt = $cycleDate;
            $invoices[] = $invoice;
        }
        return $invoices;
    }

    public function handleFailedPayment(string $subscriptionId, ?\DateTimeImmutable $date = null): void
    {
        if (!isset($this->subscriptions[$subscriptionId])) {
            throw new \RuntimeException('Subscription not found');
        }

        $data = &$this->subscriptions[$subscriptionId];
        $sub = $data['subscription'];
        $newCount = $sub->failureCount + 1;
        $failureDate = $date ?? new \DateTimeImmutable();

        if ($newCount >= 4) { // 3 retries, then cancel on 4th failure
            $data['subscription'] = new Subscription(
                $sub->id, $sub->customerId, $sub->planId, $sub->startDate, $sub->trialEnd, false,
                $newCount, $failureDate
            );
        } else {
            $data['subscription'] = new Subscription(
                $sub->id, $sub->customerId, $sub->planId, $sub->startDate, $sub->trialEnd, true,
                $newCount, $failureDate
            );
        }
    }
}
