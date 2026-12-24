<?php

namespace FintechLiveCoding\Task01;

use PHPUnit\Framework\TestCase;

class Task01Test extends TestCase
{
    private TransactionVelocityChecker $checker;

    protected function setUp(): void
    {
        $this->checker = new TransactionVelocityChecker();
    }

    public function test_allows_first_transaction(): void
    {
        $now = new \DateTimeImmutable('2026-06-13 10:00:00');
        $this->checker->recordTransaction('merchant_1', $now);
        self::assertTrue($this->checker->isAllowed('merchant_1', 5, $now));
    }

    public function test_blocks_when_exceeding_limit(): void
    {
        $now = new \DateTimeImmutable('2026-06-13 10:00:00');
        $this->checker->recordTransaction('merchant_1', $now);
        $this->checker->recordTransaction('merchant_1', $now->modify('+1 second'));
        $this->checker->recordTransaction('merchant_1', $now->modify('+2 seconds'));
        $this->checker->recordTransaction('merchant_1', $now->modify('+3 seconds'));
        $this->checker->recordTransaction('merchant_1', $now->modify('+4 seconds'));

        self::assertFalse($this->checker->isAllowed('merchant_1', 5, $now->modify('+5 seconds')));
    }

    public function test_allows_at_boundary(): void
    {
        $now = new \DateTimeImmutable('2026-06-13 10:00:00');
        $this->checker->recordTransaction('merchant_1', $now);
        $this->checker->recordTransaction('merchant_1', $now->modify('+1 second'));
        self::assertTrue($this->checker->isAllowed('merchant_1', 3, $now->modify('+2 seconds')));
    }

    public function test_expired_transactions_are_pruned(): void
    {
        $now = new \DateTimeImmutable('2026-06-13 10:00:00');
        $this->checker->recordTransaction('merchant_1', $now);
        $this->checker->recordTransaction('merchant_1', $now);
        $this->checker->recordTransaction('merchant_1', $now);

        $later = $now->modify('+120 seconds');
        self::assertTrue($this->checker->isAllowed('merchant_1', 5, $later));
    }

    public function test_merchants_are_isolated(): void
    {
        $now = new \DateTimeImmutable('2026-06-13 10:00:00');
        $this->checker->recordTransaction('merchant_a', $now);
        $this->checker->recordTransaction('merchant_a', $now);
        $this->checker->recordTransaction('merchant_b', $now);

        self::assertFalse($this->checker->isAllowed('merchant_a', 2, $now));
        self::assertTrue($this->checker->isAllowed('merchant_b', 2, $now));
    }

    public function test_empty_merchant_is_allowed(): void
    {
        $now = new \DateTimeImmutable('2026-06-13 10:00:00');
        self::assertTrue($this->checker->isAllowed('new_merchant', 10, $now));
    }

    public function test_zero_max_blocks_always(): void
    {
        $now = new \DateTimeImmutable('2026-06-13 10:00:00');
        self::assertFalse($this->checker->isAllowed('merchant_x', 0, $now));
    }

    public function test_subsecond_timestamps(): void
    {
        $t0 = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s.u', '2026-06-13 10:00:00.000000');
        $t1 = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s.u', '2026-06-13 10:00:00.500000');
        $t2 = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s.u', '2026-06-13 10:00:00.600000');
        $this->checker->recordTransaction('merchant_1', $t0);
        $this->checker->recordTransaction('merchant_1', $t1);

        self::assertFalse($this->checker->isAllowed('merchant_1', 2, $t2));
        self::assertTrue($this->checker->isAllowed('merchant_1', 3, $t2));
    }

    public function test_window_slides_and_entries_are_pruned(): void
    {
        $base = new \DateTimeImmutable('2026-06-13 10:00:00');

        for ($i = 0; $i < 5; $i++) {
            $this->checker->recordTransaction('merchant_1', $base->modify("+{$i} seconds"));
        }

        self::assertFalse($this->checker->isAllowed('merchant_1', 5, $base->modify('+5 seconds')));

        self::assertTrue($this->checker->isAllowed('merchant_1', 5, $base->modify('+61 seconds')));

        self::assertTrue($this->checker->isAllowed('merchant_1', 5, $base->modify('+62 seconds')));
    }

