<?php

namespace FintechLiveCoding\Task08;

use PHPUnit\Framework\TestCase;

class Task08Test extends TestCase
{
    public function test_returns_same_node_for_same_key(): void
    {
        $ring = new ConsistentHashRing();
        $ring->addNode('shard1', 100);
        $ring->addNode('shard2', 100);

        self::assertSame($ring->getNode('wallet_abc'), $ring->getNode('wallet_abc'));
    }

    public function test_distributes_keys_across_nodes(): void
    {
        $ring = new ConsistentHashRing();
        $ring->addNode('shard1', 100);
        $ring->addNode('shard2', 100);
        $ring->addNode('shard3', 100);

        $assignments = [];
        for ($i = 0; $i < 1000; $i++) {
            $node = $ring->getNode("wallet_{$i}");
            $assignments[$node] = ($assignments[$node] ?? 0) + 1;
        }

        self::assertCount(3, $assignments);
        $total = array_sum($assignments);
        foreach ($assignments as $count) {
            self::assertGreaterThan(200, $count, "Each shard should have at least 20% of keys");
            self::assertLessThan(500, $count, "Each shard should have at most 50% of keys");
        }
    }

    public function test_adding_node_minimizes_remapping(): void
    {
        $ring = new ConsistentHashRing();
        $ring->addNode('shard1', 100);
        $ring->addNode('shard2', 100);

        $before = [];
        for ($i = 0; $i < 1000; $i++) {
            $before["wallet_{$i}"] = $ring->getNode("wallet_{$i}");
        }

        $ring->addNode('shard3', 100);

        $remapped = 0;
        for ($i = 0; $i < 1000; $i++) {
            if ($ring->getNode("wallet_{$i}") !== $before["wallet_{$i}"]) {
                $remapped++;
            }
        }

        $maxExpectedRemap = (int)ceil(1000 * (1 / 3) * 1.5);
        self::assertLessThan($maxExpectedRemap, $remapped);
    }

    public function test_get_nodes_returns_distinct_nodes(): void
    {
        $ring = new ConsistentHashRing();
        $ring->addNode('shard1', 100);
        $ring->addNode('shard2', 100);
        $ring->addNode('shard3', 100);

        $nodes = $ring->getNodes('wallet_abc', 3);
        self::assertCount(3, $nodes);
        self::assertCount(3, array_unique($nodes));
    }

    public function test_removing_node_redirects_keys(): void
    {
        $ring = new ConsistentHashRing();
        $ring->addNode('shard1', 100);
        $ring->addNode('shard2', 100);

        $key = 'wallet_abc';
        $node = $ring->getNode($key);

        $ring->removeNode($node);
        $newNode = $ring->getNode($key);

        self::assertNotSame($node, $newNode);
    }

    public function test_single_node_returns_itself(): void
    {
        $ring = new ConsistentHashRing();
        $ring->addNode('only_shard', 100);

        self::assertSame('only_shard', $ring->getNode('any_key'));
    }
}
