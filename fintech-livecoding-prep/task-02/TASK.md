# Task 02: BIN Routing Trie

## Context
Payment gateways are selected based on the card's Bank Identification Number (BIN) — the first 6-8 digits of a PAN. A fintech router must match incoming transactions to the correct acquiring bank as fast as possible.

## Problem
Implement a `BINRouter` using a Trie data structure that maps BIN prefixes to gateway names.

```php
class BINRouter {
    public function addRoute(string $binPrefix, string $gateway): void;
    public function route(string $pan): ?string;
    public function removeRoute(string $binPrefix): void;
}
```

- `addRoute()` registers a BIN prefix (e.g., `"4"` for Visa, `"520000"` for a specific Mastercard bin) to a gateway.
- `route()` takes a full PAN (16 digits as string) and returns the **most specific** matching gateway. E.g., if `"4" -> "visa_default"` and `"412345" -> "visa_premium"` exist, a PAN starting with `"412345"` should resolve to `"visa_premium"`.
- `removeRoute()` removes a prefix route.

## Constraints
- PANs can be up to 19 digits.
- Prefixes vary in length (1 to 12 digits).
- Lookup must be O(L) where L is PAN length (not O(N) where N is number of routes).

## Bonus
- Add wildcard support: `"4*"` matches any Visa, but `"4123*"` is more specific.
- Implement a `findAllRoutes(string $pan): array` that returns all matching gateways ordered by specificity.

## Evaluation Criteria
- Correct Trie implementation in PHP
- Longest-prefix matching logic
- Memory considerations
- Edge cases: no match, exact match, partial match