    public function test_10k_merchants_each_allowed(): void
    {
        $base = new \DateTimeImmutable('2026-06-13 10:00:00');
        $merchantCount = 10_000;

        for ($i = 0; $i < $merchantCount; $i++) {
            $this->checker->recordTransaction("merchant_{$i}", $base);
        }

        for ($i = 0; $i < $merchantCount; $i++) {
            self::assertTrue($this->checker->isAllowed("merchant_{$i}", 2, $base));
        }
    }

    public function test_100k_transactions_single_merchant(): void
    {
        $base = new \DateTimeImmutable('2026-06-13 10:00:00');
        $txCount = 100_000;

        for ($i = 0; $i < $txCount; $i++) {
            $ts = $base->modify('+' . ($i % 60) . ' seconds');
            $this->checker->recordTransaction('merchant_1', $ts);
        }

        self::assertFalse($this->checker->isAllowed('merchant_1', $txCount, $base->modify('+60 seconds')));

        self::assertTrue($this->checker->isAllowed('merchant_1', $txCount, $base->modify('+120 seconds')));
    }

    public function test_pruning_bounds_memory_under_sequential_load(): void
    {
        $base = new \DateTimeImmutable('2026-06-13 10:00:00');
        $maxWindow = 60;

        for ($i = 0; $i < 10_000; $i++) {
            $now = $base->modify("+{$i} seconds");
            $this->checker->recordTransaction('merchant_1', $now);
            $this->checker->isAllowed('merchant_1', $maxWindow, $now);
        }

        $ref = new \ReflectionClass($this->checker);
        $prop = $ref->getProperty('storage');
        $prop->setAccessible(true);
        $storage = $prop->getValue($this->checker);

        $remaining = $storage['merchant_1']->count();
        self::assertLessThanOrEqual($maxWindow + 1, $remaining);
    }

    public function test_record_transaction_alone_bounds_memory(): void
    {
        $base = new \DateTimeImmutable('2026-06-13 10:00:00');

        for ($i = 0; $i < 10_000; $i++) {
            $ts = $base->modify("+{$i} seconds");
            $this->checker->recordTransaction('merchant_1', $ts);
        }

        $ref = new \ReflectionClass($this->checker);
        $prop = $ref->getProperty('storage');
        $prop->setAccessible(true);
        $storage = $prop->getValue($this->checker);

        $remaining = $storage['merchant_1']->count();
        self::assertLessThanOrEqual(61, $remaining);
    }

    public function test_amortized_constant_time(): void
    {
        $base = new \DateTimeImmutable('2026-06-13 10:00:00');

        $warmup = 1_000;
        for ($i = 0; $i < $warmup; $i++) {
            $ts = $base->modify("+{$i} seconds");
            $this->checker->recordTransaction('merchant_1', $ts);
            $this->checker->isAllowed('merchant_1', 100, $ts);
        }

        $batchSize = 10_000;
        $start = hrtime(true);
        for ($i = 0; $i < $batchSize; $i++) {
            $ts = $base->modify("+{$i} seconds");
            $this->checker->recordTransaction('merchant_2', $ts);
            $this->checker->isAllowed('merchant_2', 100, $ts);
        }
        $elapsed = (hrtime(true) - $start) / 1e9;

        self::assertLessThan(2.0, $elapsed, "10k ops took {$elapsed}s, expected < 2s");
    }

    public function test_storage_cleanup_on_empty_queue(): void {
        $checker = new TransactionVelocityChecker();
        $merchant = 'm1';
        $now = new \DateTimeImmutable('2026-06-01 10:00:00');

        $checker->recordTransaction($merchant, $now);
        
        // 61 seconds later
        $later = $now->modify('+61 seconds');
        $checker->isAllowed($merchant, 10, $later);

        $reflection = new \ReflectionClass($checker);
        $storageProp = $reflection->getProperty('storage');
        $storageProp->setAccessible(true);
        $storage = $storageProp->getValue($checker);

        self::assertArrayNotHasKey($merchant, $storage, 'Merchant should be removed from storage when queue is empty');
    }
}
