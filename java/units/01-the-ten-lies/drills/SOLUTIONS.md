# Unit 01 — Drill Solutions

Read **after** you have genuinely attempted each drill and run its self-checks.
Attempt-then-read is the only thing that makes this stick.

---

## D01_Ascii

```java
static char rot13(char c) {
    return (char) ('a' + (c - 'a' + 13) % 26);
}
static boolean isAsciiDigit(char c) {
    return c >= '0' && c <= '9';
}
static int hexValue(char c) {
    if (c >= '0' && c <= '9') return c - '0';
    if (c >= 'a' && c <= 'f') return c - 'a' + 10;
    return c - 'A' + 10;
}
static int letterDistance(char c1, char c2) {
    return c2 - c1;
}
static int digitCount(long value) {
    int count = 1;
    long n = Math.abs(value);
    while (n >= 10) { n /= 10; count++; }
    return count;
}
static int checksum(char[] chars) {
    int sum = 0;
    for (char c : chars) sum += c;
    return sum;
}
```

**What this drill is really about:** `c - 'a'` is `int` arithmetic because `char`
promotes to `int` in any binary numeric operation. That single fact gives you
offsets, distances, digit values and base conversion for free. PHP hides this
because PHP string offsets are one-based and `'a'` is not a number — you would
have used `ord()`. In Java the arithmetic is *native*, and you should never
reach for `String` when you mean a single code unit.

`checksum("FJFIQUERIFJVA")` is `972`, the sum of the thirteen code points. If you
expected a four-digit answer, you were probably recalling the *Java demo* where
the string is designed so the JVM's `javac` rejects a `String` that would need
escaping — the 90210 figure people quote is not this checksum. Work it out:
`70 + 74 + 70 + 73 + 81 + 85 + 69 + 82 + 73 + 70 + 74 + 86 + 65 = 972`.

---

## D02_Money

```java
static long addCents(long a, long b) {
    return a + b;
}
static long multiplyCents(long unitPriceCents, long quantity) {
    return unitPriceCents * quantity;
}
static boolean wouldOverflowLong(long a, long b) {
    return (a > 0 && b > 0 && a + b < 0)
        || (a < 0 && b < 0 && a + b > 0);
}
static String formatCents(long cents) {
    long abs = Math.abs(cents);
    String sign = cents < 0 ? "-" : "";
    return String.format("%s$%d.%02d", sign, abs / 100, abs % 100);
}
static long[] splitCents(long totalCents, int shares) {
    long base = Math.floorDiv(totalCents, shares);
    long extra = Math.floorMod(totalCents, shares);
    long[] parts = new long[shares];
    for (int i = 0; i < shares; i++) {
        parts[i] = base + (i < extra ? 1 : 0);
    }
    return parts;
}
static long sumCentsOrSignalOverflow(long... amounts) {
    long total = 0;
    for (long a : amounts) {
        if (wouldOverflowLong(total, a)) return -1;
        total += a;
    }
    return total;
}
```

Three lessons here.

**`Math.abs` before dividing.** `-50 / 100` in Java truncates toward zero, giving
`0`, and `-50 % 100` gives `-50`. Formatting the magnitude and re-attaching the
sign manually is the reliable pattern.

**`Math.floorDiv` / `Math.floorMod` instead of `/` and `%`.** For
`splitCents(-7, 3)`: plain `/` gives `-2` and `%` gives `-1`, so a naive
`base = -7/3; remainder = -7%3; if (i < remainder)` gives remainder `-1`, and
`i < -1` is never true — the extra cent silently vanishes. `floorDiv`/`floorMod`
keep the remainder non-negative, which is what makes `i < extra` correct for
negative totals. This is a genuine bug you just avoided, and it is exactly why
those two `Math` methods exist.

**The `long` trap.** Every parameter and local is `long` here. Had
`multiplyCents` taken an `int` unit price and multiplied by an `int` quantity,
the multiplication would have happened in 32-bit `int` and overflowed *before*
the widening to `long`. Widening happens after the arithmetic, not before. If
you get nothing else from this course, remember: **`long` at the top of the
call chain, or the whole chain is `int`.**

