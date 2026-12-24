<?php

declare(strict_types=1);

namespace FintechLiveCoding\Task08;

class ConsistentHashRing
{
    private array $ring = [];
    private array $nodes = [];
    private int $virtualNodes = 100;

    public function addNode(string $nodeId, int $virtualNodes = 100): void
    {
        $this->virtualNodes = $virtualNodes;
        $this->nodes[$nodeId] = true;
        for ($i = 0; $i < $virtualNodes; $i++) {
            $hash = crc32($nodeId . '#' . $i);
            $this->ring[$hash] = $nodeId;
        }
        ksort($this->ring, SORT_NUMERIC);
    }

    public function removeNode(string $nodeId): void
    {
        unset($this->nodes[$nodeId]);
        foreach ($this->ring as $hash => $node) {
            if ($node === $nodeId) {
                unset($this->ring[$hash]);
            }
        }
    }

    public function getNode(string $walletKey): string
    {
        if (empty($this->nodes)) {
            throw new \RuntimeException('No nodes in ring');
        }
        $hash = crc32($walletKey);
        foreach ($this->ring as $ringHash => $node) {
            if ($ringHash >= $hash) {
                return $node;
            }
        }
        return reset($this->ring);
    }

    public function getNodes(string $walletKey, int $count = 3): array
    {
        $nodes = [];
        $hash = crc32($walletKey);

        $foundStart = false;
        foreach ($this->ring as $ringHash => $node) {
            if ($ringHash >= $hash) {
                $foundStart = true;
            }
            if ($foundStart) {
                if (!in_array($node, $nodes, true)) {
                    $nodes[] = $node;
                    if (count($nodes) >= $count) {
                        break;
                    }
                }
            }
        }

        if (count($nodes) < $count) {
            foreach ($this->ring as $node) {
                if (!in_array($node, $nodes, true)) {
                    $nodes[] = $node;
                    if (count($nodes) >= $count) {
                        break;
                    }
                }
            }
        }

        return $nodes;
    }
}
