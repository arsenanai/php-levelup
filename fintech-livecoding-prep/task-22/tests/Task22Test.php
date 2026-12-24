<?php

namespace FintechLiveCoding\Task22;

use PHPUnit\Framework\TestCase;

class Task22Test extends TestCase
{
    private PaymentGatewayRouter $router;
    private PaymentGateway $stripe;
    private PaymentGateway $adyen;

    protected function setUp(): void
    {
        $this->stripe = new class implements PaymentGateway {
            public function charge(ChargeRequest $request): ChargeResponse { return new ChargeResponse('suc_1', true); }
            public function supports(PaymentMethod $method): bool { return $method->network === 'visa'; }
            public function isAvailable(): bool { return true; }
            public function getCost(): float { return 0.50; }
            public function getName(): string { return 'test_stripe'; }
        };

        $this->adyen = new class implements PaymentGateway {
            public function charge(ChargeRequest $request): ChargeResponse { return new ChargeResponse('ady_1', true); }
            public function supports(PaymentMethod $method): bool { return true; }
            public function isAvailable(): bool { return true; }
            public function getCost(): float { return 0.40; }
            public function getName(): string { return 'test_adyen'; }
        };

        $this->router = new PaymentGatewayRouter();
    }

    public function test_routes_to_lowest_cost_eligible(): void
    {
        $this->router->addGateway($this->stripe, 1);
        $this->router->addGateway($this->adyen, 1);

        $request = new ChargeRequest(1000, new PaymentMethod('visa'));
        $gateway = $this->router->route($request);

        self::assertSame(0.40, $gateway->getCost());
    }

    public function test_routes_by_support(): void
    {
        $mastercardOnly = new class implements PaymentGateway {
            public function charge(ChargeRequest $request): ChargeResponse { return new ChargeResponse('mc_1', true); }
            public function supports(PaymentMethod $method): bool { return $method->network === 'mastercard'; }
            public function isAvailable(): bool { return true; }
            public function getCost(): float { return 0.30; }
            public function getName(): string { return 'test_mc'; }
        };

        $this->router->addGateway($this->stripe, 1);
        $this->router->addGateway($mastercardOnly, 2);

        $request = new ChargeRequest(1000, new PaymentMethod('mastercard'));
        $gateway = $this->router->route($request);

        self::assertSame(0.30, $gateway->getCost());
    }

    public function test_execute_returns_response(): void
    {
        $this->router->addGateway($this->adyen, 1);
        $response = $this->router->execute(new ChargeRequest(1000, new PaymentMethod('visa')));

        self::assertTrue($response->success);
    }

    public function test_failover_on_gateway_failure(): void
    {
        $failing = new class implements PaymentGateway {
            public function charge(ChargeRequest $request): ChargeResponse { throw new \RuntimeException('down'); }
            public function supports(PaymentMethod $method): bool { return true; }
            public function isAvailable(): bool { return true; }
            public function getCost(): float { return 0.10; }
            public function getName(): string { return 'test_fail'; }
        };

        $this->router->addGateway($failing, 1);
        $this->router->addGateway($this->adyen, 2);

        $response = $this->router->execute(new ChargeRequest(1000, new PaymentMethod('visa')));
        self::assertTrue($response->success);
    }

    public function test_no_eligible_gateway_throws(): void
    {
        $gateway = new class implements PaymentGateway {
            public function charge(ChargeRequest $request): ChargeResponse { throw new \RuntimeException('down'); }
            public function supports(PaymentMethod $method): bool { return false; }
            public function isAvailable(): bool { return false; }
            public function getCost(): float { return 999; }
            public function getName(): string { return 'test_noop'; }
        };

        $this->router->addGateway($gateway, 1);
        $this->expectException(\RuntimeException::class);
        $this->router->execute(new ChargeRequest(1000, new PaymentMethod('visa')));
    }

    // ─── PHP Language: final classes, covariance ───────────────────────

    public function test_concrete_gateway_is_final(): void
    {
        $ref = new \ReflectionClass(StripeGateway::class);
        self::assertTrue($ref->isFinal());
    }

    public function test_covariant_return_type(): void
    {
        $gateway = new StripeGateway();
        $response = $gateway->charge(new ChargeRequest(1000, new PaymentMethod('visa')));
        self::assertInstanceOf(StripeChargeResponse::class, $response);
    }

    public function test_supports_accepts_union_type(): void
    {
        $gateway = new StripeGateway();
        self::assertTrue($gateway->supports(new PaymentMethod('visa')));
    }

    public function test_supports_contravariance(): void
    {
        $adyen = new AdyenGateway();
        
        // Adyen supports CardPaymentMethod where network is amex
        self::assertFalse($adyen->supports(new PaymentMethod('amex')), 'Adyen should not support generic PaymentMethod');
        self::assertFalse($adyen->supports(new CardPaymentMethod('visa', '123', '12/25')), 'Adyen should not support visa card');
        self::assertTrue($adyen->supports(new CardPaymentMethod('amex', '123', '12/25')), 'Adyen should support amex card');
    }
}
