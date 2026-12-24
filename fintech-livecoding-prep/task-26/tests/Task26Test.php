<?php

namespace FintechLiveCoding\Task26;

use PHPUnit\Framework\TestCase;

class Task26Test extends TestCase
{
    private CategoryRollupEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new CategoryRollupEngine();
        $this->engine->addCategory('root', 'All', null);
        $this->engine->addCategory('food', 'Food & Dining', 'root');
        $this->engine->addCategory('restaurants', 'Restaurants', 'food');
        $this->engine->addCategory('fast_food', 'Fast Food', 'restaurants');
        $this->engine->addCategory('grocery', 'Grocery', 'food');
        $this->engine->addCategory('electronics', 'Electronics', 'root');
    }

    public function test_rolls_up_single_category(): void
    {
        $this->engine->recordTransaction('fast_food', new Money(1000, 'USD'));
        $volume = $this->engine->getRolledUpVolume('fast_food');

        self::assertSame(1000, $volume->amount);
    }

    public function test_rolls_up_parent_including_children(): void
    {
        $this->engine->recordTransaction('fast_food', new Money(1000, 'USD'));
        $this->engine->recordTransaction('restaurants', new Money(500, 'USD'));

        $volume = $this->engine->getRolledUpVolume('restaurants');
        self::assertSame(1500, $volume->amount);
    }

    public function test_rolls_up_to_root(): void
    {
        $this->engine->recordTransaction('fast_food', new Money(1000, 'USD'));
        $this->engine->recordTransaction('grocery', new Money(2000, 'USD'));
        $this->engine->recordTransaction('electronics', new Money(3000, 'USD'));

        $volume = $this->engine->getRolledUpVolume('root');
        self::assertSame(6000, $volume->amount);
    }

    public function test_get_hierarchy_path(): void
    {
        $path = $this->engine->getHierarchy('fast_food');
        self::assertSame(['root', 'food', 'restaurants', 'fast_food'], $path);
    }

    public function test_unknown_category_returns_zero(): void
    {
        $volume = $this->engine->getRolledUpVolume('nonexistent');
        self::assertSame(0, $volume->amount);
    }

    public function test_leaf_without_transactions_returns_zero(): void
    {
        $volume = $this->engine->getRolledUpVolume('grocery');
        self::assertSame(0, $volume->amount);
    }

    public function test_no_duplicate_counting(): void
    {
        $this->engine->recordTransaction('fast_food', new Money(1000, 'USD'));
        $this->engine->recordTransaction('restaurants', new Money(500, 'USD'));

        $rootVolume = $this->engine->getRolledUpVolume('root');
        $foodVolume = $this->engine->getRolledUpVolume('food');

        self::assertSame(1500, $rootVolume->amount);
        self::assertSame(1500, $foodVolume->amount);
    }

    public function test_cycle_detection(): void
    {
        $this->engine->addCategory('a', 'A', 'b');
        $this->engine->addCategory('b', 'B', 'a');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cycle detected');
        $this->engine->getHierarchy('a');
    }
}
