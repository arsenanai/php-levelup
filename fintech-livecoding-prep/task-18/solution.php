<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task18;

enum PaymentStatus
{
    case REQUIRES_PAYMENT_METHOD;
    case REQUIRES_CONFIRMATION;
    case REQUIRES_ACTION;
    case PROCESSING;
    case SUCCEEDED;
    case FAILED;
    case CANCELED;
    case REFUNDED;
    case PARTIALLY_REFUNDED;

    public function transitions(): array
    {
        return match ($this) {
            self::REQUIRES_PAYMENT_METHOD => [self::REQUIRES_CONFIRMATION, self::CANCELED],
            self::REQUIRES_CONFIRMATION => [self::REQUIRES_ACTION, self::PROCESSING, self::FAILED, self::CANCELED],
            self::REQUIRES_ACTION => [self::PROCESSING, self::FAILED],
            self::PROCESSING => [self::SUCCEEDED, self::FAILED],
            self::SUCCEEDED => [self::REFUNDED, self::PARTIALLY_REFUNDED],
            self::FAILED => [],
            self::CANCELED => [],
            self::REFUNDED => [],
            self::PARTIALLY_REFUNDED => [self::REFUNDED, self::PARTIALLY_REFUNDED],
        };
    }
}

class InvalidTransitionException extends \RuntimeException {}

class PaymentTransition
{
    public function __construct(
        public readonly PaymentStatus $from,
        public readonly PaymentStatus $to,
        public readonly \DateTimeImmutable $timestamp,
        public readonly array $context = []
    ) {}

    public static function __set_state(array $properties): self
    {
        return new self(
            $properties['from'],
            $properties['to'],
            $properties['timestamp'],
            $properties['context']
        );
    }
}

class PaymentStateMachine
{
    private array $payments = [];
    private array $versions = [];
    private array $history = [];

    public function transition(string $paymentId, PaymentStatus $newStatus, array $context = [], ?int $expectedVersion = null): void
    {
        $current = $this->payments[$paymentId] ?? PaymentStatus::REQUIRES_PAYMENT_METHOD;
        $currentVersion = $this->versions[$paymentId] ?? 0;

        if ($expectedVersion !== null && $currentVersion !== $expectedVersion) {
            throw new \RuntimeException("Concurrency conflict for payment $paymentId");
        }

        if ($current === $newStatus) {
            return;
        }

        $valid = $current->transitions();
        if (!in_array($newStatus, $valid, true)) {
            throw new InvalidTransitionException(
                "Cannot transition from {$current->name} to {$newStatus->name}"
            );
        }

        $this->payments[$paymentId] = $newStatus;
        $this->versions[$paymentId] = $currentVersion + 1;
        $this->history[$paymentId][] = new PaymentTransition(
            $current,
            $newStatus,
            new \DateTimeImmutable(),
            $context
        );
    }

    public function getValidTransitions(string $paymentId): array
    {
        $current = $this->payments[$paymentId] ?? PaymentStatus::REQUIRES_PAYMENT_METHOD;
        return $current->transitions();
    }

    public function getStatus(string $paymentId): PaymentStatus
    {
        return $this->payments[$paymentId] ?? PaymentStatus::REQUIRES_PAYMENT_METHOD;
    }

    public function getVersion(string $paymentId): int
    {
        return $this->versions[$paymentId] ?? 0;
    }

    public function canTransition(string $paymentId, PaymentStatus $newStatus): bool
    {
        $current = $this->payments[$paymentId] ?? PaymentStatus::REQUIRES_PAYMENT_METHOD;
        return in_array($newStatus, $current->transitions(), true);
    }

    public function getHistory(string $paymentId): array
    {
        return $this->history[$paymentId] ?? [];
    }
}
