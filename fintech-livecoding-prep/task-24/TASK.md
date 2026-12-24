# Task 24: Round-Robin Gateway Load Balancer

## Context
A fintech platform distributes transactions across multiple downstream payment API endpoints. A load balancer with weighted round-robin and active health-checking ensures even distribution and fault tolerance.

## Problem
Implement a `GatewayLoadBalancer` with weighted round-robin and health checks.

```php
class GatewayLoadBalancer {
    public function addTarget(string $id, string $host, int $weight): void;
    public function removeTarget(string $id): void;
    public function getNextTarget(): ?string;
    public function markHealthy(string $id): void;
    public function markUnhealthy(string $id): void;
    public function getTargets(): array;
}
```

- `getNextTarget()` returns the next target according to weighted round-robin.
  - E.g., targets A(weight 3), B(weight 1) → A, A, A, B, A, A, A, B...
- `markUnhealthy()` excludes a target from rotation until `markHealthy()` is called.
- Must handle dynamic addition/removal of targets without resetting the sequence.

## Constraints
- 50+ targets, some with weight up to 100.
- Health checks run externally — just implement the state management.
- Algorithm must be O(1) or O(log N) per `getNextTarget()`.

## Bonus
- Implement smooth weighted round-robin (nginx-style) to avoid clustering.
- Add latency-aware routing (prefer faster targets).

## Evaluation Criteria
- Correct weighted round-robin
- Health state management
- Dynamic target changes
- Fair distribution over time
