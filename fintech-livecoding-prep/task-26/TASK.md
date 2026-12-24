# Task 26: Hierarchical Transaction Category Rollups (Recursive CTE)

## Context
Merchant Category Codes (MCC) form a hierarchy: `"Food & Dining" > "Restaurants" > "Fast Food"`. A fintech analytics system must roll up transaction volumes from leaf categories to root.

## Problem
Implement a `CategoryRollupEngine` that simulates recursive CTE aggregation over a category hierarchy.

```php
class CategoryRollupEngine {
    public function addCategory(string $code, string $name, ?string $parentCode): void;
    public function recordTransaction(string $categoryCode, Money $amount): void;
    public function getRolledUpVolume(string $categoryCode): Money;
    public function getHierarchy(string $categoryCode): array;
}
```

- Categories form a tree (parentCode is nullable for root nodes).
- `recordTransaction()` adds a transaction amount to a specific category.
- `getRolledUpVolume()` returns the total volume for the category **including all descendant categories**.
- `getHierarchy()` returns the path from root to the given category.

## Constraints
- Tree depth up to 10 levels.
- 10K+ categories, millions of transactions.
- Query must be efficient (think about pre-aggregation vs. on-the-fly).

## Bonus
- Implement the actual SQL query that would achieve this (WITH RECURSIVE + SUM).
- Add date-range filtering.

## Evaluation Criteria
- Correct tree traversal
- Aggregation correctness
- SQL simulation awareness
- Performance consideration
