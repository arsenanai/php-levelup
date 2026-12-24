# Fintech Livecoding Prep Review: Tasks 26-30

## Task 26: Hierarchical Transaction Category Rollups (Recursive CTE)
1. **Functional Correctness**: The tree traversal and volume summation are functionally correct for single path queries. `getHierarchy` correctly navigates up to the root.
2. **Bugs/Edge Cases/Performance Issues**:
   - **Performance**: The `sumVolume` method recursively calculates the sum for the entire sub-tree on the fly. This results in $O(N)$ execution time per query, which can become an issue for millions of transactions if called repeatedly. Pre-aggregation (updating all parents upon `recordTransaction`) or memoization would significantly improve read performance.
   - **Data Integrity**: `getHierarchy` assumes an acyclic graph. If a cycle is present in the database, it will enter an infinite loop.
3. **Bonus Features**: Not implemented (No SQL query provided, no date-range filtering).
4. **PHP 8.4 Best Practices**: Uses constructor property promotion and typed properties, but the `CategoryRollupEngine` properties could use more modern types or value objects, and missing `readonly` on the class itself.
5. **Verdict**: **CONDITIONAL PASS** (Needs performance optimization for the aggregation step to handle 10K+ categories and millions of transactions efficiently).

## Task 27: Running Balance with Window Functions
1. **Functional Correctness**: Computes the running balance, but with significant flaws in performance and edge-case handling.
2. **Bugs/Edge Cases/Performance Issues**:
   - **Performance Bug**: `getDailyBalances()` runs `$this->getRunningBalance($dayEnd)` in a loop. `getRunningBalance()` iterates over all transactions from the beginning of time. This results in an $O(N \times M)$ algorithmic complexity (where N is transactions, M is days in the range). It should iterate through transactions chronologically and yield the end-of-day balances in a single pass.
   - **Edge Cases**: The array of transactions is not guaranteed to be sorted by `createdAt`. `getFullStatement()` computes the balance in the array's insertion order, which would be incorrect if transactions were inserted out of order.
3. **Bonus Features**: Not implemented (No pagination, no rolling totals, no SQL query).
4. **PHP 8.4 Best Practices**: Constructor property promotion is used. Could utilize Enums for the `$type` property instead of `string`.
5. **Verdict**: **FAIL** (Severe $O(N^2)$ performance issue in `getDailyBalances` and missing chronological sorting).

## Task 28: Transaction Deadlock Resolution Handler
1. **Functional Correctness**: Implements basic retry logic with backoff and jitter. Catches the correct SQLSTATE code for deadlocks.
2. **Bugs/Edge Cases/Performance Issues**:
   - **Nested Retries**: The requirements specifically state: "Must handle nested retry handlers (don't retry inside a retry)". The solution fails to implement a mechanism to prevent nested retries (e.g., checking if it's already inside a transaction or retry block).
   - **Stats Accuracy**: `getStats()` tracks global state, but `retryCount` is reset during multiple calls to `execute()`.
3. **Bonus Features**: Not implemented (No circuit breaker, no DBA victim query logging).
4. **PHP 8.4 Best Practices**: Missing `readonly` for class properties and proper immutable state management.
5. **Verdict**: **FAIL** (Failed the explicit constraint to handle nested retries).

## Task 29: Idempotent API Middleware
1. **Functional Correctness**: Fails to fulfill the key requirement of detecting key collisions (same key, different request body).
2. **Bugs/Edge Cases/Performance Issues**:
   - **Collision Detection Bug**: The code hashes the *response* (`$this->hashRequestBody($result)`) rather than the *request payload*. Furthermore, `execute()` does not accept the request payload as an argument, making it impossible to verify if the idempotency key is being misused by a different request body.
   - **Concurrency (Thread-Safety)**: While PHP doesn't have native multi-threading in a single request, the `acquireLock` implementation uses a basic array `isset` check and a `usleep` loop, which is not genuinely atomic across multiple processes or workers (e.g., it does not simulate an atomic Redis `SETNX`).
3. **Bonus Features**: The attempt to hash the request body is fundamentally flawed.
4. **PHP 8.4 Best Practices**: Missing strict typing on the array cache contents.
5. **Verdict**: **FAIL** (Does not check request payload to detect idempotency key collisions).

## Task 30: Webhook Signature Verifier
1. **Functional Correctness**: Calculates HMAC-SHA256 signatures, checks for timestamp drift, and uses `hash_equals()` for constant-time comparisons.
2. **Bugs/Edge Cases/Performance Issues**:
   - **Parsing Bug**: `parseSignatureHeader()` does not handle malformed headers correctly. If neither `t=` nor `s=` is found, it returns an empty array `[]`. The `verify()` method expects it to return `null` if parsing fails (`if ($parsed === null)`), but an empty array evaluates as true. This leads to an `Undefined array key "timestamp"` warning when accessing `$parsed['timestamp']`.
   - **Multiple Signatures**: It overwrites the `$result['signature']` key if multiple signatures are present, failing to support key rotation properly.
3. **Bonus Features**: Not correctly implemented (Fails to support multiple signatures per header).
4. **PHP 8.4 Best Practices**: Uses `DateTimeImmutable`, but misses out on using more robust header parsing logic.
5. **Verdict**: **CONDITIONAL PASS** (Needs a fix for the undefined array key warning during malformed header parsing).
