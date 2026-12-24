<?php

namespace FintechLiveCoding\Task14;

use PHPUnit\Framework\TestCase;

class Task14Test extends TestCase
{
    private AccountSequentialQueue $queue;

    protected function setUp(): void
    {
        $this->queue = new AccountSequentialQueue();
    }

    public function test_dequeues_single_account_entries(): void
    {
        $this->queue->enqueue('acc_a', new LedgerEntry('e1', 'acc_a', 100));
        $this->queue->enqueue('acc_a', new LedgerEntry('e2', 'acc_a', 200));

        $batch = $this->queue->dequeue();
        self::assertNotNull($batch);
        self::assertSame('acc_a', $batch[0]);
        self::assertCount(2, $batch[1]);
    }

    public function test_complete_allows_next_batch(): void
    {
        $this->queue->enqueue('acc_a', new LedgerEntry('e1', 'acc_a', 100));
        $this->queue->dequeue();
        $this->queue->complete('acc_a');

        $this->queue->enqueue('acc_a', new LedgerEntry('e2', 'acc_a', 200));
        $batch = $this->queue->dequeue();
        self::assertNotNull($batch);
    }

    public function test_sequential_per_account(): void
    {
        $this->queue->enqueue('acc_a', new LedgerEntry('e1', 'acc_a', 100));
        $this->queue->dequeue();

        $second = $this->queue->dequeue();
        self::assertNull($second, 'Should not dequeue same account again until complete()');
    }

    public function test_parallel_across_accounts(): void
    {
        $this->queue->enqueue('acc_a', new LedgerEntry('e1', 'acc_a', 100));
        $this->queue->enqueue('acc_b', new LedgerEntry('e2', 'acc_b', 200));

        $batch1 = $this->queue->dequeue();
        $batch2 = $this->queue->dequeue();

        self::assertNotNull($batch1);
        self::assertNotNull($batch2);
        self::assertNotSame($batch1[0], $batch2[0]);
    }

    public function test_returns_null_when_empty(): void
    {
        self::assertNull($this->queue->dequeue());
    }

    public function test_complete_with_no_pending_work_does_not_break(): void
    {
        $this->queue->complete('nonexistent');
        self::assertNull($this->queue->dequeue());
    }

    public function test_fairness_across_accounts(): void
    {
        $this->queue->enqueue('acc_a', new LedgerEntry('e1', 'acc_a', 100));
        $this->queue->enqueue('acc_a', new LedgerEntry('e2', 'acc_a', 200));
        $this->queue->enqueue('acc_a', new LedgerEntry('e3', 'acc_a', 300));
        $this->queue->enqueue('acc_b', new LedgerEntry('e4', 'acc_b', 400));

        $this->queue->dequeue();
        $this->queue->complete('acc_a');

        $this->queue->dequeue();
        $this->queue->complete('acc_b');

        $other = $this->queue->dequeue();
        self::assertNull($other);
    }

    public function test_starvation_prevention_round_robin(): void
    {
        $this->queue->enqueue('acc_a', new LedgerEntry('a1', 'acc_a', 100));
        $this->queue->enqueue('acc_b', new LedgerEntry('b1', 'acc_b', 100));
        $this->queue->enqueue('acc_c', new LedgerEntry('c1', 'acc_c', 100));

        // Dequeue A
        $batch1 = $this->queue->dequeue();
        self::assertSame('acc_a', $batch1[0]);
        $this->queue->complete('acc_a');

        // Enqueue more for A
        $this->queue->enqueue('acc_a', new LedgerEntry('a2', 'acc_a', 100));

        // Dequeue should be B, then C, then A
        $batch2 = $this->queue->dequeue();
        self::assertSame('acc_b', $batch2[0]);
        $this->queue->complete('acc_b');

        $batch3 = $this->queue->dequeue();
        self::assertSame('acc_c', $batch3[0]);
        $this->queue->complete('acc_c');

        $batch4 = $this->queue->dequeue();
        self::assertSame('acc_a', $batch4[0]);
    }
}
