<?php

namespace FintechLiveCoding\Task29;

use PHPUnit\Framework\TestCase;

class Task29Test extends TestCase
{
    private IdempotencyMiddleware $middleware;

    protected function setUp(): void
    {
        $this->middleware = new IdempotencyMiddleware(ttlHours: 24);
    }

    public function test_first_execution_returns_result(): void
    {
        $result = $this->middleware->execute('key_1', ['foo' => 'bar'], function () {
            return ['status' => 200, 'body' => ['id' => 'pay_1']];
        });

        self::assertSame(200, $result['status']);
        self::assertSame('pay_1', $result['body']['id']);
    }

    public function test_duplicate_key_returns_cached_result(): void
    {
        $this->middleware->execute('key_1', ['foo' => 'bar'], function () {
            return ['status' => 200, 'body' => ['id' => 'pay_1']];
        });

        $counter = 0;
        $result = $this->middleware->execute('key_1', ['foo' => 'bar'], function () use (&$counter) {
            $counter++;
            return ['status' => 200, 'body' => ['id' => 'pay_2']];
        });

        self::assertSame(0, $counter);
        self::assertSame('pay_1', $result['body']['id']);
    }

    public function test_different_keys_are_independent(): void
    {
        $r1 = $this->middleware->execute('key_a', ['id' => 'a'], function () {
            return ['status' => 200, 'body' => ['id' => 'a']];
        });

        $r2 = $this->middleware->execute('key_b', ['id' => 'b'], function () {
            return ['status' => 200, 'body' => ['id' => 'b']];
        });

        self::assertSame('a', $r1['body']['id']);
        self::assertSame('b', $r2['body']['id']);
    }

    public function test_get_cached_response(): void
    {
        $this->middleware->execute('key_1', ['foo' => 'bar'], function () {
            return ['status' => 200, 'body' => ['id' => 'pay_1']];
        });

        $cached = $this->middleware->getCachedResponse('key_1');
        self::assertNotNull($cached);
        self::assertSame('pay_1', $cached['body']['id']);
    }

    public function test_unknown_key_returns_null(): void
    {
        self::assertNull($this->middleware->getCachedResponse('unknown'));
    }

    public function test_prune_expired_returns_count(): void
    {
        $shortMiddleware = new IdempotencyMiddleware(ttlHours: 0);
        $shortMiddleware->execute('key_expired', ['foo' => 'bar'], function () {
            return ['status' => 200];
        });

        $pruned = $shortMiddleware->pruneExpired();
        self::assertSame(0, $pruned);
    }

    public function test_throws_on_key_collision(): void
    {
        $this->middleware->execute('key_1', ['amount' => 100], function () {
            return ['status' => 200, 'body' => ['id' => 'pay_1']];
        });

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Idempotency key collision');
        
        // Same key, different request body
        $this->middleware->execute('key_1', ['amount' => 200], function () {
            return ['status' => 200, 'body' => ['id' => 'pay_2']];
        });
    }
}
