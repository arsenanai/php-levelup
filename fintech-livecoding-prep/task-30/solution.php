<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task30;

class WebhookSignatureVerifier
{
    private string $secret;
    private int $maxTimestampDriftSec;

    public function __construct(
        string $secret,
        int $maxTimestampDriftSec = 300,
    ) {
        $this->secret = $secret;
        $this->maxTimestampDriftSec = $maxTimestampDriftSec;
    }

    public function sign(string $payload, ?\DateTimeImmutable $timestamp = null): string
    {
        $ts = $timestamp ?? new \DateTimeImmutable();
        $timestampMs = (int) $ts->format('Uv');
        $signature = hash_hmac('sha256', "{$timestampMs}.{$payload}", $this->secret);
        return "t={$timestampMs},s={$signature}";
    }

    public function verify(string $payload, string $signatureHeader): bool
    {
        $signatures = $this->parseSignatureHeader($signatureHeader);
        if ($signatures === null) {
            return false;
        }

        foreach ($signatures as $parsed) {
            if (!isset($parsed['timestamp'], $parsed['signature'])) {
                continue;
            }

            $timestampMs = (int) $parsed['timestamp'];
            $nowMs = (int) (new \DateTimeImmutable())->format('Uv');
            $driftMs = abs($nowMs - $timestampMs);

            if ($driftMs <= $this->maxTimestampDriftSec * 1000) {
                $expected = hash_hmac('sha256', "{$timestampMs}.{$payload}", $this->secret);
                if (hash_equals($expected, $parsed['signature'])) {
                    return true;
                }
            }
        }

        return false;
    }

    public function parseSignatureHeader(string $header): ?array
    {
        $results = [];
        $parts = explode(',', $header);
        
        $current = [];
        foreach ($parts as $part) {
            if (str_starts_with($part, 't=')) {
                if (isset($current['timestamp'])) {
                    $results[] = $current;
                    $current = [];
                }
                $current['timestamp'] = substr($part, 2);
            } elseif (str_starts_with($part, 's=')) {
                $current['signature'] = substr($part, 2);
            }
        }
        if (!empty($current)) {
            $results[] = $current;
        }

        return empty($results) ? null : $results;
    }

    public function generateSignatureHeader(string $payload): string
    {
        return $this->sign($payload);
    }
}
