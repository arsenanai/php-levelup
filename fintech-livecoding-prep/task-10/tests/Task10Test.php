<?php

namespace FintechLiveCoding\Task10;

use PHPUnit\Framework\TestCase;

class Task10Test extends TestCase
{
    private WalletTransferService $service;

    protected function setUp(): void
    {
        $this->service = new WalletTransferService();
        // Give some initial balance via reflection since there's no deposit method
        $reflection = new \ReflectionClass($this->service);
        $balancesProperty = $reflection->getProperty('balances');
        $balancesProperty->setAccessible(true);
        $balancesProperty->setValue($this->service, [
            'wallet_a' => 2000,
            'wallet_b' => 0,
            'wallet_c' => 0,
        ]);
    }

    public function test_transfer_credits_recipient(): void
    {
        $this->service->transfer('wallet_a', 'wallet_b', new Money(1000, 'USD'));

        self::assertSame(1000, $this->service->getBalance('wallet_a')->amount);
        self::assertSame(1000, $this->service->getBalance('wallet_b')->amount);
    }

    public function test_insufficient_funds_throws(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Insufficient funds');
        $this->service->transfer('wallet_a', 'wallet_b', new Money(3000, 'USD'));
    }

    public function test_lock_rollback_does_not_release_others_locks(): void
    {
        // Manually lock wallet_b as if another process did it
        $reflection = new \ReflectionClass($this->service);
        $locksProperty = $reflection->getProperty('locks');
        $locksProperty->setAccessible(true);
        $locksProperty->setValue($this->service, ['wallet_b' => true]);

        // Attempt transfer wallet_a -> wallet_b
        // wallet_a is locked first (due to sort), then wallet_b is found locked.
        // It should rollback wallet_a lock but NOT wallet_b lock.
        try {
            $this->service->transfer('wallet_a', 'wallet_b', new Money(100, 'USD'));
        } catch (\RuntimeException $e) {
            self::assertSame('Failed to acquire locks after retries', $e->getMessage());
        }

        $locks = $locksProperty->getValue($this->service);
        self::assertArrayHasKey('wallet_b', $locks, 'wallet_b should still be locked by the "other" process');
        self::assertArrayNotHasKey('wallet_a', $locks, 'wallet_a should have been released by the current process');
    }

    public function test_transfer_same_wallet_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->transfer('wallet_a', 'wallet_a', new Money(100, 'USD'));
    }

    public function test_maintains_total_supply(): void
    {
        $this->service->transfer('wallet_a', 'wallet_b', new Money(500, 'USD'));
        $this->service->transfer('wallet_b', 'wallet_a', new Money(200, 'USD'));

        $totalA = $this->service->getBalance('wallet_a')->amount;
        $totalB = $this->service->getBalance('wallet_b')->amount;
        self::assertSame(2000, $totalA + $totalB);
    }

    public function test_zero_amount_transfer(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->transfer('wallet_a', 'wallet_b', new Money(0, 'USD'));
    }

    public function test_negative_amount_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->transfer('wallet_a', 'wallet_b', new Money(-100, 'USD'));
    }
}