---

## D03_Dedupe — the bug analysis you were asked to write

| Bug | What it does | Why it is wrong | Failing input |
|---|---|---|---|
| **A** `==` on `Integer` | Dedupe by reference | References differ outside the cache | `[1000, 1000]` → returns `[1000, 1000]` |
| **B** `HashSet` + ordered output | Claims to dedupe preserving order | `HashSet` has no defined iteration order, so `List` output is not input order | `[1, 2, 3, 4, 5]` → `[1, 2, 3, 4, 5]` but `[9, 8, 7, 6, 5, 4, 3, 2, 1, 100]` scatters |
| **C** `==` on `String` | Dedupe by reference | Two equal literals from two places need not be the same object | `new String("x"), "x"` → duplicates survive |
| **D** adjacent-only | Removes runs of equals | Silently conflates "dedupe" with "collapse runs" | `[1, 2, 1]` → keeps `[1, 2, 1]`, should be `[1, 2]` |

Bug B is the subtle one. It produces *correct results*, just in a different
order than you promised. It never throws, never logs, passes a casual test with
small sequential integers, and will one day corrupt an export file.

**Confirming the bugs fail.** Run these before reading further:

```java
D03_Dedupe.dedupeIntsBroken(Arrays.asList(1000, 1000));   // [1000, 1000]
D03_Dedupe.dedupeStringsBroken(Arrays.asList(new String("x"), "x")); // [x, x]
D03_Dedupe.removeAdjacentOnlyBroken(Arrays.asList(1, 2, 1));       // [1, 2, 1]
```

**Correct implementations:**

```java
static List<Integer> dedupeOrdered(List<Integer> input) {
    return new ArrayList<>(new LinkedHashSet<>(input));
}

static List<String> dedupeOrderedStrings(List<String> input) {
    return new ArrayList<>(new LinkedHashSet<>(input));
}

static <T, K> List<T> dedupeBy(List<T> input,
                              java.util.function.Function<T, K> keyFn) {
    Set<K> seen = new LinkedHashSet<>();
    List<T> out = new ArrayList<>();
    for (T item : input) {
        if (seen.add(keyFn.apply(item))) out.add(item);
    }
    return out;
}

static List<Integer> adjacentDedup(List<Integer> input) {
    List<Integer> out = new ArrayList<>();
    for (Integer v : input) {
        if (out.isEmpty() || !out.get(out.size() - 1).equals(v)) out.add(v);
    }
    return out;
}

static java.util.Map<String, Integer> counts(List<String> input) {
    java.util.Map<String, Integer> m = new java.util.LinkedHashMap<>();
    for (String s : input) m.merge(s, 1, Integer::sum);
    return m;
}
```

Two things worth stealing:

**`LinkedHashSet` is the tool for this entire class of problem.** It gives you
dedupe *and* insertion order in one line. `HashSet` dedupes but scrambles order;
`TreeSet` dedupes and sorts, which is a different promise. Choose deliberately.

**`seen.add(key)` returns a boolean** — true when the element was *newly added*.
That single call replaces the entire nested-loop "have I seen this?" search with
an O(1) hash lookup. This is the real lesson of the drill: the naive version is
O(n²), and the fix is not "be more careful with `equals`", it is "let a set do
its job." You will write this exact pattern in Unit 05 with streams.

`dedupeBy` is the generic template. `dedupeBy(["cat","dog","ox","pig"], length)`
returns `[cat, ox]` — "cat" and "dog" share length 3, so the first wins and "dog"
is dropped; then "ox" is length 2 and new, "pig" is length 3 and seen. You will
reuse this exact template for `distinctByKey` on a stream in Unit 07.

---

## D04_Explain — the reasoning behind the surprises

**#1, #2** `int` arithmetic is 32-bit and wraps. `Integer.MIN_VALUE - 1` overflows
past the bottom and wraps to `MAX_VALUE`. No exception is possible here: the JVM
cannot detect your intent.

**#3, #4** `(byte) 200` and `(short) 40000` truncate to the low 8/16 bits.
`200 = 0xC8`; as a signed byte that is `-56`. `40000 = 0x9C40`; as a signed short
that is `-25536`.

