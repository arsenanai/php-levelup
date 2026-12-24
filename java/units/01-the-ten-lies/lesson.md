# Unit 01 — The Ten Lies Your PHP Brain Is Telling You

> **Exam mapping:** Oracle OCP Java SE 21 Developer (1Z0-830) — *Working with Java
> Data Types* + *Controlling Program Flow*. Roughly 20% of the exam lives in
> exactly the material in this unit, and it is the 20% candidates score worst on
> because "I already know programming."
>
> **Prerequisites:** none. **Time:** 90 minutes. **Deliverable:** a filled-in
> `lab/PREDICT.md` with fewer than 6 errors.

---

## Why this unit exists

You have written PHP for years. You know variables, loops, functions, classes,
exceptions, arrays. A generic Java course would spend 40 hours teaching you
`if` statements and primitive declarations, and you would disengage within a
day.

That would be a waste, because **the danger for you is not that Java is hard. It
is that Java is familiar and you will pattern-match your way into wrong
answers.** Java looks like PHP. It is not. Every single question you get wrong
on the real exam will trace back to an assumption you carried over instead of
something you actually verified.

So this unit does not teach you programming. It **attacks your priors.** Ten
beliefs you currently hold are wrong, and each one will cost you exam points.

### The honest truth about the exam

1Z0-830: **50 multiple-choice questions, 90 minutes, 68% to pass.**
That is **1.8 minutes per question**. No IDE, no compiler, no Java documentation.

You cannot "just try it" on exam day. The only thing that will carry you is
**fast, accurate mental simulation of the compiler and the runtime.** That is a
trainable skill, and it is exactly what the drill in `lab/` trains.

---

## Lie 1 — "Java passes objects by reference"

This is the single most repeated Java myth on the internet, and it is false.

**Java passes *everything* by value.** When you pass an object, the *reference*
is copied. You get your own copy of the pointer, not the pointer.

```java
static void reassignBox(Box b) {
    b = new Box(999);          // points MY copy of the ref at a new Box
}
static void mutateBox(Box b) {
    b.v = 999;                 // reaches THROUGH my copy of the ref
}
```

```java
Box b = new Box(1);
reassignBox(b);   // b is still Box(1)
mutateBox(b);     // b is now Box(999)
```

Verified output:
```
1a Box after reassignBox    => Box(1)
1b Box after mutateBox      => Box(999)
```

**Why the confusion is natural:** in PHP, `function f(&$x)` gives you a real
reference, and reassigning inside the function *does* change the caller. So your
instinct says "I modified the pointer, therefore the caller sees it." Java never
gives you `&`. There is no pass-by-reference in Java. Ever.

The mental model that always works:

> **Every parameter is a copy. For objects, the copy is of the address.**

Which means exactly two things are possible:
- **Mutate through the reference** → caller sees it. (because you followed your
  own copy of the address to the same object)
- **Rebind the reference** → caller sees nothing. (you changed your copy of the
  address, not the object it pointed at)

```java
List<String> list = new ArrayList<>();
pushTo(list);          // list.add("added-by-method") -> list IS [added-by-method]
```
Verified: `1c List after pushTo => [added-by-method]`

**Exam angle.** Questions love to give you a method that reassigns its
parameter and ask what the caller sees. The answer is always "unchanged."

---

## Lie 2 — "`==` works, so it'll work in Java too"

In PHP, `==` on two arrays compares contents. In PHP, `==` on two objects
compares class and properties. Java does **neither**. For objects, `==` means
**reference identity** — "are these two variables pointing at the very same
object in memory?"

### The Integer cache trap

```java
Integer a = 127, b = 127;   // => true
Integer c = 128, d = 128;   // => false  !!!
```

Verified:
```
2a Integer 127 == 127        => true
2b Integer 128 == 128        => false
2c Integer 128 .equals 128   => true
```

**Why?** Autoboxing a `int` into an `Integer` calls `Integer.valueOf(int)`.
That method maintains a cache of boxed instances for values **-128 through 127**
(this is specified in the `Integer` javadoc for memory/performance reasons). Above
127, `valueOf` creates a fresh object every time. So `c` and `d` are two
different objects with the same value → `==` is false.

This is a **certified exam favourite**, and it is also a real production bug
waiting to happen in any `Map<Integer, ...>` keyed by identity comparison.

