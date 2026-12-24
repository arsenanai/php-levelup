<?php

namespace FintechLiveCoding\Task25;

use PHPUnit\Framework\TestCase;

class Task25Test extends TestCase
{
    private CircuitBreaker $cb;

    protected function setUp(): void
    {
        $this->cb = new CircuitBreaker(failureThreshold: 3, timeoutMs: 100, halfOpenMaxRequests: 2);
    }

    public function test_closed_state_passes_calls(): void
    {
        $result = $this->cb->call(function () {
            return 'ok';
        });

        self::assertSame('ok', $result);
        self::assertSame(CircuitState::CLOSED, $this->cb->getState());
    }

    public function test_opens_after_threshold_failures(): void
    {
        for ($i = 0; $i < 3; $i++) {
            try {
                $this->cb->call(function () {
                    throw new \RuntimeException('fail');
                });
            } catch (\RuntimeException) {
            }
        }

        self::assertSame(CircuitState::OPEN, $this->cb->getState());
    }

    public function test_open_state_fails_fast(): void
    {
        for ($i = 0; $i < 3; $i++) {
            try {
                $this->cb->call(function () {
                    throw new \RuntimeException('fail');
                });
            } catch (\RuntimeException) {
            }
        }

        $this->expectException(CircuitOpenException::class);
        $this->cb->call(function () {
            return 'should not reach';
        });
    }

    public function test_transitions_to_half_open_after_timeout(): void
    {
        for ($i = 0; $i < 3; $i++) {
            try {
                $this->cb->call(function () {
                    throw new \RuntimeException('fail');
                });
            } catch (\RuntimeException) {
            }
        }

        usleep(150_000);

        self::assertSame(CircuitState::HALF_OPEN, $this->cb->getState());
    }

    public function test_half_open_success_closes(): void
    {
        for ($i = 0; $i < 3; $i++) {
            try {
                $this->cb->call(function () {
                    throw new \RuntimeException('fail');
                });
            } catch (\RuntimeException) {
            }
        }

        usleep(150_000);

        $this->cb->call(function () {
            return 'recovered';
        });

        self::assertSame(CircuitState::CLOSED, $this->cb->getState());
    }

    public function test_reset_clears_state(): void
    {
        for ($i = 0; $i < 3; $i++) {
            try {
                $this->cb->call(function () {
                    throw new \RuntimeException('fail');
                });
            } catch (\RuntimeException) {
            }
        }

        $this->cb->reset();
        self::assertSame(CircuitState::CLOSED, $this->cb->getState());
    }

    // ─── PHP Language: __invoke ────────────────────────────────────────

    public function test_circuit_breaker_is_invocable(): void
    {
        $cb = new CircuitBreaker(failureThreshold: 3, timeoutMs: 100, halfOpenMaxRequests: 2);
        $result = $cb(function () {
            return 'invoked';
        });

        self::assertSame('invoked', $result);
    }

    public function test_invoke_opens_after_threshold(): void
    {
        $cb = new CircuitBreaker(failureThreshold: 2, timeoutMs: 100, halfOpenMaxRequests: 1);

        for ($i = 0; $i < 2; $i++) {
            try {
                $cb(function () {
                    throw new \RuntimeException('fail');
                });
            } catch (\RuntimeException) {
            }
        }

        $this->expectException(CircuitOpenException::class);
        $cb(function () {
            return 'should not reach';
        });
    }
}