**#7** `(char)('z' + 1)` is `{` — the next character, not an overflow. `z` is 122,
+1 is 123, which is `{`.

**#13** `b *= 2` where `b` was 10: compound assignment casts back to `byte`, so
`b` becomes 20, and `20 + 1 = 21`. Note the multiplication itself happened in
`int` and only the *assignment* was narrowed.

**#15, #16** The two `==` rules. `Integer 130 == 130` is `false` (two objects,
outside the cache). But `Integer vs int` is `true`, because the unboxing
conversion makes one side a primitive, so `==` falls back to **numeric**
comparison. This asymmetry is a reliable exam question and a genuine source of
production bugs.

**#18** `Long` behaves **identically to `Integer` for small values**:
`Long.valueOf(127L) == Long.valueOf(127L)` is `true` and `128L` is `false`. `Long`
also caches -128..127. (The cache differs by type — `Character` and `Boolean`
cache *all* values, `Short`/`Byte` cache all, `Integer`/`Long` cache -128..127 —
but `Integer` and `Long` behave the same way, which is the point being tested.)

**#20** `true ? 'a' : null` → `'x'` in the actual run, and its type is `char`. With
a `null` third operand there is no numeric promotion, so the result type is the
type of the second operand. Assigning that to `Object` yields a `Character`.

**#22** `true ? 'x' : null` has type `char`, so if you assigned it to `String` it
would **not compile**.

**#23, #24** `oa.length` is 3. `oa.getClass().getSimpleName()` is `"String[]"`,
not `"Object[]"` — the array's runtime type is the *component* type it was
created with, and that is what `ArrayStoreException` reports. This is the
covariance trap in full: the variable type (`Object[]`) and the runtime type
(`String[]`) are different, and only the latter decides what you may store.

**#26** `s += "cd"` then `s` is `"abcd"`. `s` was `"ab"`.

**#28** `(char)('a' + 'b')` prints a mangled character. `'a' + 'b'` is
`97 + 98 = 195` as an `int`; casting 195 to `char` is **not** `'a'+'b'`, it is
the UTF-16 code unit 195. Meanwhile **#29** `'a' + 'b'` without the cast is `195`.
This pair is a favourite, because the cast looks like it is concatenating letters.