### The String identity trap

```java
String litA = "java";
String litB = "ja" + "va";          // compiler FOLDS this to "java"
String newA = new String("java");
```

Verified:
```
2d "java" == "ja"+"va"              => true
2e "java" == new String(...)        => false
2f "java".equals(new String(...))   => true
```

Two separate effects combine here:
1. **String interning.** String literals live in a shared pool, so two literals
   with the same characters are the *same object*.
2. **Compile-time constant folding.** `"ja" + "va"` where *both* sides are
   literals is folded by the compiler into the single literal `"java"` before it
   ever reaches the constant pool. So `litB` is interned too.

But `new String("java")` explicitly demands a brand-new object, bypassing the
pool. So it is `!=` to the literal.

> ### The rule you must be able to recite
> - `==` on **primitives** → compares values. Always use `==`.
> - `==` on **objects** → compares references. Almost always a bug.
> - **Use `.equals()` for value comparison.** Always.
> - Never `==` a `String` against anything. Ever.

The trap that catches experienced people: `==` *appears* to work on strings for
years, so a huge amount of production Java is quietly broken at runtime.

---

## Lie 3 — "Integers are numbers that just keep growing"

No. Java's `int` is a **fixed 32-bit signed two's-complement value**. Range is
`Integer.MIN_VALUE` (-2147483648) to `Integer.MAX_VALUE` (2147483647). When you
exceed it, **the JVM wraps around silently. No exception. No warning.**

```java
int max = Integer.MAX_VALUE;
max + 1                  // -2147483648
```

Verified:
```
3a Integer.MAX_VALUE        => 2147483647
3b Integer.MAX_VALUE + 1    => -2147483648
3c Integer.MIN_VALUE        => -2147483648
3d Integer.MIN_VALUE - 1    => 2147483647
3e (long)MAX + 1            => 2147483648
```

**Where your PHP instinct misleads you:** PHP integers are platform `int`
(64-bit on every platform you care about), and when PHP overflows it *promotes
to float* rather than wrapping:

```php
var_dump(PHP_INT_MAX + 1);   // float(9.223372036854776E+18)  -- silently degrades
```

So in PHP you lose *precision* on overflow. In Java you lose *the entire value*
and get a plausible-looking wrong number. **Java's failure mode is far more
dangerous**, because `-2147483648` looks like a legitimate answer.

This is the reason `Integer.parseInt("2147483648")` throws:

```
3f Integer.parseInt("2147483648") => NumberFormatException: For input string: "2147483648"
```

### Choosing a numeric type

| Type | Size | Range | Use for |
|---|---|---|---|
| `byte` | 8 | -128..127 | raw bytes, buffer sizes |
| `short` | 16 | -32768..32767 | rarely; legacy |
| `char` | 16 unsigned | 0..65535 | **a UTF-16 code unit, not a letter** |
| `int` | 32 | ±2.1 billion | the default; sizes, counters, anything you must index |
| `long` | 64 | ±9.2 quintillion | timestamps (epoch millis), IDs, money-ish arithmetic |
| `float` | 32 | ~7 digits | fast, imprecise — **avoid for money** |
| `double` | 64 | ~15-16 digits | default for real numbers; still not for money |

**Literal gotcha:** an unsuffixed integer literal is an `int` *if it fits*,
otherwise the compiler promotes it to `long`. So `10_000_000_000` (10 billion,
which exceeds `int`) is **already a legal `long` literal**. But this does **not**
save you:

```java
long y = 10_000_000_000;   // fine, literal promotes to long
int  x = 10_000_000_000;   // COMPILE ERROR: possible lossy conversion
```

And the classic real-world bug:

```java
long millis = 1_700_000_000_000L;   // fine
long seconds = millis / 1000;       // 1700000000 -- fine so far
// but: int a = 1000; int b = 3; a * b   --> overflow in int arithmetic
```

---

## Lie 4 — "`/` is division, `%` is modulus, done"

On two `int`s, `/` **truncates toward zero**, and `%` takes the **sign of the
dividend**, not of the divisor. Both of these surprise people.

