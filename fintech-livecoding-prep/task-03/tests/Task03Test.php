<?php

namespace FintechLiveCoding\Task03;

use PHPUnit\Framework\TestCase;

class Task03Test extends TestCase
{
    private OrderMatchingEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new OrderMatchingEngine();
    }

    public function test_buy_matches_sell_at_lower_price(): void
    {
        $this->engine->placeSellOrder('s1', 100, 10);
        $trades = $this->engine->placeBuyOrder('b1', 101, 10);

        self::assertCount(1, $trades);
        self::assertSame('s1', $trades[0]['sell_id']);
        self::assertSame(100, $trades[0]['price']);
        self::assertSame(10, $trades[0]['qty']);
    }

    public function test_sell_matches_buy_at_higher_price(): void
    {
        $this->engine->placeBuyOrder('b1', 100, 5);
        $trades = $this->engine->placeSellOrder('s1', 99, 5);

        self::assertCount(1, $trades);
        self::assertSame(5, $trades[0]['qty']);
    }

    public function test_partial_fill_leaves_remaining_in_book(): void
    {
        $this->engine->placeSellOrder('s1', 100, 10);
        $trades = $this->engine->placeBuyOrder('b1', 100, 4);

        self::assertCount(1, $trades);
        self::assertSame(4, $trades[0]['qty']);

        $sellDepth = $this->engine->getSellDepth();
        self::assertCount(1, $sellDepth);
        self::assertSame(6, $sellDepth[0]['total_qty']);
    }

    public function test_no_match_when_prices_dont_cross(): void
    {
        $this->engine->placeSellOrder('s1', 110, 10);
        $trades = $this->engine->placeBuyOrder('b1', 100, 10);

        self::assertEmpty($trades);
    }

    public function test_buy_depth_aggregates_by_price(): void
    {
        $this->engine->placeBuyOrder('b1', 100, 10);
        $this->engine->placeBuyOrder('b2', 100, 5);
        $this->engine->placeBuyOrder('b3', 99, 3);

        $depth = $this->engine->getBuyDepth();
        self::assertCount(2, $depth);
        self::assertSame(100, $depth[0]['price']);
        self::assertSame(15, $depth[0]['total_qty']);
        self::assertSame(99, $depth[1]['price']);
        self::assertSame(3, $depth[1]['total_qty']);
    }

    public function test_sell_depth_ascending_by_price(): void
    {
        $this->engine->placeSellOrder('s1', 105, 10);
        $this->engine->placeSellOrder('s2', 102, 5);

        $depth = $this->engine->getSellDepth();
        self::assertSame(102, $depth[0]['price']);
        self::assertSame(105, $depth[1]['price']);
    }

    public function test_multiple_trades_on_cross(): void
    {
        $this->engine->placeSellOrder('s1', 100, 5);
        $this->engine->placeSellOrder('s2', 101, 5);
        $trades = $this->engine->placeBuyOrder('b1', 101, 8);

        self::assertCount(2, $trades);
        self::assertSame(8, array_sum(array_column($trades, 'qty')));
    }

    public function test_empty_depth_when_no_orders(): void
    {
        self::assertEmpty($this->engine->getBuyDepth());
        self::assertEmpty($this->engine->getSellDepth());
    }

    public function test_price_time_priority_fifo(): void
    {
        // Two sell orders at same price, s1 arrives first
        $this->engine->placeSellOrder('s1', 100, 10);
        $this->engine->placeSellOrder('s2', 100, 10);

        // Buy order for 15 units should match s1 first, then s2
        $trades = $this->engine->placeBuyOrder('b1', 100, 15);

        self::assertCount(2, $trades);
        self::assertSame('s1', $trades[0]['sell_id']);
        self::assertSame(10, $trades[0]['qty']);
        self::assertSame('s2', $trades[1]['sell_id']);
        self::assertSame(5, $trades[1]['qty']);

        // Two buy orders at same price, b1 arrives first
        $this->engine = new OrderMatchingEngine();
        $this->engine->placeBuyOrder('b1', 100, 10);
        $this->engine->placeBuyOrder('b2', 100, 10);

        // Sell order for 15 units should match b1 first, then b2
        $trades = $this->engine->placeSellOrder('s1', 100, 15);

        self::assertCount(2, $trades);
        self::assertSame('b1', $trades[0]['buy_id']);
        self::assertSame(10, $trades[0]['qty']);
        self::assertSame('b2', $trades[1]['buy_id']);
        self::assertSame(5, $trades[1]['qty']);
    }
}
