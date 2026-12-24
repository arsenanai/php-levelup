# L01 Prediction Sheet

**Rule: fill this in BEFORE you run `L01_TrapDrill.java`.**

```
java units/01-the-ten-lies/lab/L01_TrapDrill.java
```

A wrong prediction is worth more than a right one. It tells you *exactly* which
PHP instinct to delete. Do not peek at `lesson.md` section marked "verified" until
you have committed every line below.

| # | Expression | Your prediction |
|---|---|---|
| 1a | `Box b = new Box(1); reassignBox(b); b` | |
| 1b | then `mutateBox(b)` | |
| 1c | `List` after `pushTo(list)` | |
| 2a | `Integer 127 == 127` | |
| 2b | `Integer 128 == 128` | |
| 2c | `Integer 128 .equals 128` | |
| 2d | `"java" == "ja"+"va"` | |
| 2e | `"java" == new String("java")` | |
| 2f | `"java".equals(new String("java"))` | |
| 3a | `Integer.MAX_VALUE` | |
| 3b | `Integer.MAX_VALUE + 1` | |
| 3c | `Integer.MIN_VALUE` | |
| 3d | `Integer.MIN_VALUE - 1` | |
| 3e | `(long)Integer.MAX_VALUE + 1` | |
| 3f | `Integer.parseInt("2147483648")` | |
| 4a | `7 / 2` | |
| 4b | `-7 / 2` | |
| 4c | `7 / -2` | |
| 4d | `-7 % 2` | |
| 4e | `7 % -2` | |
| 4f | `-7 % -2` | |
| 4g | `7.0 / 2` | |
| 4h | `(double)(7 / 2)` | |
| 4i | `7 / 2.0` | |
| 4j | `Math.floorDiv(-7, 2)` | |
| 4k | `Math.floorMod(-7, 2)` | |
| 5a | `char c='a'; p(c)` | |
| 5b | `c + 1` | |
| 5c | `(char)(c + 1)` | |
| 5d | `"" + c` | |
| 5e | `c == 97` | |
| 5f | `Character.isLetter(c)` | |
| 5g | `'z' - 'a'` | |
| 6a | `String s="count:"; String s2=s; s2+="42"; s` | |
| 6b | `s2` | |
| 6c | `append(s)` | |
| 7a | `Object[] o = new String[2]; o.length` | |
| 7b | then `o[0] = Integer.valueOf(7)` | |
| 7c | `String[].class` assignable to `Object.class`? | |
| 7d | same assignment, exception name | |
| 8a | `String.valueOf(42)` | |
| 8b | `String.valueOf('c')` | |
| 8c | `"n=" + 42` | |
| 8d | `"n=" + 'c'` | |
| 8e | `"n=" + 42 + 'c'` | |
| 8f | `"n=" + (String)null` | |
| 8g | `'a' + "bc"` | |
| 8h | `'a' + "bc" == "abc"` | |
| 9a | remove index 1 via `Iterator.remove()` | |
| 9b | remove index 1 via `List.remove()` | |
| 9c | remove index 2 via `List.remove()` | |
| 9d | remove index 0 via `List.remove()` | |
| 9e | remove index 3 via `List.remove()` | |
| 10a | `true ? 1 : 2.0` | |
| 10b | `false ? 'a' : 98` | |
| 10c | `false ? 'a' : intVar(98)` | |
| 10d | `false ? 'a' : 98 + 1` | |

## Confidence log

After running, score yourself. Be honest — this number drives your review queue.

| Score | Meaning | What to do |
|---|---|---|
| 50/50 | Certified instinct. | Move on. Revisit in 3 weeks. |
| 44–49 | Good. | Re-run in 3 days. |
| 36–43 | Sloppy. | Re-read the matching "Lie" in `lesson.md`, re-run tomorrow. |
| < 36 | Danger. | Re-read the whole lesson, then re-do this drill from scratch. |

**Items you got wrong** (list the numbers):

```

```

---

### The five questions that actually matter

Answer these in one line each. If any takes you more than 10 seconds to answer
from memory, that is an exam-day time loss.

1. Why is `Integer 128 == 128` false but `Integer 127 == 127` true?

2. A method takes a `List` and calls `list.clear()`. Does the caller see it? Why?

3. What is the result type of `true ? 1 : 2.0`, and why does that matter?

4. Removing the *last* element during iteration: CME or not? Removing the
   *second-to-last*? Explain the rule in terms of what `ArrayList.Itr.next()`
   actually checks.

5. You need `long`. Why is `int x = 10_000_000_000;` not the answer, and what
   happens if you write `long y = 10_000_000_000;`?

```