Verified:
```
4a 7 / 2                => 3
4b -7 / 2               => -3
4c 7 / -2               => -3
4d -7 % 2               => -1
4e 7 % -2               => 1
4f -7 % -2              => -1
4g 7.0 / 2              => 3.5
4h (double)(7 / 2)      => 3.0        <-- cast AFTER the damage
4i 7 / 2.0              => 3.5
4j Math.floorDiv(-7, 2) => -4         <-- what humans usually mean
4k Math.floorMod(-7, 2) => 1
```

Three traps in that block:

1. **`-7 % 2 == -1`, not `1`.** PHP gives you `1`. If you are porting date or
   wraparound arithmetic, this silently changes your results. PHP's `%` returns
   a result with the sign of the *dividend* too — but PHP's `/` returns a float,
   so you rarely hit the truncation at all. In Java you hit it constantly.

2. **`(double)(7 / 2)` is `3.0`, not `3.5`.** The inner `7 / 2` is evaluated
   first, as integer division, *then* widened. The cast is in the wrong place.
   Write `(double) 7 / 2` or `7 / 2.0`.

3. **`Math.floorDiv` / `Math.floorMod`** exist precisely because the default
   behaviour is not what humans expect. `-7 / 2` is `-3` (toward zero) but most
   mathematicians say `-3.5`, and floor is `-4`.

---

## Lie 5 — "A `char` is a one-letter string"

**A `char` is an unsigned 16-bit integer.** It is a UTF-16 code unit. `'a'` is
not "the letter a", it is the number 97 wearing a costume.

```java
char c = 'a';
c + 1              // 98   (int! not 'b')
(char) (c + 1)     // 'b'
```

Verified:
```
5a 'a'                   => a
5b 'a' + 1               => 98
5c (char)('a' + 1)       => b
5d "" + 'a'              => a
5e 'a' == 97             => true
5f Character.isLetter(c) => true
5g 'z' - 'a'             => 25
```

**The consequence:** `char` is arithmetic-capable, so `'a' < 'b'` is meaningful
(`true`), and `'b' - 'a'` is `1` — which is exactly how you index into a
letter-based cipher or an Excel-style column letter. But `"a" + 1` is the
**string** `"a1"`, because `String` is not arithmetic-capable at all.

PHP's `'a' + 1` also yields `1` (with a warning) and `chr('a'+1)` gives `'b'`,
so this one is roughly familiar — but in Java the *implicit* `char`→`int`
promotion in `+` expressions is where the errors live.

---

## Lie 6 — "`String` is a mutable sequence of characters"

It is **immutable**. Every operation returns a new object; nothing you can do
to a `String` changes it.

In PHP, `$s = "count:"; $s .= "42";` mutates `$s` in place. In Java:

```java
String s = "count:";
String s2 = s;
s2 += "42";        // creates a BRAND NEW String; s2 now points at it
// s is still "count:"
```

Verified:
```
6a String after s2 += ...   => count:
6b String s2                => count:42
6c append(s) returns        => count:!
```

### Why immutability is a *gift*

Because `String` cannot change, it is **inherently thread-safe**. Every thread
can share one `String` with no locking and no defensive copying. That is why
`String` is the safest choice as a field, a `Map` key, or a parameter. Hash
codes cannot go stale. This is a design lesson, not just trivia: **prefer
immutable types**, and Java has already done the hard work for you.

### The performance trap

Immutability means concatenation in a loop is **O(n²)**:

```java
String s = "";
for (String part : parts) s += part;     // BAD: builds n intermediate strings
```

Use `StringBuilder`:

```java
StringBuilder sb = new StringBuilder();
for (String part : parts) sb.append(part);
String s = sb.toString();
```

Or, better, don't build strings at all — keep a `List<String>` and only
materialise once at the end. `String.join(",", list)` and
`Collectors.joining(",")` do that for you.

**Exam angle:** "Which is more efficient and why?" is a real question type.

---

## Lie 7 — "An array is a flexible bucket; appending is easy"

This is the deepest lie, because Java's array *system* looks like PHP's.

PHP's `$a = []; $a[] = 1;` gives you a growable hashtable. Java has **two**
totally different things, and the naming makes it worse:

| PHP | Java | Reality |
|---|---|---|
| `$a = []` (list) | `List<T>` / `ArrayList<T>` | growable, ordered, generic |
| `$a = []` (assoc) | `Map<K,V>` / `HashMap<K,V>` | growable, keyed |
| — | `T[]` / `ArrayList` internals | **FIXED length, holds primitives, not generic** |

