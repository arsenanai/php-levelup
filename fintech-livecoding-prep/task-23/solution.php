<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task23;

enum DeliveryStatus
{
    case PENDING;
    case DELIVERED;
    case FAILED;
    case RETRYING;
}

class WebhookDelivery
{
    public function __construct(
        public readonly string $id,
        public readonly string $eventType,
        public readonly array $payload,
        public readonly string $merchantUrl,
        public DeliveryStatus $status = DeliveryStatus::PENDING,
        public int $retryCount = 0,
        public ?\DateTimeImmutable $lastAttempt = null,
    ) {}
}

class WebhookDispatcher
{
    private array $deliveries = [];
    private array $stats = ['total' => 0, 'pending' => 0, 'delivered' => 0, 'failed' => 0];
    private string $signingSecret = '';
    private array $idempotencyCache = [];

    public function setSigningSecret(string $secret): void
    {
        $this->signingSecret = $secret;
    }

    public function generateSignature(string $payload): string
    {
        if ($this->signingSecret === '') {
            throw new \RuntimeException('Signing secret not configured');
        }
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $payload, $this->signingSecret);
        return 't=' . $timestamp . ',s=' . $signature;
    }

    public function verifySignature(string $payload, string $signatureHeader): bool
    {
        $parts = explode(',', $signatureHeader);
        $timestamp = null;
        $signature = null;
        foreach ($parts as $part) {
            if (str_starts_with($part, 't=')) {
                $timestamp = (int) substr($part, 2);
            } elseif (str_starts_with($part, 's=')) {
                $signature = substr($part, 2);
            }
        }
        if ($timestamp === null || $signature === null) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $this->signingSecret);
        return hash_equals($expected, $signature);
    }

    public function executeWithIdempotency(string $idempotencyKey, callable $operation): mixed
    {
        if (isset($this->idempotencyCache[$idempotencyKey])) {
            return $this->idempotencyCache[$idempotencyKey];
        }
        $result = $operation();
        $this->idempotencyCache[$idempotencyKey] = $result;
        return $result;
    }

    public function dispatch(string $eventType, array $payload, string $merchantUrl): WebhookDelivery
    {
        $delivery = new WebhookDelivery(
            id: uniqid('wh_', true),
            eventType: $eventType,
            payload: $payload,
            merchantUrl: $merchantUrl,
            status: DeliveryStatus::PENDING,
        );

        $this->deliveries[$delivery->id] = $delivery;
        $this->stats['total']++;
        $this->stats['pending']++;

        return $delivery;
    }

    public function getDeliveryStatus(string $deliveryId): DeliveryStatus
    {
        if (!isset($this->deliveries[$deliveryId])) {
            throw new \RuntimeException('Delivery not found');
        }
        return $this->deliveries[$deliveryId]->status;
    }

    public function retryFailed(string $deliveryId): void
    {
        if (!isset($this->deliveries[$deliveryId])) {
            throw new \RuntimeException('Delivery not found');
        }
        $delivery = $this->deliveries[$deliveryId];
        $this->scheduleRetry($delivery);
    }

    public function getStats(): array
    {
        return $this->stats;
    }

    private function scheduleRetry(WebhookDelivery $delivery): void
    {
        if ($delivery->retryCount >= 5) {
            $delivery->status = DeliveryStatus::FAILED;
            if (in_array($delivery->status, [DeliveryStatus::PENDING, DeliveryStatus::RETRYING], true)) {
                $this->stats['pending']--;
            }
            $this->stats['failed']++;
            return;
        }

        $delays = [10, 30, 90, 270, 810];
        $baseDelay = $delays[min($delivery->retryCount, 4)];

        $jitter = mt_rand(-25, 25) / 100;
        $delay = (int) round($baseDelay * (1 + $jitter));

        if ($delivery->status === DeliveryStatus::PENDING) {
            $this->stats['pending']--;
        }
        $delivery->retryCount++;
        $delivery->status = DeliveryStatus::RETRYING;
    }
}
