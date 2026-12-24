<?php

namespace FintechLiveCoding\Task05;

use PHPUnit\Framework\TestCase;

class Task05Test extends TestCase
{
    private FeeIntervalTree $tree;

    protected function setUp(): void
    {
        $this->tree = new FeeIntervalTree();
        $this->tree->addTier(0, 1000, 2.5);
        $this->tree->addTier(1000, 10000, 1.5);
        $this->tree->addTier(10000, 100000, 1.0);
    }

    public function test_returns_fee_for_amount_in_tier(): void
    {
        self::assertSame(2.5, $this->tree->getApplicableFee(500));
    }

    public function test_returns_fee_for_upper_tier(): void
    {
        self::assertSame(1.5, $this->tree->getApplicableFee(5000));
        self::assertSame(1.0, $this->tree->getApplicableFee(50000));
    }

    public function test_returns_null_when_no_tier_matches(): void
    {
        self::assertNull($this->tree->getApplicableFee(200000));
    }

    public function test_lower_bound_inclusive(): void
    {
        self::assertSame(2.5, $this->tree->getApplicableFee(0));
    }

    public function test_upper_bound_exclusive(): void
    {
        self::assertSame(2.5, $this->tree->getApplicableFee(999));
        self::assertSame(1.5, $this->tree->getApplicableFee(1000));
    }

    public function test_overlapping_tiers_returns_highest_fee(): void
    {
        $this->tree->addTier(500, 2000, 5.0);
        self::assertSame(5.0, $this->tree->getApplicableFee(1000));
    }

    public function test_removes_tier(): void
    {
        $this->tree->removeTier(0, 1000);
        self::assertNull($this->tree->getApplicableFee(500));
        self::assertSame(1.5, $this->tree->getApplicableFee(1000));
    }

    public function test_multiple_overlaps(): void
    {
        $this->tree->addTier(100, 500, 3.0);
        $this->tree->addTier(200, 300, 4.0);
        self::assertSame(4.0, $this->tree->getApplicableFee(250));
        self::assertSame(3.0, $this->tree->getApplicableFee(400));
    }

    public function test_exact_boundary_overlap(): void
    {
        $this->tree->addTier(1000, 5000, 2.0);
        self::assertSame(2.0, $this->tree->getApplicableFee(1000));
    }
}
