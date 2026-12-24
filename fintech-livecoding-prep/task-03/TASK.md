# Task 03: Ledger Order Matching Engine

## Context
A fintech currency exchange platform needs a limit order book. Buyers and sellers place orders at specific prices, and the engine must match them efficiently.

## Problem
Implement an `OrderMatchingEngine` using heaps (SplPriorityQueue or similar) to match buy and sell orders.

```php
class OrderMatchingEngine {
    public function placeBuyOrder(string $id, float $price, int $quantity): array;
    public function placeSellOrder(string $id, float $price, int $quantity): array;
    public function getBuyDepth(): array;
    public function getSellDepth(): array;
}
```

- `placeBuyOrder()` adds a buy order. Returns an array of matched trades `[["sell_id" => "...", "price" => ..., "qty" => ...], ...]`.
- Matching rules:
  - Buy orders match against the **lowest-priced** sell orders (price-time priority).
  - A buy at $50 matches sells at $50 or lower.
  - If not fully matched, the remaining quantity stays in the book.
- `placeSellOrder()` works symmetrically (matches against highest-priced buy orders).
- `getBuyDepth()` returns aggregated buy orders `[["price" => ..., "total_qty" => ...], ...]` sorted descending by price.
- `getSellDepth()` returns ascending by price.

## Constraints
- Up to 100K orders in the book.
- Matching must be O(log N) per order.
- Partial fills must be supported.

## Bonus
- Add stop-loss order support.
- Implement cancelOrder($id).

## Evaluation Criteria
- Correct heap usage for price-time priority
- Partial fill handling
- Price aggregation for depth
- Edge cases: crossing the spread, no match, full match
