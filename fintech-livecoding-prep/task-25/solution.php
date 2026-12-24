<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task25;

enum CircuitState
{
    case CLOSED;
    case OPEN;
    case HALF_OPEN;
}

class CircuitOpenException extends \RuntimeException {}

class CircuitBreaker
{
    private int $failureThreshold;
    private int $timeoutMs;
    private int $halfOpenMaxRequests;
    private CircuitState $state = CircuitState::CLOSED;
    private int $failureCount = 0;
    private int $successCount = 0;
    private ?float $lastFailureTime = null;
    private int $halfOpenRequests = 0;

    public function __construct(
        int $failureThreshold = 5,
        int $timeoutMs = 30000,
        int $halfOpenMaxRequests = 3,
    ) {
        $this->failureThreshold = $failureThreshold;
        $this->timeoutMs = $timeoutMs;
        $this->halfOpenMaxRequests = $halfOpenMaxRequests;
    }

    public function call(callable $apiCall): mixed
    {
        $this->checkStateTransition();

        if ($this->state === CircuitState::OPEN) {
            throw new CircuitOpenException('Circuit breaker is OPEN');
        }

        if ($this->state === CircuitState::HALF_OPEN && $this->halfOpenRequests >= $this->halfOpenMaxRequests) {
            throw new CircuitOpenException('Half-open max requests reached');
        }

        if ($this->state === CircuitState::HALF_OPEN) {
            $this->halfOpenRequests++;
        }

        try {
            $result = $apiCall();
            $this->onSuccess();
            return $result;
        } catch (\Throwable $e) {
            $this->onFailure();
            throw $e;
        }
    }

    public function getState(): CircuitState
    {
        $this->checkStateTransition();
        return $this->state;
    }

    public function reset(): void
    {
        $this->state = CircuitState::CLOSED;
        $this->failureCount = 0;
        $this->successCount = 0;
        $this->lastFailureTime = null;
        $this->halfOpenRequests = 0;
    }

    public function __invoke(callable $apiCall): mixed
    {
        return $this->call($apiCall);
    }

    private function onSuccess(): void
    {
        if ($this->state === CircuitState::HALF_OPEN) {
            $this->state = CircuitState::CLOSED;
            $this->failureCount = 0;
            $this->halfOpenRequests = 0;
        }
        $this->successCount++;
    }

    private function onFailure(): void
    {
        $this->failureCount++;
        $this->lastFailureTime = microtime(true) * 1000;

        if ($this->state === CircuitState::HALF_OPEN) {
            $this->state = CircuitState::OPEN;
            $this->lastFailureTime = microtime(true) * 1000;
            $this->halfOpenRequests = 0;
        } elseif ($this->failureCount >= $this->failureThreshold) {
            $this->state = CircuitState::OPEN;
            $this->lastFailureTime = microtime(true) * 1000;
        }
    }

    private function checkStateTransition(): void
    {
        if ($this->state === CircuitState::OPEN && $this->lastFailureTime !== null) {
            $elapsed = (microtime(true) * 1000) - $this->lastFailureTime;
            if ($elapsed >= $this->timeoutMs) {
                $this->state = CircuitState::HALF_OPEN;
                $this->halfOpenRequests = 0;
            }
        }
    }
}
