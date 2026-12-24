# Fintech Live-Coding Prep Review - Chunk 1 (Tasks 01-05)

## Task 01: Transaction Velocity Alerting (Sliding Window)
1. **Correctness**: The solution correctly implements the sliding window logic using `\SplQueue` to track timestamps and prune old entries.
2. **Bugs/Performance/Edge Cases**: There is a memory leak over time. When `prune()` empties a queue, the merchant ID remains in the `$this->storage` array. Over millions of merchants, this will cause memory to grow indefinitely. `unset($this->storage[$merchantId])` should be called if the queue is empty after pruning.
3. **Bonus Features**: Not implemented (out-of-order timestamps, per-payment-method counters).
4. **PHP 8.4 Best Practices**: Good use of typed properties, but lacks usage of `readonly` classes or properties (e.g., if there were DTOs). Could use explicit array shape or generics in phpdoc `/** @var array<string, \SplQueue> */`.
5. **Verdict**: **CONDITIONAL PASS** (Requires fixing the memory leak).

---

## Task 02: BIN Routing Trie
1. **Correctness**: The implementation uses a Trie structure. However, the requirement to return the **most specific** gateway is flawed when wildcards are considered. 
2. **Bugs/Performance/Edge Cases**: 
   - **Bug in specificity logic**: `findAllRoutes` uses DFS and then reverses the results, assuming deeper literal nodes are found later. However, DFS explores the literal branch completely before the wildcard branch. This means wildcard matches deeper down will be appended *after* literal matches on the first branch, breaking the specificity order when reversed.
   - **Performance**: `str_split($pan)` creates an array allocation on every route lookup, which adds unnecessary GC overhead in a hot path. Index-based string access (`$pan[$i]`) is O(1) and zero-allocation.
3. **Bonus Features**: Attempted wildcard and `findAllRoutes`, but the wildcard priority logic is flawed as described above.
4. **PHP 8.4 Best Practices**: The `Node` class should leverage property hooks or be stricter. `readonly` could be used for the tree structure if nodes weren't mutated directly.
5. **Verdict**: **FAIL** (Logic bug in routing priority with wildcards; performance compromises).

---

## Task 03: Ledger Order Matching Engine
1. **Correctness**: Fails the core requirement of **price-time priority**.
2. **Bugs/Performance/Edge Cases**: 
   - **Critical Bug**: `SplPriorityQueue` extracts the highest value first. The priority array is `[$price, $seq]` (and `[-$price, $seq]` for sells). Since PHP compares arrays element-by-element, for orders with the same price, the one with the *higher* `$seq` (later time) will be extracted first. It behaves as a LIFO for same-priced orders, violating standard FIFO time priority. It should be `[$price, -$seq]`.
   - **Performance**: `getBuyDepth` and `getSellDepth` aggregate via O(N) iteration over all orders. A real matching engine maintains a separate depth book updated incrementally in O(1) or O(log N).
3. **Bonus Features**: Not implemented (stop-loss, cancel order).
4. **PHP 8.4 Best Practices**: Uses associative arrays instead of proper typed DTO/Value Objects for Orders, losing the benefits of PHP 8.4's type system and `readonly` properties.
5. **Verdict**: **FAIL** (Breaks price-time priority rule).

---

## Task 04: Fraud Ring Detection via Graph Cycle
1. **Correctness**: Correctly uses DFS to find cycles up to the maximum depth.
2. **Bugs/Performance/Edge Cases**: 
   - The DFS logic is well-contained. Canonicalization successfully prevents duplicate cycles from different starting nodes.
   - It performs redundant work since it iterates over every vertex as a start node. While depth is limited to 5, the time complexity is still exponential, which is acceptable for small max depth, but typical for all-paths algorithms.
3. **Bonus Features**: None implemented explicitly, though self-loops (A→A) are naturally handled.
4. **PHP 8.4 Best Practices**: Generally clean. Array shape phpdoc for the graph would be helpful.
5. **Verdict**: **PASS**

---

## Task 05: Fee Tier Interval Tree
1. **Correctness**: Fails the primary data structure requirement. The solution implements a sorted array with binary search, **not** an Interval Tree or augmented BST.
2. **Bugs/Performance/Edge Cases**: 
   - **Performance Violation**: The requirement specifies `O(log N + K)` for querying. The provided solution does a binary search to find a starting point and then iterates backwards linearly `for ($i = $start; $i >= 0; $i--)`. If there is a wide interval that starts at index 0, this scan degrades to `O(N)` worst-case, failing the performance constraint for 100K+ tiers.
   - `removeTier` uses a linear `O(N)` scan and `array_splice` which shifts elements, also an `O(N)` operation.
3. **Bonus Features**: Not implemented.
4. **PHP 8.4 Best Practices**: Missed opportunity to use explicit DTOs for `Tier` instead of associative arrays.
5. **Verdict**: **FAIL** (Did not implement the requested data structure; fails algorithmic complexity constraints).