**#31** Colon-switch fallthrough: `case 2` adds 2, then falls through to
`case 3` and adds 4 → `6`. Omitting `break` in a colon-style `switch` is one of the
most tested exam behaviours. (Arrow-form `switch` has no fallthrough at all —
#30 gives `2`.)

**#32** `int q = 100; q += 3.9` → `103`. `100 + 3.9 = 103.9`, then the implicit
cast to `int` truncates to `103`. Compiles cleanly, loses the fraction, no warning.

**#33, #34** The `Integer` cache bounds are exactly inclusive:
`-128 == -128` is `true`, `-129 == -129` is `false`.

### Written questions

**W1.** `valueOf` returns a cached instance for -128..127 and a fresh allocation
outside it. 130 is outside, so two calls yield two distinct objects, and `==`
compares references.

**W2.** Yes — `Long` has the same behaviour for the same range (verified:
`127L` → `true`, `128L` → `false`, `130L` → `false`). `Long` also caches
-128..127. The *guarantee* is per-class though: only `Boolean`, `Character`,
`Byte`, `Short` are documented to cache their entire range, while `Integer` and
`Long` document -128..127. Never rely on boxing identity for correctness — use
`.equals()`.

**W3.** Because arrays are **covariant**: a `String[]` *is-a* `Object[]`, so the
assignment is legal by the subtyping rules. Because of that same covariance the
compiler has no way to know what you will store, so it defers the check. At
runtime `ArrayStoreException` is thrown at the moment of the storing write.

**W4.** JLS 15.25: if one branch is `char` and the other is an `int` **constant
expression** whose value is representable in `char`, the conditional's type is
`char`. A plain `int` variable is not a constant expression, so ordinary binary
numeric promotion applies and the result is `int`.

**W5.** `103`. `q + 3.9` is `double`, and compound assignment implicitly casts
the result back to `int`, truncating toward zero. The JLS defines `x op= y` as
`x = (T)((x) op (y))`.

**W6.** **Throws.** Cursor is at 1 after returning index 0; `remove` shrinks the
list to size 2; `hasNext()` is `cursor != size` → `1 != 2` → true → `next()` runs
the `modCount` check and throws.

**W7.** *(a)* `Integer 1000 == 1000` — because it *looks* like it should be true
and it silently works for all small test values, so nobody catches it until
production sees a value above 127.

---

## D05_MinimalParser

**Read this only after your implementation passes all 17 self-checks.** If you are
stuck on the quoted-field escaping, the hint is in the "unterminated quote" tests
at the bottom: they tell you the spec is stricter than you assumed.

A correct approach keeps a `StringBuilder` for the current field and a
`boolean inQuotes` flag:

```java
public static List<String> parse(String line) {
    List<String> out = new ArrayList<>();
    StringBuilder cur = new StringBuilder();
    boolean inQuotes = false;
    int i = 0;
    int n = line.length();

    while (i < n) {
        char c = line.charAt(i);

        if (inQuotes) {
            if (c == '"') {
                if (i + 1 < n && line.charAt(i + 1) == '"') {
                    cur.append('"');
                    i += 2;                       // consume BOTH quotes
                    continue;
                }
                inQuotes = false;
                i++;
            } else {
                cur.append(c);
                i++;
            }
        } else {
            if (c == '"' && cur.length() == 0) {   // quote-opener only at field start
                inQuotes = true;
                i++;
            } else if (c == ',') {
                out.add(cur.toString());
                cur.setLength(0);
                i++;
            } else {
                cur.append(c);
                i++;
            }
        }
    }

    if (inQuotes) throw new IllegalArgumentException("unterminated quote");
    out.add(cur.toString());
    return out;
}
```

### Why this drill is harder than it looks

**`i += 2` inside the escape branch.** When you see `""` inside a quoted field,
consume **both** characters and append **one**. Forgetting the `continue` is the
single most common bug, and it passes every test that has no escaped quote.

**The quote-opener rule, which is the genuinely hard part.** A naive
implementation treats *every* `"` as a state toggle. That passes `"a,b",c` and
`"a""b"`, then **fails the `a"b` self-check** — that check exists precisely to
catch it. The spec says a `"` only *opens* a quoted region at the **start of a
field**; anywhere else it is a literal character. Hence the guard
`c == '"' && cur.length() == 0`. Without it, `a"b` opens a region that never
closes and throws `IllegalArgumentException` instead of yielding one field. If
your version throws on `a"b`, this is your bug — not a bad test.

**The three off-by-one traps, all at the array edge.**
1. The escape check `i + 1 < n` must not read past the end. That guard is exactly
   what makes `"a""` (trailing escape, unterminated) throw rather than throw
   `StringIndexOutOfBoundsException` — the spec demands `IllegalArgumentException`,
   so you must not crash with the wrong exception type.
2. `while (i < n)`, not `i <= n` — `charAt(n)` is out of bounds.
3. The **final** `out.add(cur.toString())` after the loop is what produces the
   last field. Forget it and `parse("solo")` returns an empty list. This is the
   bug that makes an off-by-one so common here.

**`""` is one empty field, not zero fields.** The loop body never executes, then
the trailing add runs once. Correct without a special case — but only if you
remembered the trailing add.

**`StringBuilder.setLength(0)` rather than reassignment.** Reassigning
`cur = new StringBuilder()` works too and is arguably clearer; the point is to be
deliberate, because `+=` on a `String` here would be O(n²) across all fields.

**Runtime check:** `parse("a,")` → `["a", ""]`, and `parse(",")` → `["", ""]`.
The empty input case falls out of the trailing add, which is the most satisfying
kind of correctness.

### The transferable lesson

Unit 07 will rebuild this parser with `IntStream` and
`String.chars()` to show you the functional version. Doing it first with an
explicit index means you will *understand* why the stream version needs a state
flag and a `Spliterator`, instead of cargo-culting it.