<?php

namespace FintechLiveCoding\Task07;

use PHPUnit\Framework\TestCase;

class Task07Test extends TestCase
{
    private ReconciliationMerger $merger;

    protected function setUp(): void
    {
        $this->merger = new ReconciliationMerger();
    }

    public function test_single_interval(): void
    {
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 10:00:00'),
            new \DateTimeImmutable('2026-06-13 11:00:00'),
            'stripe'
        );

        $merged = $this->merger->getMergedIntervals();
        self::assertCount(1, $merged);
    }

    public function test_merges_overlapping_intervals(): void
    {
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 10:00:00'),
            new \DateTimeImmutable('2026-06-13 12:00:00'),
            'stripe'
        );
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 11:00:00'),
            new \DateTimeImmutable('2026-06-13 13:00:00'),
            'adyen'
        );

        $merged = $this->merger->getMergedIntervals();
        self::assertCount(1, $merged);
        self::assertSame('10:00', $merged[0]['start']->format('H:i'));
        self::assertSame('13:00', $merged[0]['end']->format('H:i'));
    }

    public function test_merges_adjacent_intervals(): void
    {
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 10:00:00'),
            new \DateTimeImmutable('2026-06-13 10:30:00'),
            'stripe'
        );
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 10:30:00'),
            new \DateTimeImmutable('2026-06-13 11:00:00'),
            'adyen'
        );

        $merged = $this->merger->getMergedIntervals();
        self::assertCount(1, $merged);
    }

    public function test_disjoint_intervals(): void
    {
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 10:00:00'),
            new \DateTimeImmutable('2026-06-13 11:00:00'),
            'stripe'
        );
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 14:00:00'),
            new \DateTimeImmutable('2026-06-13 15:00:00'),
            'adyen'
        );

        self::assertCount(2, $this->merger->getMergedIntervals());
    }

    public function test_covered_time(): void
    {
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 10:00:00'),
            new \DateTimeImmutable('2026-06-13 12:00:00'),
            'stripe'
        );

        $covered = $this->merger->getCoveredTime();
        self::assertSame(7200, $covered->h * 3600 + $covered->i * 60 + $covered->s);
    }

    public function test_covered_time_with_overlap(): void
    {
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 10:00:00'),
            new \DateTimeImmutable('2026-06-13 12:00:00'),
            'stripe'
        );
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 11:00:00'),
            new \DateTimeImmutable('2026-06-13 14:00:00'),
            'adyen'
        );

        $covered = $this->merger->getCoveredTime();
        self::assertSame(4 * 3600, $covered->h * 3600 + $covered->i * 60 + $covered->s);
    }

    public function test_midnight_span(): void
    {
        $this->merger->addInterval(
            new \DateTimeImmutable('2026-06-13 23:00:00'),
            new \DateTimeImmutable('2026-06-14 01:00:00'),
            'stripe'
        );

        self::assertCount(1, $this->merger->getMergedIntervals());
    }

    public function test_empty_returns_empty(): void
    {
        self::assertEmpty($this->merger->getMergedIntervals());
    }
}
