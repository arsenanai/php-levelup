<?php

namespace FintechLiveCoding\Task23;

use PHPUnit\Framework\TestCase;

class Task23Test extends TestCase
{
    private WebhookDispatcher $dispatcher;

    protected function setUp(): void
    {
        $this->dispatcher = new WebhookDispatcher();
    }

    public function test_initial_delivery_is_pending(): void
    {
        $delivery = $this->dispatcher->dispatch('payment.succeeded', ['id' => 'pay_1'], 'https://example.com/webhook');
        self::assertSame(DeliveryStatus::PENDING, $this->dispatcher->getDeliveryStatus($delivery->id));
    }

    public function test_get_stats_returns_counts(): void
    {
        $this->dispatcher->dispatch('payment.succeeded', ['id' => 'pay_1'], 'https://example.com/webhook');
        $stats = $this->dispatcher->getStats();

        self::assertArrayHasKey('total', $stats);
        self::assertArrayHasKey('pending', $stats);
        self::assertArrayHasKey('delivered', $stats);
        self::assertArrayHasKey('failed', $stats);
    }

    public function test_retry_failed_reschedules(): void
    {
        $delivery = $this->dispatcher->dispatch('payment.failed', ['id' => 'pay_2'], 'https://example.com/err');
        $this->dispatcher->retryFailed($delivery->id);

        $status = $this->dispatcher->getDeliveryStatus($delivery->id);
        self::assertNotSame(DeliveryStatus::FAILED, $status);
    }

    public function test_max_retries_eventually_fails(): void
    {
        $delivery = $this->dispatcher->dispatch('payment.succeeded', ['id' => 'pay_3'], 'https://example.com/alwaysfail');

        for ($i = 0; $i < 5; $i++) {
            $this->dispatcher->retryFailed($delivery->id);
        }

        $this->dispatcher->retryFailed($delivery->id);

        $status = $this->dispatcher->getDeliveryStatus($delivery->id);
        self::assertSame(DeliveryStatus::FAILED, $status);
    }

    public function test_get_delivery_status_returns_status(): void
    {
        $delivery = $this->dispatcher->dispatch('payment.succeeded', ['id' => 'pay_1'], 'https://example.com/webhook');
        $status = $this->dispatcher->getDeliveryStatus($delivery->id);

        self::assertInstanceOf(DeliveryStatus::class, $status);
    }

    public function test_unknown_delivery_throws(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->dispatcher->getDeliveryStatus('nonexistent');
    }
}
