<?php

namespace FintechLiveCoding\Task12;

use PHPUnit\Framework\TestCase;

class Task12Test extends TestCase
{
    public function test_acquires_within_limit(): void
    {
        $limiter = new ConcurrentRequestLimiter(3);
        self::assertTrue($limiter->acquire(1.0));
        self::assertTrue($limiter->acquire(1.0));
        self::assertTrue($limiter->acquire(1.0));
    }

    public function test_blocks_when_at_capacity(): void
    {
        $limiter = new ConcurrentRequestLimiter(2);
        $limiter->acquire(1.0);
        $limiter->acquire(1.0);

        self::assertFalse($limiter->acquire(0.1));
    }

    public function test_release_frees_slot(): void
    {
        $limiter = new ConcurrentRequestLimiter(1);
        $limiter->acquire(1.0);
        $limiter->release();
        self::assertTrue($limiter->acquire(1.0));
    }

    public function test_execute_runs_callback(): void
    {
        $limiter = new ConcurrentRequestLimiter(1);
        $result = $limiter->execute(function () {
            return 'done';
        });
        self::assertSame('done', $result);
    }

    public function test_execute_releases_on_exception(): void
    {
        $limiter = new ConcurrentRequestLimiter(1);
        try {
            $limiter->execute(function () {
                throw new \RuntimeException('fail');
            });
        } catch (\RuntimeException) {
        }
        self::assertTrue($limiter->acquire(1.0));
    }

    public function test_timeout_returns_false(): void
    {
        $limiter = new ConcurrentRequestLimiter(1);
        $limiter->acquire(1.0);

        $start = microtime(true);
        $result = $limiter->acquire(0.3);
        $elapsed = microtime(true) - $start;

        self::assertFalse($result);
        self::assertGreaterThan(0.25, $elapsed);
        self::assertLessThan(0.5, $elapsed);
    }

    public function test_release_on_unacquired_does_not_corrupt(): void
    {
        $limiter = new ConcurrentRequestLimiter(1);
        $limiter->acquire(1.0);
        $limiter->release();
        $limiter->release();
        self::assertTrue($limiter->acquire(1.0));
    }

    public function test_execute_fails_when_at_capacity(): void
    {
        $limiter = new ConcurrentRequestLimiter(1);
        $limiter->acquire(1.0);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Could not acquire concurrency slot');
        
        $limiter->execute(function () {
             return 'should not run';
        });
    }
}
