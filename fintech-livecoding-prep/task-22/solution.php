<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task22;

class PaymentMethod
{
    public function __construct(
        public readonly string $network,
    ) {}
}

class CardPaymentMethod extends PaymentMethod
{
    public function __construct(
        string $network,
        public readonly string $cardNumber,
        public readonly string $expiry,
    ) {
        parent::__construct($network);
    }
}

class ChargeRequest
{
    public function __construct(
        public readonly int $amount,
        public readonly PaymentMethod $method,
    ) {}
}

class CardChargeRequest extends ChargeRequest
{
    public function __construct(
        int $amount,
        CardPaymentMethod $method,
        public readonly string $cvv,
    ) {
        parent::__construct($amount, $method);
    }
}

class ChargeResponse
{
    public function __construct(
        public readonly string $id,
        public readonly bool $success,
    ) {}
}

interface PaymentGateway
{
    public function charge(ChargeRequest $request): ChargeResponse;
    // Contravariance: parameter type can be widened in implementation
    public function supports(PaymentMethod $method): bool;
    public function isAvailable(): bool;
    public function getCost(): float;
    public function getName(): string;
}

class CircuitBreakerState
{
    public function __construct(
        public string $state = 'CLOSED',
        public int $failureCount = 0,
        public int $successCount = 0,
        public ?float $lastFailureTime = null,
    ) {}
}

final class StripeGateway implements PaymentGateway
{
    public function charge(ChargeRequest $request): ChargeResponse
    {
        return new StripeChargeResponse('suc_' . uniqid(), true, 'ch_' . uniqid());
    }

    // Contravariance in action: accepts a more general type
    public function supports(PaymentMethod $method): bool
    {
        return $method->network === 'visa' || $method->network === 'mastercard';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function getCost(): float
    {
        return 0.50;
    }

    public function getName(): string
    {
        return 'stripe';
    }
}

class StripeChargeResponse extends ChargeResponse
{
    public function __construct(
        string $id,
        bool $success,
        public readonly string $chargeId,
    ) {
        parent::__construct($id, $success);
    }
}

final class AdyenGateway implements PaymentGateway
{
    public function charge(ChargeRequest $request): ChargeResponse
    {
        return new ChargeResponse('ady_' . uniqid(), true);
    }

    // Contravariance: accepts a more specific type
    public function supports(PaymentMethod $method): bool
    {
        return $method instanceof CardPaymentMethod && $method->network === 'amex';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function getCost(): float
    {
        return 0.40;
    }

    public function getName(): string
    {
        return 'adyen';
    }
}

class PaymentGatewayRouter
{
    private array $gateways = [];
    private array $circuitBreakers = [];

    public function addGateway(PaymentGateway $gateway, int $priority): void
    {
        $this->gateways[] = ['gateway' => $gateway, 'priority' => $priority];
    }

    public function route(ChargeRequest $request): PaymentGateway
    {
        $eligible = $this->getEligible($request);
        if (empty($eligible)) {
            throw new \RuntimeException('No eligible gateway');
        }
        return $eligible[0]['gateway'];
    }

    public function execute(ChargeRequest $request): ChargeResponse
    {
        $errors = [];
        foreach ($this->getAttemptOrder($request) as $item) {
            $gateway = $item['gateway'];
            if ($this->isCircuitOpen($gateway)) {
                $errors[] = $gateway->getName() . ' circuit open';
                continue;
            }
            try {
                $response = $gateway->charge($request);
                $this->recordSuccess($gateway);
                return $response;
            } catch (\Throwable $e) {
                $this->recordFailure($gateway);
                $errors[] = $e->getMessage();
                continue;
            }
        }
        throw new \RuntimeException('All gateways failed: ' . implode(', ', $errors));
    }

    private function getEligible(ChargeRequest $request): array
    {
        $eligible = [];
        foreach ($this->gateways as $item) {
            $g = $item['gateway'];
            if ($g->supports($request->method) && $g->isAvailable()) {
                $eligible[] = ['gateway' => $g, 'priority' => $item['priority']];
            }
        }

        usort($eligible, function ($a, $b) {
            $costDiff = $a['gateway']->getCost() - $b['gateway']->getCost();
            if ($costDiff !== 0.0) {
                return $costDiff < 0 ? -1 : 1;
            }
            return $b['priority'] <=> $a['priority'];
        });

        return $eligible;
    }

    private function getAttemptOrder(ChargeRequest $request): array
    {
        return $this->getEligible($request);
    }

    private function isCircuitOpen(PaymentGateway $gateway): bool
    {
        $cb = $this->circuitBreakers[$gateway->getName()] ?? null;
        if ($cb === null) {
            return false;
        }
        if ($cb->state === 'OPEN') {
            if ($cb->lastFailureTime !== null && (microtime(true) * 1000 - $cb->lastFailureTime) > 30000) {
                $cb->state = 'HALF_OPEN';
                return false;
            }
            return true;
        }
        return false;
    }

    private function recordSuccess(PaymentGateway $gateway): void
    {
        $name = $gateway->getName();
        if (!isset($this->circuitBreakers[$name])) {
            $this->circuitBreakers[$name] = new CircuitBreakerState();
        }
        $cb = $this->circuitBreakers[$name];
        $cb->successCount++;
        $cb->failureCount = 0;
        if ($cb->state === 'HALF_OPEN') {
            $cb->state = 'CLOSED';
        }
    }

    private function recordFailure(PaymentGateway $gateway): void
    {
        $name = $gateway->getName();
        if (!isset($this->circuitBreakers[$name])) {
            $this->circuitBreakers[$name] = new CircuitBreakerState();
        }
        $cb = $this->circuitBreakers[$name];
        $cb->failureCount++;
        $cb->lastFailureTime = microtime(true) * 1000;
        if ($cb->state === 'HALF_OPEN' || $cb->failureCount >= 3) {
            $cb->state = 'OPEN';
        }
    }
}
