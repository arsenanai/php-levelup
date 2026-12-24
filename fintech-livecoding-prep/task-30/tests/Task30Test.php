<?php

namespace FintechLiveCoding\Task30;

use PHPUnit\Framework\TestCase;

class Task30Test extends TestCase
{
    private WebhookSignatureVerifier $verifier;

    protected function setUp(): void
    {
        $this->verifier = new WebhookSignatureVerifier('whsec_test_secret');
    }

    public function test_sign_generates_valid_header(): void
    {
        $header = $this->verifier->sign('{"event":"payment.succeeded"}');
        self::assertStringStartsWith('t=', $header);
        self::assertStringContainsString(',s=', $header);
    }

    public function test_verify_valid_signature(): void
    {
        $payload = '{"event":"payment.succeeded","id":"pay_123"}';
        $header = $this->verifier->sign($payload);

        self::assertTrue($this->verifier->verify($payload, $header));
    }

    public function test_rejects_tampered_payload(): void
    {
        $payload = '{"event":"payment.succeeded"}';
        $header = $this->verifier->sign($payload);

        self::assertFalse($this->verifier->verify('{"event":"payment.failed"}', $header));
    }

    public function test_rejects_expired_timestamp(): void
    {
        $payload = '{"event":"payment.succeeded"}';
        $oldTimestamp = (new \DateTimeImmutable())->modify('-600 seconds');
        $header = $this->verifier->sign($payload, $oldTimestamp);

        self::assertFalse($this->verifier->verify($payload, $header));
    }

    public function test_parse_signature_header(): void
    {
        $payload = '{"event":"payment.succeeded"}';
        $header = $this->verifier->sign($payload);

        $parsed = $this->verifier->parseSignatureHeader($header);
        self::assertIsArray($parsed);
        self::assertArrayHasKey('timestamp', $parsed[0]);
        self::assertArrayHasKey('signature', $parsed[0]);
    }

    public function test_generate_signature_header_roundtrip(): void
    {
        $payload = '{"event":"payment.succeeded"}';
        $header = $this->verifier->generateSignatureHeader($payload);

        self::assertTrue($this->verifier->verify($payload, $header));
    }

    public function test_different_secrets_produce_different_signatures(): void
    {
        $v1 = new WebhookSignatureVerifier('secret_1');
        $v2 = new WebhookSignatureVerifier('secret_2');

        $payload = '{"event":"payment.succeeded"}';
        $h1 = $v1->sign($payload);
        $h2 = $v2->sign($payload);

        self::assertNotSame($h1, $h2);
        self::assertTrue($v1->verify($payload, $h1));
        self::assertFalse($v1->verify($payload, $h2));
    }

    public function test_supports_multiple_signatures(): void
    {
        $payload = '{"event":"payment.succeeded"}';
        $h1 = $this->verifier->sign($payload);
        // Valid signature for same payload but at different time
        $h2 = $this->verifier->sign($payload, new \DateTimeImmutable());

        $header = "{$h1},{$h2}";

        self::assertTrue($this->verifier->verify($payload, $header));
    }
}