An `int[]` cannot hold strings. It cannot grow. It cannot be a `List<Integer>`.
It is a completely separate, older, more primitive mechanism that you will see
in exam questions and in performance-critical code.

### The killer: arrays are **covariant**

```java
Object[] arr = new String[2];   // COMPILES. This is legal Java.
arr[0] = Integer.valueOf(7);     // compiles too!  -> ArrayStoreException at RUNTIME
```

Verified:
```
7a Object[] = new String[2] compiles    => 2
7b now store an Integer in it           => ArrayStoreException: java.lang.Integer
7c String[] is an Object[]              => true
```

This is Java's most dangerous design decision, and it is **load-bearing exam
material**. If `Object[]` could *not* hold a `String[]`, then this ubiquitous
idiom would not compile:

```java
Object[] args = buildArgs();   // mixed-type varargs in a generic method
```

Because arrays are covariant, **the compiler cannot check what you store**. The
type check is deferred to runtime, and only on the store that violates it.

The same idea explains why generic arrays are illegal:

```java
List<String>[] arr = new List<String>[10];   // COMPILE ERROR
```

You must use `List<String>[] arr = (List<String>[]) new List[10];` — an
unchecked cast that the compiler lets through because of the same covariance
problem. Unit 06 (Generics) will unpick this properly.

> ### Generics are **invariant**, arrays are **covariant**
> ```java
> Object[] oa = new String[1];   // legal!  (covariant)
> List<Object> lo = new ArrayList<String>();  // ILLEGAL (invariant)
> ```
> This asymmetry catches essentially everyone once.

---

## Lie 8 — "If the logic is right, it'll work; the language will sort it out"

**The compiler refusing your code is the feature.** PHP's job is to accept your
program and do something reasonable at runtime. Java's job is to refuse your
program if it cannot prove it is safe.

I hit this **while writing this very lab.** I wrote:

```java
return Integer.parseInt(s).toString();   // parseInt returns int, not Integer
```
```
L01_TrapDrill.java:164: error: int cannot be dereferenced
            return Integer.parseInt(s).toString();
                                      ^
1 error
```

In PHP the equivalent runs fine and returns `"42"`. In Java the compiler stops
you — because `int` is a primitive, and primitives have no methods. The error is
telling you something real about the type system.

### Where the coercion lives instead

Because Java won't coerce implicitly, it **converts explicitly** in the places
that matter:

```java
String.valueOf(42)          // "42"   <- the explicit conversion you should use
String.valueOf('c')         // "c"    <- note: NOT the int 99
"n=" + 42                  // "n=42" <- String on the left, so concat wins
"n=" + 'c'                 // "n=c"
"n=" + 42 + 'c'            // "n=42c"   <- left-to-right, no precedence surprise
'n' + 42                   // 'n' + 42  ==  n + 42  ==  136  (!!)
```

Verified:
```
8a String.valueOf(42)     => 42
8b String.valueOf('c')    => c
8c "n=" + 42              => n=42
8d "n=" + 'c'             => n=c
8e "n=" + 42 + 'c'        => n=42c
8f "n=" + (String)null    => n=null
8g char + String          => abc
8h 'a' + "bc" == "abc"    => true
```

That last group is the one that catches people: **`+` is left-associative and
the operator changes meaning based on operand types.** If *either* operand is a
`String`, `+` is string concatenation. If both are numbers, it's addition.

```java
'a' + "bc"                 // "abc"  (String present -> concat)
'a' + 1                    // 98     (both numeric  -> addition)
System.out.println('a' + "bc");   // abc     <- no +++ gotcha in Java
```

You have seen the JavaScript `"a" + 1 == "a1"` trap. Java is *safer* because
there are no implicit string coercions, but the principle is the same: **know
which overload of `+` you are calling.**

`+ null` yields the literal text `"null"` — never `NullPointerException`. That
is a real exam question and a real bug source.

---

## Lie 9 — "Never modify a collection while iterating"

The advice is right, and almost everyone learns it **wrong** — they think any
structural modification during iteration always throws. It does not. Here is the
actual, verified rule.

```java
List<String> l = new ArrayList<>(List.of("a", "b", "c", "d"));
for (int i = 0; i < idx; i++) it.next();
it.next();
l.remove(idx);              // remove the element we are sitting on
while (it.hasNext()) it.next();
```

