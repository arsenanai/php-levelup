<?php

namespace FintechLiveCoding\Task28;

use PHPUnit\Framework\TestCase;

class Task28Test extends TestCase
{
    private DeadlockRetryHandler $handler;

    protected function setUp(): void
    {
        $this->handler = new DeadlockRetryHandler(maxRetries: 3, baseDelayMs: 10);
    }

    public function test_execute_successful_callable(): void
    {
        $result = $this->handler->execute(function () {
            return 'success';
        });

        self::assertSame('success', $result);
        self::assertSame(0, $this->handler->getRetryCount());
    }

    public function test_retries_on_deadlock(): void
    {
        $attempts = 0;
        $result = $this->handler->execute(function () use (&$attempts) {
            $attempts++;
            if ($attempts < 2) {
                throw new DeadlockException('deadlock', '40001', 'UPDATE wallets SET balance = ...');
            }
            return 'recovered';
        });

        self::assertSame('recovered', $result);
        self::assertSame(2, $attempts);
    }

    public function test_exhausts_retries_and_rethrows(): void
    {
        $this->expectException(DeadlockException::class);

        $this->handler->execute(function () {
            throw new DeadlockException('always deadlock', '40001', 'UPDATE wallets');
        });
    }

    public function test_non_deadlock_exception_not_retried(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->handler->execute(function () {
            throw new \RuntimeException('not a deadlock');
        });
    }

    public function test_get_stats(): void
    {
        try {
            $this->handler->execute(function () {
                throw new DeadlockException('deadlock', '40001', 'UPDATE');
            });
        } catch (DeadlockException) {
        }

        $stats = $this->handler->getStats();
        self::assertArrayHasKey('total_attempts', $stats);
        self::assertArrayHasKey('total_retries', $stats);
        self::assertArrayHasKey('failed', $stats);
        self::assertTrue($stats['failed']);
    }

    public function test_prevents_nested_retries(): void
    {
        $innerAttempts = 0;
        $outerAttempts = 0;
        
        $this->handler->execute(function () use (&$outerAttempts, &$innerAttempts) {
            $outerAttempts++;
            
            // Nested call to the same handler
            $this->handler->execute(function () use (&$innerAttempts) {
                $innerAttempts++;
                if ($innerAttempts < 2) {
                     // This should throw and NOT be retried by the INNER handler
                     throw new DeadlockException('inner deadlock', '40001');
                }
                return 'inner success';
            });
            
            if ($outerAttempts < 2) {
                throw new DeadlockException('outer deadlock', '40001');
            }
            return 'outer success';
        });
        
        // Inner runs twice: once in 1st outer attempt (throws), once in 2nd outer attempt (succeeds)
        self::assertSame(2, $outerAttempts);
        self::assertSame(2, $innerAttempts);
    }
}
