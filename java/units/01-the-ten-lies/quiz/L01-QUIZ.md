# Unit 01 Quiz — The Ten Lies

**20 questions · 36 minutes · 68% to pass** (mirrors the real 1Z0-830 ratio of
1.8 min/question). Closed book. No compiler, no docs, no editor.

Write your answers in the box to the right, or on paper. Then check
`ANSWERS.md`. Be honest about your score — it drives what you review.

Score: `___/20`

| # | Question | Your answer |
|---|---|---|
| 1 | `Integer a = 1000; Integer b = 1000; a == b` → | |
| 2 | `int x = Integer.MAX_VALUE; x + 1` → | |
| 3 | `System.out.println(-7 % 2)` → | |
| 4 | `System.out.println((double)(7/2))` → | |
| 5 | `char c = 'a'; System.out.println(c + 1)` → | |
| 6 | `String s = "a"; s += "b"; s` → | |
| 7 | `Object[] o = new String[2]; o[0] = 1;` → | |
| 8 | `System.out.println(true ? 1 : 2.0)` → | |
| 9 | `System.out.println(false ? 'a' : 98)` → | |
| 10 | `byte b = 1; b = b + 1;` → | |
| 11 | `byte b = 1; b += 1;` → | |
| 12 | After autoboxing, `Integer.valueOf(127) == Integer.valueOf(127)` → | |
| 13 | `List.of("a").getClass()` is `java.util.ArrayList`? → | |
| 14 | `int i = 10; i = i + 3.5;` → | |
| 15 | A method does `param.set(0, 9)` on a `List` param; caller's list → | |
| 16 | A method does `param = new ArrayList<>()`; caller's list → | |
| 17 | `String s = "ab"; s.toUpperCase(); System.out.println(s)` → | |
| 18 | `System.out.println(1 + 2 + "a")` → | |
| 19 | `System.out.println("a" + 1 + 2)` → | |
| 20 | `long y = 10_000_000_000;` → | |

## Part B — Compile or not? (5 items, no partial credit)

Tick **COMPILES** or **FAILS** for each. These are worth 2 points each.

```java
21.  int a = 1; long b = 2; a = b;
22.  int a = 1; double b = 2.0; a += b;
23.  List<String> l = new ArrayList<String>(); l.add(1);
24.  final int[] arr = {1,2}; arr[0] = 9;
25.  String s = "x"; s[0] = 'y';
```

| # | COMPILES / FAILS | Why (one line) |
|---|---|---|
| 21 | | |
| 22 | | |
| 23 | | |
| 24 | | |
| 25 | | |

## Part C — Three short answers

26. In one sentence: why does `Integer.valueOf(128) == Integer.valueOf(128)`
    print `false`?

27. You have `List<String> l = ["", "a", "b"]` and run
    `for (String s : l) if (s.isEmpty()) l.remove(s);`
    Does it throw? Answer yes/no and give the cursor/size reason in one sentence.

28. You need to represent a money amount. Why is `double` wrong, and what is
    the correct Java type for a value under ~92 quadrillion?

---

## Scoring yourself

| Score | Verdict | Action |
|---|---|---|
| 45+/50 | Strong | Move to Unit 02. Revisit in 3 weeks. |
| 36–44 | Good | Re-run the trap drill in 3 days. |
| 26–35 | Shaky | Re-read `lesson.md` for every miss, re-run tomorrow. |
| < 26 | Not ready | Re-do the entire unit from `lab/PREDICT.md`. |

**Any wrong answer on #1, #3, #7, #8, or #9 is a red flag.** Those five are
guaranteed exam content, and they are the ones candidates most often get wrong
by pattern-matching from another language.