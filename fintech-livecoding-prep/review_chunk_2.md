# Fintech Livecoding Prep - Review Chunk 2 (Tasks 06-10)

## Task 06: Card Vault Search Auto-complete
**1. Functional Correctness:**
- **Bug in `suggest()`:** The implementation of the `exact` match flag is logically flawed. The `$prefix` argument passed to `collect()` starts as an empty string `''` and recursively builds up the remainder of the suffix, not the full prefix. Thus, `strtolower($node->merchantName) === $prefix` will always evaluate to `false` for any valid merchant.
- The `indexMerchant()` does not update the `frequency` of intermediate nodes, only the terminal node.
- `recordSelection()` correctly updates the frequencies.

**2. Performance & Concurrency:**
- Storing millions of objects (`TrieNode`) in PHP will consume a massive amount of memory due to object overhead. For 10M+ records, an array-based structure or specialized extension would be mandatory, but a class-based Trie is acceptable for an interview if the memory tradeoff is discussed.
- `usort` on every `suggest()` call with a custom callback can be slow if the matched prefix has many results. Maintaining a sorted list or heap at each node is a common optimization for autocomplete tries.

**3. Bonus Features:**
- Fuzzy matching (Levenshtein) and Trie serialization were **not implemented**.

**4. PHP 8.4 Best Practices:**
- `TrieNode` could utilize constructor property promotion.
- Missing scalar type declarations for arrays (e.g., `/** @var array<string, TrieNode> */`).

**Verdict:** CONDITIONAL PASS (Conceptually on the right track, but the exact match sorting logic is broken and needs to be fixed).

---

## Task 07: Merge Reconciliation Intervals
**1. Functional Correctness:**
- The interval merging logic correctly handles overlapping and adjacent intervals by first sorting and then folding them.
- It appropriately uses `\DateTimeImmutable`, preventing accidental mutations of the dates.

**2. Performance & Concurrency:**
- Sorting up to 1M intervals with `usort` and a custom callback might be computationally expensive. Native `<=>` on timestamps would be faster than using the object comparison if heavily optimized.

**3. Bonus Features:**
- Gaps between intervals (uptime windows) and per-source filtering were **not implemented**.

**4. PHP 8.4 Best Practices:**
- Good use of strict types and immutable date objects.
- Lacks proper PHPDoc type-hinting for the complex `array` structures (`@var list<array{start: \DateTimeImmutable, end: \DateTimeImmutable, source: string}>`).

**Verdict:** PASS (Solid implementation of the core algorithm).

---

## Task 08: Consistent Hashing for Sharded Wallets
**1. Functional Correctness:**
- Correctly implements virtual nodes to ensure even distribution.
- `getNode()` and `getNodes()` correctly wrap around the ring if the hash falls at the end of the keyspace.
- Replicating to `count` distinct physical nodes is correctly implemented to ensure fault tolerance.

**2. Performance & Concurrency:**
- `crc32()` is fast, but it can produce collisions. Using `ksort($this->ring, SORT_NUMERIC)` correctly orders the ring.

**3. Bonus Features:**
- Hash collisions are **not handled gracefully**; if a collision occurs, the previous node at that hash is simply overwritten.
- Balance measurement function was **not implemented**.

**4. PHP 8.4 Best Practices:**
- Properties could be `readonly` where appropriate (e.g. node configuration).
- Return types and strict typing are correctly applied.

**Verdict:** PASS (Meets the core requirements well).

---

## Task 09: Redis-backed Distributed Lock Manager
**1. Functional Correctness:**
- **CRITICAL BUG in `LockProxy`:** The magic method `__call` executes the target method **even if `acquire()` returns `false`**. It completely ignores the return value of `acquire()`, meaning concurrent calls will execute simultaneously, bypassing mutual exclusion!
- Lock expiration and ownership verification in `acquire`, `release`, and `extend` are logically sound for an in-memory simulation.

**2. Performance & Concurrency:**
- The in-memory simulation uses `microtime(true) * 1000` which is correct for millisecond precision.

**3. Bonus Features:**
- `getFencingToken()` is provided, but no explanation or enforcement mechanism is implemented for fencing.
- Retry logic with exponential backoff + jitter was **not implemented**.

**4. PHP 8.4 Best Practices:**
- The static facade (`__callStatic`) just throws an exception, leaving part of the requirement unmet.

**Verdict:** FAIL (The `LockProxy` fails to enforce the lock, defeating the entire purpose of the service).

---

## Task 10: Atomic Multi-Wallet Transfer
**1. Functional Correctness:**
- **CRITICAL BUG in Lock Acquisition:** When attempting to acquire locks, if a lock is already taken, the code does `foreach ($wallets as $rw) { unset($this->locks[$rw]); }`. This releases **all** locks for the involved wallets, including locks that might be rightfully owned by **another concurrent process**. This destroys mutual exclusion globally.
- **CRITICAL BUG in Balance Check:** The code checks `if (!array_key_exists($fromWalletId, $this->balances))` but **fails to check if the balance is sufficient** (e.g., `if ($this->balances[$fromWalletId] < $amount->amount)`). It will blindly allow negative balances.
- Lock ordering is correctly deterministic (`sort($wallets)`), preventing deadlocks if the lock acquisition itself wasn't flawed.

**2. Performance & Concurrency:**
- Simulated retries using `usleep()` blocking the thread isn't scalable, but expected for an in-memory simulation.

**3. Bonus Features:**
- Retry mechanism was implemented (but fundamentally broken due to the lock clearing bug).
- Audit trail (transfer history) was successfully implemented.

**4. PHP 8.4 Best Practices:**
- Uses PHP 8.1+ `readonly` properties in `Money` and `TransferResult` effectively.

**Verdict:** FAIL (Fails to verify sufficient funds, and the lock rollback logic releases other processes' locks).
