<?php

namespace FintechLiveCoding\Task04;

use PHPUnit\Framework\TestCase;

class Task04Test extends TestCase
{
    private FraudDetector $detector;

    protected function setUp(): void
    {
        $this->detector = new FraudDetector();
    }

    public function test_detects_simple_cycle(): void
    {
        $this->detector->recordTransfer('A', 'B', 100);
        $this->detector->recordTransfer('B', 'C', 100);
        $this->detector->recordTransfer('C', 'A', 100);

        $cycles = $this->detector->findCycles(5);
        self::assertCount(1, $cycles);
        self::assertContains('A', $cycles[0]);
        self::assertContains('B', $cycles[0]);
        self::assertContains('C', $cycles[0]);
    }

    public function test_no_cycle_in_linear_graph(): void
    {
        $this->detector->recordTransfer('A', 'B', 100);
        $this->detector->recordTransfer('B', 'C', 100);
        $this->detector->recordTransfer('C', 'D', 100);

        self::assertEmpty($this->detector->findCycles(5));
    }

    public function test_is_part_of_ring(): void
    {
        $this->detector->recordTransfer('A', 'B', 100);
        $this->detector->recordTransfer('B', 'A', 100);

        self::assertTrue($this->detector->isPartOfRing('A'));
        self::assertTrue($this->detector->isPartOfRing('B'));
    }

    public function test_not_part_of_ring(): void
    {
        $this->detector->recordTransfer('A', 'B', 100);

        self::assertFalse($this->detector->isPartOfRing('A'));
        self::assertFalse($this->detector->isPartOfRing('B'));
    }

    public function test_respects_max_depth(): void
    {
        $this->detector->recordTransfer('A', 'B', 100);
        $this->detector->recordTransfer('B', 'C', 100);
        $this->detector->recordTransfer('C', 'A', 100);

        self::assertEmpty($this->detector->findCycles(2));
        self::assertCount(1, $this->detector->findCycles(3));
    }

    public function test_detects_multiple_cycles(): void
    {
        $this->detector->recordTransfer('A', 'B', 100);
        $this->detector->recordTransfer('B', 'A', 100);
        $this->detector->recordTransfer('C', 'D', 100);
        $this->detector->recordTransfer('D', 'C', 100);

        self::assertCount(2, $this->detector->findCycles(5));
    }

    public function test_no_false_positive_on_self_loop(): void
    {
        $this->detector->recordTransfer('A', 'A', 100);
        $cycles = $this->detector->findCycles(5);

        $selfLoops = array_filter($cycles, fn(array $c) => count($c) === 2 && $c[0] === $c[1]);
        self::assertCount(1, $selfLoops);
    }

    public function test_larger_cycle(): void
    {
        $this->detector->recordTransfer('A', 'B', 100);
        $this->detector->recordTransfer('B', 'C', 100);
        $this->detector->recordTransfer('C', 'D', 100);
        $this->detector->recordTransfer('D', 'E', 100);
        $this->detector->recordTransfer('E', 'A', 100);

        self::assertCount(1, $this->detector->findCycles(6));
    }
}