Verified results, removing index `idx` while the cursor is on that index:

| idx | via `Iterator.remove()` | via `List.remove(idx)` |
|---|---|---|
| 0 | ok `[b, c, d]` | **CME** |
| 1 | ok `[a, c, d]` | **CME** |
| 2 | ok `[a, b, d]` | **`ok [a, b, d]`** ← surprise |
| 3 | ok `[a, b, c]` | **CME** |

### The real rule

`ArrayList`'s iterator is *fail-fast*. It records `expectedModCount = modCount`
at construction, and **the very first line of `Itr.next()`** is:

```java
if (modCount != expectedModCount) throw new ConcurrentModificationException();
```

So the exception fires **the first time `next()` is called after a structural
modification** — not at the moment you modify. That distinction is the whole
puzzle.

Two facts then decide everything:

- **`List.remove(...)` bumps `modCount`.** The iterator does not know.
- **`ArrayList.Itr.hasNext()` is `return cursor != size;`** — note `!=`, **not
  `<`**. If the cursor happens to land exactly on the new size, the loop
  terminates *without ever calling `next()`*, and the guard never runs.

Trace a 4-element list, removing index `idx` while the cursor sits on it. After
`next()` the cursor is `idx + 1`. After the removal the size is `3`.

| idx | cursor = idx+1 | new size | `cursor != size`? | outcome |
|---|---|---|---|---|
| 0 | 1 | 3 | true → `next()` called | **CME** |
| 1 | 2 | 3 | true → `next()` called | **CME** |
| 2 | **3** | **3** | **false → loop ends** | **no CME** |
| 3 | 4 | 3 | true → `next()` called | **CME** |

Generalising, and confirmed across list sizes 3, 4, 5 and 6 with zero
mismatches:

> **Removing the element at index `size - 2` — the second-to-last — is the one
> and only case that does not throw.** Because the cursor is then sitting at
> `size - 1`, exactly where the shrunken list now ends, so the loop quietly
> finishes.

Note the perverse consequence: removing the **last** element throws CME, while
removing the **second-to-last** does not. That is why tutorials that say "just
avoid removing while iterating" are safe advice but incomplete, and why the
boundary case is a genuine exam differentiator.

### The correct way

```java
Iterator<String> it = list.iterator();
while (it.hasNext()) {
    if (predicate.test(it.next())) it.remove();   // legal at EVERY index
}
```

Verified across all four indices: `ok` every time, no exceptions.

`Iterator.remove()` works because the iterator calls `ArrayList.removeRange`
internally and then decrements its own `expectedModCount`, keeping itself in
sync. It is the *only* legal way to remove during iteration.

Or use the modern form, which is not fail-fast in the same way:

```java
list.removeIf(s -> s.isEmpty());     // safe at any index
```

**Exam angle:** they will give you an enhanced-for containing `remove` and ask
what is printed. The answer is `ConcurrentModificationException` — *unless* the
removal targets the second-to-last element, in which case the answer is "loop
completes".

---

## Lie 10 — "The ternary operator just picks a branch"

`? :` has a **compile-time result type**, and picking it is subtle.

```java
true ? 1 : 2.0        // 1.0   -- a DOUBLE, not an int!
```

Verified: `10a true ? 1 : 2.0 => 1.0`

Why? **Binary numeric promotion.** The second operand is `int`, the third is
`double`. Java promotes to the wider type → the whole expression is `double`.
This matters because:

```java
Object o = true ? 1 : 2.0;        // a Double
int x = true ? 1 : 2;             // fine
long m = true ? 1 : System.currentTimeMillis();   // a long, fine
```

The classic trap is assignment: `int days = flag ? 30 : 30L;` **does not
compile** — narrowing a `long` to `int` requires an explicit cast.

### The `char` special case (genuinely obscure)

```java
false ? 'a' : 98      // 'b'   NOT 98
```

Verified:
```
10b false ? 'a' : 98            => b
10c false ? 'a' : notAConstant  => 98
10d false ? 'a' : 98 + 1        => c
```

There is a **special JLS rule**: if one branch is `char` and the other is an
**`int` constant expression whose value fits in a `char`**, the result type is
`char`. So `98` → `'b'`, and `98 + 1` → `'c'`.

