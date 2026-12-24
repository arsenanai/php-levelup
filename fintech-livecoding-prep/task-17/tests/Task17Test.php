<?php

namespace FintechLiveCoding\Task17;

use PHPUnit\Framework\TestCase;

class Task17Test extends TestCase
{
    private FeePipeline $pipeline;
    private Transaction $tx;

    protected function setUp(): void
    {
        $this->pipeline = new FeePipeline();
        $this->tx = new Transaction('tx_1', 'seller_1', 'stripe', 'USD');
    }

    public function test_processing_fee_percentage(): void
    {
        // 290 basis points = 2.9%
        $this->pipeline->addCalculator(new ProcessingFeeCalculator(290, 30), 10);

        $net = $this->pipeline->process($this->tx, new Money(10000, 'USD'));
        self::assertSame(9680, $net->amount);
    }

    public function test_processing_fee_zero_amount(): void
    {
        $this->pipeline->addCalculator(new ProcessingFeeCalculator(290, 30), 10);
        $net = $this->pipeline->process($this->tx, new Money(0, 'USD'));
        self::assertSame(0, $net->amount);
    }

    public function test_multiple_calculators_chain(): void
    {
        $this->pipeline->addCalculator(new ProcessingFeeCalculator(290, 30), 10);
        $this->pipeline->addCalculator(new CrossBorderFeeCalculator(150), 20);

        $net = $this->pipeline->process($this->tx, new Money(10000, 'USD'));
        self::assertSame(9535, $net->amount);
    }

    public function test_pipeline_respects_priority(): void
    {
        $this->pipeline->addCalculator(new CrossBorderFeeCalculator(100), 20);
        $this->pipeline->addCalculator(new ProcessingFeeCalculator(200, 0), 10);

        $net = $this->pipeline->process($this->tx, new Money(10000, 'USD'));
        self::assertSame(9702, $net->amount);
    }

    public function test_breakdown_returns_detailed_fees(): void
    {
        $this->pipeline->addCalculator(new ProcessingFeeCalculator(290, 30), 10);
        $breakdown = $this->pipeline->breakdown($this->tx, new Money(10000, 'USD'));

        self::assertNotEmpty($breakdown);
        self::assertSame(320, $breakdown[0]['amount']);
    }

    public function test_no_calculators_returns_original_amount(): void
    {
        $net = $this->pipeline->process($this->tx, new Money(5000, 'USD'));
        self::assertSame(5000, $net->amount);
    }

    public function test_processing_fee_flat_only(): void
    {
        $this->pipeline->addCalculator(new ProcessingFeeCalculator(0, 50), 10);
        $net = $this->pipeline->process($this->tx, new Money(1000, 'USD'));
        self::assertSame(950, $net->amount);
    }

    // ─── PHP Language: __invoke ────────────────────────────────────────

    public function test_calculator_is_invocable(): void
    {
        $calc = new ProcessingFeeCalculator(290, 30);
        $result = $calc($this->tx, new Money(10000, 'USD'));
        self::assertInstanceOf(CalculationResult::class, $result);
    }

    public function test_invoke_chains_same_as_pipeline(): void
    {
        $calc1 = new ProcessingFeeCalculator(290, 30);
        $calc2 = new CrossBorderFeeCalculator(150);

        $r1 = $calc1($this->tx, new Money(10000, 'USD'));
        $r2 = $calc2($this->tx, new Money($r1->netAmount->amount, 'USD'));

        self::assertSame(9535, $r2->netAmount->amount);
    }
}
