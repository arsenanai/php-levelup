# Java From Scratch — Offline Course Roadmap

**Target:** Oracle Certified Professional, Java SE 21 Developer (**1Z0-830**)
**Also satisfies:** "latest LTS" — you will build on **Java 25** while compiling
against the Java 21 language/API surface.
**Format:** 13 units, ~150 focused hours, three phases with hard gates.
**Rule:** no AI, no internet, no IDE dependency. Only `javac` and `java`.

---

## Why this course is not a generic Java course

You already write PHP. A course that teaches you `if` statements for 40 hours
will bore you and, worse, will let you coast on pattern-matching — which is
exactly how people fail this exam.

So the design principle is:

> **Attack the priors, then exploit them.** Teach the ~10 places where PHP
> intuition is actively wrong, then use your existing OOP and language-design
> knowledge to move very fast through material that is genuinely new.

Everything that is *the same* in Java and PHP gets compressed into a "bridge"
note. Everything that *differs* gets a trap drill, because that is where exam
points and production bugs live.

**The exam you are preparing for is hostile:**

| Property | Value |
|---|---|
| Questions | 50 multiple choice |
| Time | 90 minutes |
| Pace | **1.8 minutes per question** |
| Pass mark | 68% |
| IDE / compiler / docs | **None.** All three are unavailable. |

That last row is the whole reason for the "predict before you run" discipline in
Unit 01. You cannot "let me just try it" on exam day. Fast mental simulation is
the skill being trained, and it has to be trained explicitly.

---

## Toolchain decision (settled, not revisited)

| Choice | Reason |
|---|---|
| **JDK 25** (latest LTS) as the runtime | Java 21's permissive licence ends Sept 2026. JDK 25 has Premier Support to Sept 2030. |
| `javac --release 21` for all course code | Mirrors the 1Z0-830 environment exactly. Shields you from JDK 25 preview features (primitive patterns are still 3rd preview). |
| **No Maven. No Gradle. No JUnit.** | `~/.m2` is empty on this machine, so Maven cannot resolve anything offline. Plain `javac` cannot break. |
| Single-file source launcher (`java Foo.java`) | JEP 330. Zero build step, zero dependencies. |
| Answers in plaintext, gated by an auditable ledger | Cryptography cannot hide anything from you on your own machine. Pretending otherwise is theatre. Self-discipline + a visible record is the honest mechanism. |

> `SequencedCollection` and virtual threads — both exam targets — work fine under
> `--release 21`. Verified on this machine.

---

## Phase A — Foundations (Units 01–04, ~45h)

*Goal: eliminate every PHP-shaped wrong assumption, and reach fluency with the
compiler as an ally.*

| Unit | Title | Exam domains | Why you need it |
|---|---|---|---|
| **01** | **The Ten Lies Your PHP Brain Is Telling You** | Data Types; Controlling Program Flow | The highest-yield 90 minutes in the entire course. 10 verified traps: pass-by-value, `==` vs `equals`, the `Integer` cache, silent `int` overflow, truncation, `char`-is-a-number, `String` immutability, array covariance, ternary typing, the `ConcurrentModificationException` rule. |
| **02** | Records, Sealed Types, and Exhaustiveness | Object-Oriented Approach | Java 16–21's core design move. `sealed` + pattern-matching `switch` let the **compiler prove** your `switch` is complete — a guarantee PHP cannot give you. Teaches you to model closed hierarchies. |
| **03** | Inheritance, Interfaces, and the Default-Method Trap | Object-Oriented Approach | Where Java is *not* PHP: no multiple class inheritance, `default` method conflict resolution, `super.method()` required, abstract-vs-interface. |
| **04** | Exceptions as a Type System | Handling Exceptions | PHP has one exception hierarchy. Java distinguishes **checked** from **unchecked**, which changes your API design. try-with-resources, suppression, multi-catch. |

**Gate A:** ≥ 45/50 on the Unit 01 trap drill *from memory*, and ≥ 68% on the
Phase A mock. If you cannot simulate these mentally, nothing later will stick.

