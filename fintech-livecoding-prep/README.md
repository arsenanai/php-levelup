# Fintech LiveCoding Prep — Senior PHP Engineer Level 3

30 curated live coding tasks designed to simulate interviews at top fintech companies (Adyen, Stripe, Revolut, Plaid, Coinspaid, Online Payment Platform, etc.). Each task is calibrated for Senior Engineer Level 3 difficulty — practical, testable in ~45 minutes, and fintech-relevant.

## Structure

```
task-XX/
├── TASK.md       — Problem statement, requirements, bonus, evaluation criteria
├── solution.php  — Your implementation goes here
└── tests/
    └── TaskXXTest.php  — PHPUnit test skeleton
```

```bash
composer install                      # install dependencies
composer test                         # run all tests
composer t 01                         # run task 01 tests (simplified)
composer t 5                          # single-digit auto-pads to Task05
```

---

## Category 1: Algorithms & Data Structures (01–08)

| # | Task | Core Concept | Fintech Context |
|---|------|-------------|-----------------|
| 01 | [Transaction Velocity Alerting](task-01/TASK.md) | Sliding Window + Deque | CNP fraud detection |
| 02 | [BIN Routing Trie](task-02/TASK.md) | Trie, Longest-Prefix Match | Card → gateway routing |
| 03 | [Ledger Order Matching Engine](task-03/TASK.md) | Min/Max Heap (SplPriorityQueue) | Currency exchange book |
| 04 | [Fraud Ring Detection via Graph Cycle](task-04/TASK.md) | Directed Graph, DFS | AML, circular money flow |
| 05 | [Fee Tier Interval Tree](task-05/TASK.md) | Interval Tree, BST | Cross-border fee calculation |
| 06 | [Card Vault Auto-complete](task-06/TASK.md) | Trie + Ranking | Merchant search |
| 07 | [Merge Reconciliation Intervals](task-07/TASK.md) | Interval Merge, Sort | Processor downtime aggregation |
| 08 | [Consistent Hashing for Shards](task-08/TASK.md) | Consistent Hashing | Wallet DB sharding |

## Category 2: Race Conditions & Concurrency (09–14)

| # | Task | Core Concept | Fintech Context |
|---|------|-------------|-----------------|
| 09 | [Distributed Lock Manager](task-09/TASK.md) | Redis Redlock, Lua | Concurrent withdrawal safety |
| 10 | [Atomic Multi-Wallet Transfer](task-10/TASK.md) | Lock Ordering, Deadlock Prevention | Inter-account transfer |
| 11 | [Optimistic Concurrency Ledger](task-11/TASK.md) | Version Numbers, OCC | Low-contention ledger writes |
| 12 | [Bank Payout Rate Limiter](task-12/TASK.md) | Semaphore Pattern | Bank API connection limiting |
| 13 | [Pessimistic Locking Wallet Repo](task-13/TASK.md) | SELECT FOR UPDATE | High-contention debit safety |
| 14 | [Async Ledger Batch Queue](task-14/TASK.md) | Per-account Sequential Queue | Worker pool ordering |

## Category 3: Financial Domain Modeling (15–20)

| # | Task | Core Concept | Fintech Context |
|---|------|-------------|-----------------|
| 15 | [Double-Entry Bookkeeping](task-15/TASK.md) | Accounting Equation | General ledger |
| 16 | [Immutable Hash Chain Ledger](task-16/TASK.md) | SHA-256 Chain, Tamper Evidence | Audit trail |
| 17 | [Fee & FX Pipeline](task-17/TASK.md) | Chain of Responsibility | Payment fee calculation |
| 18 | [Payment State Machine](task-18/TASK.md) | Finite State Machine | Payment intent lifecycle |
| 19 | [Subscription Billing Engine](task-19/TASK.md) | Proration, Dunning | SaaS recurring billing |
| 20 | [Multi-Currency Wallet](task-20/TASK.md) | Money Value Object, BCMath | Cross-currency balances |

## Category 4: System Design Low-Level (21–25)

| # | Task | Core Concept | Fintech Context |
|---|------|-------------|-----------------|
| 21 | [Token Bucket Rate Limiter](task-21/TASK.md) | Token Bucket Algorithm | API rate limiting |
| 22 | [Payment Gateway Router](task-22/TASK.md) | Strategy Pattern, Failover | Multi-gateway orchestration |
| 23 | [Webhook Dispatcher](task-23/TASK.md) | Exp Backoff + Jitter | Merchant notification |
| 24 | [Weighted Round-Robin LB](task-24/TASK.md) | Weighted Round-Robin | API endpoint distribution |
| 25 | [Circuit Breaker](task-25/TASK.md) | Circuit Breaker Pattern | Bank API resiliency |

## Category 5: SQL & Database (26–28)

| # | Task | Core Concept | Fintech Context |
|---|------|-------------|-----------------|
| 26 | [Category Rollup CTE](task-26/TASK.md) | Recursive Tree + Aggregation | MCC hierarchy reporting |
| 27 | [Running Balance Window](task-27/TASK.md) | SUM OVER (ORDER BY) | Account statement |
| 28 | [Deadlock Retry Handler](task-28/TASK.md) | Exp Backoff, SQLSTATE 40001 | Concurrent DB operations |

## Category 6: Security & Idempotency (29–30)

| # | Task | Core Concept | Fintech Context |
|---|------|-------------|-----------------|
| 29 | [Idempotent API Middleware](task-29/TASK.md) | Key-based Dedup, Cache | Payment retry safety |
| 30 | [Webhook Signature Verify](task-30/TASK.md) | HMAC-SHA256, Replay Protection | Incoming webhook auth |

---

## How To Use This Repo

1. **Pick a task from any category** — start with a weaker area.
2. **Read TASK.md** — understand the problem, constraints, and evaluation criteria.
3. **Implement in solution.php** — aim for clean OOP, no comments needed.
4. **Write tests** — the skeleton is there; extend it with real assertions.
5. **Run tests**: `vendor/bin/phpunit --testdox --filter TaskXX`
6. **Review against evaluation criteria** in TASK.md.

## Sources & References

Tasks are synthesized from actual interview experiences shared at:
- [Adyen Interview Process (TechPrep)](https://www.techprep.app/blog/adyen-interview-process)
- [Revolut Interview Process (TechPrep)](https://www.techprep.app/blog/revolut-interview-process)
- [Plaid Interview Process (TechPrep)](https://www.techprep.app/blog/plaid-interview-process)
- [Stripe System Design Guide (Exponent)](https://www.tryexponent.com/blog/stripe-system-design-interview)
- [Robinhood Interview Process (TechPrep)](https://www.techprep.app/blog/robinhood-interview-process)
- [Senior PHP Interview Guide (Nazar Boyko)](https://www.nazarboyko.com/articles/senior-php-interview-guide)
- [Distributed Order Processing System (GitHub)](https://github.com/AbdouShalby/Distributed-Order-Processing-System)
- [Distributed Locking Deep Dive (GitHub)](https://github.com/AbdouShalby/Distributed-Locking-Deep-Dive-Lab)
- [Tebex PHP Tech Task (GitHub)](https://github.com/tebexio/php-tech-task)
- [Crypto Balance Manager (Medium)](https://medium.com/@bugfix666/building-a-reliable-crypto-balance-manager-using-laravel-d498499e5571)
- [SDE Interview Q&A (Johnny Mai)](https://sirjohnnymai.com/blog/revolut-sde-sde-interview-qa-2026/)
