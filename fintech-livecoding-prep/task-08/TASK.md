# Task 08: Consistent Hashing for Sharded Wallets

## Context
A fintech platform shards wallet data across multiple database nodes. When nodes are added or removed, the system must minimize reshuffling of data. Consistent hashing with virtual nodes solves this.

## Problem
Implement a `ConsistentHashRing` for distributing wallet keys across shards.

```php
class ConsistentHashRing {
    public function addNode(string $nodeId, int $virtualNodes = 100): void;
    public function removeNode(string $nodeId): void;
    public function getNode(string $walletKey): string;
    public function getNodes(string $walletKey, int $count = 3): array;
}
```

- `addNode()` adds a physical node with `$virtualNodes` replicas distributed on the ring.
- `getNode()` returns the node responsible for a given wallet key.
- `getNodes()` returns the next `$count` distinct physical nodes for redundancy (replication factor).
- Use SHA-256 or crc32 for hashing.

## Constraints
- 100+ physical nodes, 10K+ virtual nodes on ring.
- Adding/removing a node should only remap ~1/N of keys.

## Bonus
- Handle hash collisions gracefully.
- Implement a function to measure the balance of key distribution.

## Evaluation Criteria
- Correct consistent hashing with virtual nodes
- Key distribution evenness
- Adding/removing node efficiency
- Proper hash function usage