---

## Phase B — The Exam Core (Units 05–11, ~75h)

*Goal: full 1Z0-830 domain coverage. This is where most of the 50 questions live.*

| Unit | Title | Exam domains | Why you need it |
|---|---|---|---|
| **05** | Collections and Their Contracts | Arrays & Collections | The single largest and most-missed domain. `HashMap` treeification, `equals`/`hashCode` contracts, mutability, `List.of` vs `Collections.unmodifiableList`, fail-fast iterators, `Iterator.remove`. |
| **06** | Generics, Erasure, and PECS | Arrays & Collections | Where PHP's total lack of generics becomes a real handicap. Erasure, bridge methods, wildcards, unbounded vs bounded, no primitive generics, heap pollution. |
| **07** | Lambdas and the Stream API | Streams & Lambdas | `stream()` is lazy, single-use, and parallel by default *can be wrong*. Collectors, `Optional`, method references vs lambdas, `map` vs `flatMap`. |
| **08** | java.time | Data Types | PHP's `DateTime` is genuinely weaker. `LocalDate` vs `Instant` vs `ZonedDateTime`, DST gaps, monotonic clocks, `Period` vs `Duration`. |
| **09** | Concurrency Part 1: Threads and Locks | Concurrency | `synchronized`, `volatile`, the Java Memory Model, happens-before, `ThreadLocal`, deadlock. Virtual threads arrive in Unit 10. |
| **10** | Concurrency Part 2: Executors and Virtual Threads | Concurrency | `ExecutorService` shutdown semantics, `CompletableFuture` exception propagation, structured concurrency, **virtual threads** (a 1Z0-830-specific addition). |
| **11** | I/O, NIO.2, and Serialization | Java IO | Streams vs Readers/Writers, explicit charsets, try-with-resources on real resources, `ObjectInputStream` hazards, `Path` normalisation. |

**Gate B:** weighted readiness ≥ 75% across all domains, with **Generics and
Concurrency ≥ 85%** — those are the two that reliably sink candidates.

---

## Phase C — Packaging and the Gauntlet (Units 12–13, ~30h)

| Unit | Title | Exam domains | Why you need it |
|---|---|---|---|
| **12** | The Module System (JPMS) | Packaging & Deploying | `module-info.java`, `requires`/`exports`/`opens`, strong encapsulation, `--add-opens`. Small exam weight, tiny content, free marks if you learn it. |
| **13** | **The Gauntlet + Final Mocks** | All | 20 hard problems under time pressure. 3 full 50-question mocks in strict 90-minute conditions. The 7-day cram plan. |

**Gate C:** ≥ 68% on three separate full-length mocks, taken with a real timer
and no notes.

---

## The 20-problem Gauntlet (Unit 13)

Tiers, with **EXAM_CORE** first — those map directly to objectives.

**Tier 4 · EXAM_CORE (10)** — must ship:
1. Virtual thread starvation — why `synchronized` pins a carrier thread.
2. `SequencedCollection` reversal over `LinkedHashSet` and `LinkedHashMap`.
3. Exhaustive `switch` over a `sealed` hierarchy; break it by adding a record.
4. Autoboxing overload ambiguity: `go(int)` / `go(Integer)` / `go(Long)` with a `short`.
5. Static hiding vs instance overriding, plus `super::method` references.
6. Effectively-final capture: mutating array *contents* vs *reference* in a lambda.
7. Enum singleton mutability and why it is a memory-model disaster.
8. Raw types causing heap pollution and a deferred `ClassCastException`.
9. JPMS `provides`/`uses` with a hand-rolled `ServiceLoader` plugin.
10. `ZonedDateTime` arithmetic across a DST gap and an overlap.

**Tier 4 · TRANSFERABLE (6)** — real skill, no exam mapping:
11. Thread-safe LRU cache without `ConcurrentHashMap` (`ReentrantReadWriteLock`).
12. Reflective DI container with singleton/prototype scopes.
13. Token-bucket rate limiter on atomics.
14. Custom `Collector` for sliding windows.
15. Fork/Join merge sort via `RecursiveTask`.
16. Reactive scheduler on `ForkJoinPool` + `CompletableFuture`.

