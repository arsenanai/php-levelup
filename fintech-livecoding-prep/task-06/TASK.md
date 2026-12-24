# Task 06: Card Vault Search Auto-complete

## Context
A card vault service stores millions of tokenized card records. Merchants need to quickly search their transaction history by merchant name — an auto-complete feature that returns matches as the user types.

## Problem
Implement a `MerchantSearchAutocomplete` using a Trie that supports prefix search with ranked suggestions.

```php
class MerchantSearchAutocomplete {
    public function indexMerchant(string $merchantName, int frequency): void;
    public function suggest(string $prefix, int $limit = 5): array;
    public function recordSelection(string $merchantName): void;
}
```

- `indexMerchant()` adds a merchant name with its base frequency to the search index.
- `suggest()` returns up to `$limit` merchant names matching the prefix, sorted by:
  1. Exact prefix match first
  2. Then by frequency (descending)
  3. Then alphabetically
- `recordSelection()` boosts a merchant's frequency (learns from user behavior).

## Constraints
- 10M+ merchant names.
- Response in < 50ms.
- Case-insensitive matching.

## Bonus
- Support fuzzy matching (Levenshtein distance for typos).
- Implement trie serialization for cache persistence.

## Evaluation Criteria
- Correct Trie implementation
- Ranked suggestion retrieval
- Frequency boost on selection
- Memory efficiency
