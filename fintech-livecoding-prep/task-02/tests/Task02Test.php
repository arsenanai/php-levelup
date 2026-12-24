<?php

namespace FintechLiveCoding\Task02;

use PHPUnit\Framework\TestCase;

class Task02Test extends TestCase
{
    private BINRouter $router;

    protected function setUp(): void
    {
        $this->router = new BINRouter();
        $this->router->addRoute('4', 'visa_default');
        $this->router->addRoute('51', 'mc_default');
        $this->router->addRoute('412345', 'visa_premium');
        $this->router->addRoute('400000', 'visa_corporate');
    }

    public function test_routes_by_longest_prefix_match(): void
    {
        self::assertSame('visa_premium', $this->router->route('4123456789012345'));
    }

    public function test_falls_back_to_shorter_prefix(): void
    {
        self::assertSame('visa_default', $this->router->route('4222222222222222'));
    }

    public function test_returns_null_for_unknown_bin(): void
    {
        self::assertNull($this->router->route('3000000000000000'));
    }

    public function test_exact_match_on_short_prefix(): void
    {
        self::assertSame('mc_default', $this->router->route('5123456789012345'));
    }

    public function test_removes_route(): void
    {
        $this->router->removeRoute('412345');
        self::assertSame('visa_default', $this->router->route('4123456789012345'));
    }

    public function test_multiple_routes_same_merchant(): void
    {
        $this->router->addRoute('400000', 'visa_corporate_replaced');
        self::assertSame('visa_corporate_replaced', $this->router->route('4000000000000000'));
    }

    public function test_handles_19_digit_pan(): void
    {
        $this->router->addRoute('123456', 'test_gateway');
        self::assertSame('test_gateway', $this->router->route('1234567890123456789'));
    }

    public function test_empty_router_returns_null(): void
    {
        $empty = new BINRouter();
        self::assertNull($empty->route('4111111111111111'));
    }

    public function test_wildcard_matching(): void
    {
        $this->router->addRoute('4*', 'visa_wildcard');
        $this->router->addRoute('41', 'visa_premium_short');
        
        // PAN 41... matches 'visa_premium' (412345), 'visa_premium_short' (41), 'visa_wildcard' (4*), 'visa_default' (4)
        $routes = $this->router->findAllRoutes('4123456789012345');
        
        // Longest/most specific should be first
        self::assertContains('visa_premium', $routes);
        self::assertContains('visa_premium_short', $routes);
        self::assertContains('visa_wildcard', $routes);
        self::assertContains('visa_default', $routes);
        
        // Expected order: visa_premium (6), visa_premium_short (2), visa_wildcard (2), visa_default (1)
        // Note: visa_premium_short and visa_wildcard both have length 2. Literal match (41) should be more specific than wildcard (4*).
        self::assertEquals('visa_premium', $routes[0]);
        self::assertEquals('visa_premium_short', $routes[1]);
        self::assertEquals('visa_wildcard', $routes[2]);
        self::assertEquals('visa_default', $routes[3]);
    }
}