**Tier 4 · SPIRE (4)** — only if time remains:
17. A* maze solver over a parsed text grid.
18. MPMC bounded queue on `Condition`.
19. Dynamic-proxy method interceptor.
20. Memory-mapped key-value store over `MappedByteBuffer`.

---

## The PHP → Java bridge

Unit 01 opens with the ten lies. A growing reference lives at
`units/01-the-ten-lies/lesson.md`; the condensed table will move to
`units/00-bridge/` once Unit 02 lands. Highest-value rows:

| PHP | Java reality |
|---|---|
| `function f(&$x)` reference params | **None.** Everything is pass-by-value; you get a copy of the *reference*. |
| `$a == $b` deep-compares arrays | `==` on objects is reference identity. Use `.equals()`. |
| `$a['k'] = 1` on any array | Java has three unrelated things: `int[]`, `List<T>`, `Map<K,V>`. Arrays are fixed-length and covariant. |
| 64-bit ints that promote to float | `int` is a fixed 32-bit box that **wraps silently**. |
| `$s .= "x"` mutates in place | `String` is immutable. `+=` creates a new object. |
| `'a' + 1` needs `ord()` | `char` *is* a number. `'a' + 1 == 98`. |
| Weak typing coerces silently | The compiler refuses. That is a feature. |
| Traits for code reuse | Interfaces with `default` methods; no trait, no conflict diamond. |
| One exception hierarchy | **Checked** vs **unchecked**, which constrains your signatures. |
| `static::` late static binding | **No equivalent.** Closest is `Class.getMethod()` reflection. |

---

## How each unit works

```
units/NN-slug/
├── lesson.md          the teaching
├── lab/
│   ├── LNN_TrapDrill.java    runnable predictions
│   └── PREDICT.md            your answers, written BEFORE running
├── drills/            graded coding problems + SOLUTIONS.md
└── quiz/              20-question timed quiz + answer key
```

Working loop, per unit:

1. Read `lesson.md`.
2. **Fill in `PREDICT.md` before running anything.** Wrong predictions are the
   most valuable output — they localise the exact wrong instinct.
3. Run the drill. Reconcile every mismatch against a language rule.
4. Solve the drills. Consult `SOLUTIONS.md` only after a real attempt.
5. Take the quiz closed-book under a timer.

```bash
./jc log 01 46      # record mastery
./jc today          # what is due for spaced repetition right now
./jc status         # per-domain readiness
```

**Never skip step 2.** Passive reading is the single largest failure mode of
self-directed study, and it is the one thing a course like this cannot detect
for you. The prediction sheet exists to make skipping impossible.

---

## Ground rules

1. **Predict, then run.** Every time, without exception.
2. **A wrong prediction beats a right one.** It shows you where the gap is.
3. **Explain, don't memorise.** "Because `Integer` caches -128..127" survives
   review. "Remember `==` is weird" does not.
4. **Never open `SOLUTIONS.md` before attempting.** You are training retrieval,
   not recognition.
5. **If you get a quiz question wrong, re-derive it.** Close the answer, work it
   out again from first principles, then check.
6. **Budget 1.8 minutes per exam question.** Practice at that pace or the exam
   will surprise you.

---

## Adjusting the pace

This is ~150 focused hours. Estimate honestly:

- **4–6 months** at 6–8 h/week — the recommended pace. Sustainable alongside work.
- **6–10 weeks** at ~15 h/week — fast, higher retention risk.
- **2–3 months** — aggressive; expect thinner coverage of Units 09–10
  (concurrency), which is exactly where you do not want thin coverage.

If you need to compress, cut **Unit 08 (java.time)** to reading-only and squeeze
Unit 02, because those are the lowest exam-weight units. **Never** cut Units 05,
06 or 10 — they are the exam's centre of gravity.