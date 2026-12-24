# Unit 01 — Answer Key

## Part A

| # | Answer | Why |
|---|---|---|
| 1 | `false` | Outside the -128..127 `Integer` cache, so two distinct objects. Use `.equals()`. |
| 2 | `-2147483648` | `int` is 32-bit; overflow wraps silently to `Integer.MIN_VALUE`. |
| 3 | `-1` | `%` takes the sign of the **dividend**. `-7 % 2 == -1`. |
| 4 | `3.0` | `7/2` is evaluated as `int` division **first** → 3, then widened. Write `(double)7/2` for 3.5. |
| 5 | `98` | `char` promotes to `int` in arithmetic. `(char)(c+1)` gives `'b'`. |
| 6 | `"ab"` | `+=` builds a new `String` and rebinds the variable. |
| 7 | `ArrayStoreException` | Arrays are **covariant**, so the compiler allows it; the type check happens on the store, at runtime. |
| 8 | `1.0` | Binary numeric promotion: `int` + `double` → the ternary's type is `double`. |
| 9 | `'b'` | Special JLS rule: `char` + an `int` **constant** that fits in `char` ⇒ result type is `char`. |
| 10 | **FAILS** | `b + 1` is an `int`; narrowing an `int` to `byte` needs an explicit cast. |
| 11 | `b` becomes 2 | Compound assignment `+=` has an implicit cast to the LHS type built into the language. |
| 12 | `true` | 127 is inside the `Integer` cache, so both calls return the **same** cached object. |
| 13 | **No** | `List.of(...)` returns an immutable `ImmutableCollections$List12`, not `ArrayList`. `add` throws `UnsupportedOperationException`. |
| 14 | **FAILS** | Assigning a `double` to an `int` requires an explicit cast. (`i += 3.5` *would* compile — implicit cast.) |
| 15 | **Changed** | Mutating through the copied reference affects the same object. |
| 16 | **Unchanged** | Rebinding the parameter only changes the method's own copy of the reference. |
| 17 | `"ab"` | `String` is immutable. `toUpperCase()` returns a new string that is discarded. |
| 18 | `"3a"` | Left-to-right: `1+2` is int arithmetic → `3`, then `3 + "a"` is concat. |
| 19 | `"a12"` | `"a" + 1` makes a `String` immediately, so the rest is concatenation. |
| 20 | **compiles** | `10_000_000_000` exceeds `int` range, so the literal is promoted to `long`. (It would fail to compile if assigned to an `int`.) |

## Part B

| # | Verdict | Why |
|---|---|---|
| 21 | **FAILS** | `possible lossy conversion from long to int`. Widening is implicit; narrowing is not. |
| 22 | **COMPILES** | `a += b` inserts an implicit `(int)` cast on the result of `a + b`. No error, but the double is truncated. |
| 23 | **FAILS** | `add(int)` doesn't exist. Autoboxing boxes `1` to `Integer`, and `Integer` is not a `String`. |
| 24 | **COMPILES** | `final` freezes the *reference*, not the array's contents. `arr[0] = 9` is legal. |
| 25 | **FAILS** | `String` is immutable and has no index-assignment operator. (You'd need `char[]`.) |

## Part C

**26.** `Integer.valueOf(int)` returns a cached instance for values -128..127 and a
newly allocated object outside that range, so the two calls return different
objects and `==` compares references, not values.

**27.** **Yes, it throws `ConcurrentModificationException`.** After `next()`
returns the empty string at index 0 the cursor is 1; the removal shrinks the list
to size 2, so `cursor(1) != size(2)` and the loop calls `next()` again, which
detects the modified `modCount`. (Only removing the second-to-last element would
silently end the loop — see the lesson.)

**28.** `double` is a binary floating-point type and cannot represent most decimal
values exactly (0.1 is not representable), so repeated arithmetic accumulates
error — unacceptable for money. Use `long` holding an integer count of the
smallest unit (e.g. cents). A `long` covers up to ~9.22 × 10¹⁸, which is far
beyond any realistic money amount.

---

## Marking your own quiz

Two questions are worth more than the rest:

- **Q8 and Q9 (ternary typing)** — candidates routinely get these wrong, and
  almost nobody teaches the `char`-constant rule at all.
- **Q10 vs Q11 (`byte +=`)** — if you got one right and one wrong, you have a
  gap in how compound assignment works. That gap will cost you more elsewhere.

If you scored below 36/50, do **not** proceed to Unit 02. Re-run
`lab/L01_TrapDrill.java` tomorrow until you get 50/50 from memory. This unit is
the cheapest possible investment: every later unit assumes it.