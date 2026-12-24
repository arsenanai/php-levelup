<?php

namespace FintechLiveCoding\Task21;

use PHPUnit\Framework\TestCase;

class MockClock implements ClockInterface
{
    public int $currentTime = 1600000000;
    public function now(): int { return $this->currentTime; }
    public function advance(int $seconds): void { $this->currentTime += $seconds; }
}

class Task21Test extends TestCase
{
    private MockClock $clock;

    protected function setUp(): void
    {
        $this->clock = new MockClock();
    }

    public function test_consume_allows_within_capacity(): void
    {
        $limiter = new TokenBucketRateLimiter(10, 1, 1, $this->clock);
        self::assertTrue($limiter->consume('client_1', 5));
    }

    public function test_consume_blocks_when_exhausted(): void
    {
        $limiter = new TokenBucketRateLimiter(3, 5, 1, $this->clock);
        $limiter->consume('client_1', 3);
        self::assertFalse($limiter->consume('client_1', 1));
    }

    public function test_refills_over_time(): void
    {
        $limiter = new TokenBucketRateLimiter(5, 10, 1, $this->clock);
        $limiter->consume('client_1', 5);
        
        $this->clock->advance(1);
        self::assertTrue($limiter->consume('client_1', 5));
    }

    public function test_get_available_tokens(): void
    {
        $limiter = new TokenBucketRateLimiter(10, 5, 1, $this->clock);
        self::assertSame(10, $limiter->getAvailableTokens('client_1'));
        $limiter->consume('client_1', 3);
        self::assertSame(7, $limiter->getAvailableTokens('client_1'));
    }

    public function test_capacity_ceiling(): void
    {
        $limiter = new TokenBucketRateLimiter(5, 10, 1, $this->clock);
        $this->clock->advance(2);
        self::assertSame(5, $limiter->getAvailableTokens('client_1'));
    }

    public function test_reset_restores_full(): void
    {
        $limiter = new TokenBucketRateLimiter(10, 1, 1, $this->clock);
        $limiter->consume('client_1', 10);
        $limiter->reset('client_1');
        self::assertSame(10, $limiter->getAvailableTokens('client_1'));
    }

    public function test_clients_are_isolated(): void
    {
        $limiter = new TokenBucketRateLimiter(3, 1, 1, $this->clock);
        $limiter->consume('client_a', 3);
        self::assertTrue($limiter->consume('client_b', 3));
    }

    public function test_partial_consume(): void
    {
        $limiter = new TokenBucketRateLimiter(10, 1, 1, $this->clock);
        self::assertTrue($limiter->consume('client_1', 7));
        self::assertTrue($limiter->consume('client_1', 3));
        self::assertFalse($limiter->consume('client_1', 1));
    }
}
