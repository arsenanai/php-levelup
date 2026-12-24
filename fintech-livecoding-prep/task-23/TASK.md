# Task 23: Webhook Dispatcher with Exponential Backoff

## Context
Merchants need real-time payment notifications via webhooks. The dispatcher must deliver reliably, retrying on failure with exponential backoff and jitter to avoid thundering herd.

## Problem
Implement a `WebhookDispatcher` that delivers events to merchant endpoints with retry logic.

```php
class WebhookDispatcher {
    public function dispatch(string $eventType, array $payload, string $merchantUrl): WebhookDelivery;
    public function getDeliveryStatus(string $deliveryId): DeliveryStatus;
    public function retryFailed(string $deliveryId): void;
    public function getStats(): array;
}

enum DeliveryStatus {
    case PENDING;
    case DELIVERED;
    case FAILED;
    case RETRYING;
}
```

- `dispatch()` attempts delivery immediately. On non-2xx response, schedules retries:
  - Retry 1: 10 seconds
  - Retry 2: 30 seconds
  - Retry 3: 90 seconds
  - Retry 4: 270 seconds
  - Max 5 retries, then mark FAILED.
- Use exponential backoff with jitter (random ±25%).
- `retryFailed()` manually triggers retry for a failed delivery.

## Constraints
- Must handle thousands of webhooks per minute.
- Delivery attempts must be logged with timestamps and HTTP response codes.
- Assume an async queue mechanism exists — implement the scheduling logic.

## Bonus
- Implement webhook signature generation (HMAC-SHA256).
- Add a dead-letter queue after max retries.
- Support idempotency keys in webhook payloads.

## Evaluation Criteria
- Correct exponential backoff calculation
- Jitter implementation
- Retry state machine
- Observability (stats, logging)
