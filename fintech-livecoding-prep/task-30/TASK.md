# Task 30: Webhook Signature Verifier

## Context
Webhooks carry sensitive financial data. Merchants must verify that incoming webhooks genuinely came from the payment processor by validating HMAC signatures. This is how Stripe, Adyen, and PayPal secure their webhooks.

## Problem
Implement a `WebhookSignatureVerifier` that generates and validates HMAC-SHA256 signatures with timestamp drift protection.

```php
class WebhookSignatureVerifier {
    public function __construct(
        private string $secret,
        private int $maxTimestampDriftSec = 300,
    );

    public function sign(string $payload, ?\DateTimeImmutable $timestamp = null): string;
    public function verify(string $payload, string $signature): bool;
    public function parseSignatureHeader(string $header): array;
    public function generateSignatureHeader(string $payload): string;
}
```

- `sign()` returns a signature string. Format: `t=<timestamp>,s=<hex_signature>`.
  - Signature = `hash_hmac('sha256', "$timestamp.$payload", $secret)`.
- `verify()` parses the signature header, checks timestamp drift (reject if >300s from now), and validates the HMAC.
- `parseSignatureHeader()` extracts `timestamp` and `signature` from header string.
- `generateSignatureHeader()` produces the full header value.

## Constraints
- Must use `hash_hmac()` with SHA-256.
- Timestamp check prevents replay attacks.
- Constant-time comparison for HMAC (timing attack prevention).

## Bonus
- Support multiple signatures per header (for key rotation).
- Implement a re-signing endpoint that rotates the webhook secret.

## Evaluation Criteria
- Correct HMAC generation and verification
- Timestamp drift protection
- Constant-time comparison
- Header format parsing
