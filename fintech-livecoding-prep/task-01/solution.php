<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task01;

/**
 * Task 01 — Solution skeleton
 *
 * Implement your solution here.
 * Run tests: vendor/bin/phpunit --testdox --filter Task01
 */

class TransactionVelocityChecker {

    private array $storage = [];

    public function isAllowed(string $merchantId, int $maxTransactions, \DateTimeImmutable $now): bool {
        // prune the queue if exceeded
        $this->prune($merchantId, $now);
        // prepare count to compare, set as 0 by default
        $count = isset($this->storage[$merchantId]) ? $this->storage[$merchantId]->count() : 0;
        // return count < maxTransactions
        return $count < $maxTransactions;
    }

    public function recordTransaction(string $merchantId, \DateTimeImmutable $now): void {
        // prune the queue if exceeded
        $this->prune($merchantId, $now);
        // initialize queue if not already (prune might have unset it if it was empty)
        if (!isset($this->storage[$merchantId])) {
            $this->storage[$merchantId] = new \SplQueue();
        }
        // register current datetime to queue
        $this->storage[$merchantId]->enqueue($now);
    }

    private function prune(string $merchantId, \DateTimeImmutable $now): void {
        if (!isset($this->storage[$merchantId])) {
            return;
        }
        $threshold = $now->sub(new \DateInterval('PT60S'));
        $queue = $this->storage[$merchantId];
        while (!$queue->isEmpty() && $queue->bottom() < $threshold) {
            $queue->dequeue();
        }
        if ($queue->isEmpty()) {
            unset($this->storage[$merchantId]);
        }
    }
}   