But `10c` uses a *variable*, which is not a constant expression, so ordinary
binary numeric promotion applies and the result is the `int` `98`.

**Almost nobody knows this rule.** That is exactly why it appears on the exam.

---

## The compile-error reading drill

Java quizzes love "which of these does not compile". You have four mechanisms,
and knowing which one fires tells you the answer instantly.

| Mechanism | Example | Error |
|---|---|---|
| **Narrowing** | `int i = 3.9;` | `possible lossy conversion from double to int` |
| **Assigning `long`→`int`** | `long l=1; int i = l;` | `possible lossy conversion from long to int` |
| **Calling a method on a primitive** | `int x=1; x.foo();` | `int cannot be dereferenced` |
| **Mutating a `final` field outside a ctor** | `final int x; x = 5;` | `cannot assign a value to final variable x` |
| **Generic array creation** | `List<String>[] a = new List<String>[1];` | `generic array creation` |
| **Invariance** | `List<Object> l = new ArrayList<String>();` | `incompatible types` |
| **Unknown enum constant in switch** | non-exhaustive `switch` on `enum` | `the switch expression does not cover all possible input values` |

The `byte` one is a classic:

```java
byte b = 1;
b += 1;      // COMPILES
b = b + 1;   // DOES NOT COMPILE
```

Why? `b + 1` promotes to `int` (binary numeric promotion). You cannot assign an
`int` to a `byte` without a cast. But compound assignment operators have an
**implicit narrowing cast built into the language**. The JLS defines

```java
b += 1     // exactly equivalent to:  b = (byte)(b + 1)
```

for *every* compound assignment operator, not just `+=`. All of these compile
and run:

```
byte *= 2  -> 6        byte /= 3  -> 2        byte -= 5  -> -2
byte ^= 1  -> 2        short <<= 2 -> 12       char += 1  -> b
```

So the rule is uniform: **`x op= y` inserts a cast back to `x`'s type, and you
get no warning even when it loses data.** Note `byte -= 5` silently wraps `3 - 5`
to `-2`. Compound assignment gives you the cast; the bare operator does not.

---

## Putting it together: the exam frame

Notice that almost everything in this unit is the same three ideas wearing
different clothes:

1. **Types are checked before runtime, not during.** The compiler is the gate.
2. **A variable of reference type holds a value that is an address.** Copying a
   parameter copies the address.
3. **Java never converts silently.** Where conversion happens, it is explicit,
   documented, and specified down to the bit.

If you internalise only those three, you can *derive* almost every answer in
this unit rather than memorising it. That is the difference between a candidate
who passes and one who gets lucky.

---

## Your turn — graded drills

Work in `drills/`. Compile and run each. Solutions and discussion are in
`drills/SOLUTIONS.md` — **open it only after you have genuinely tried.**

```bash
java drills/D01_Ascii.java
java drills/D02_Money.java
java drills/D03_Dedupe.java
java drills/D04_Explain.java
java drills/D05_MinimalParser.java
```

| Drill | What it forces | Difficulty |
|---|---|---|
| `D01_Ascii` | `char`/`int` arithmetic, switch, no `String` in sight | Warm |
| `D02_Money` | `long` vs `int`, overflow detection, no floating point for money | Warm |
| `D03_Dedupe` | `==` vs `equals`, `HashSet` semantics, ordering | Medium |
| `D04_Explain` | Predict-before-run on 20 snippets; written justification | Medium |
| `D05_MinimalParser` | `char[]`, index arithmetic, invariants, edge cases | Hard |

---

## Checkpoint

You have passed Unit 01 when **all** of these hold:

- [ ] `lab/PREDICT.md` filled in **before** running, with ≥ 45/50 correct
- [ ] You can answer all five reflection questions in under 10 seconds each
- [ ] All five drills compile and pass their self-checks
- [ ] You can state, from memory, the `ConcurrentModificationException` rule
- [ ] You can state, from memory, the `char`-in-ternary JLS rule

Then log it and move on:

```bash
./jc log 01 <score>   # records mastery so spaced repetition schedules your review
./jc today            # shows what is due for review right now
```

**Next: Unit 02 — The Type System Turns Up.** Records, `sealed`, pattern
matching, and the exhaustiveness machinery that lets the compiler prove your
`switch` is complete.