# Java From Scratch — Offline Course

A complete, self-contained path from PHP-fluent to Oracle Certified Professional,
Java SE 21 Developer (**1Z0-830**). No internet, no AI, no build tool.

## Start here

```bash
./jc today          # what to work on
open units/01-the-ten-lies/lesson.md
```

Read [ROADMAP.md](ROADMAP.md) for the full 13-unit plan.

## Toolchain

You need a JDK. The course runs on **JDK 25.0.4.1 (LTS)**:

```bash
brew install openjdk@25
./jc status         # confirms the toolchain and your readiness
```

The course compiles with `--release 21`, so the *language surface* matches the
1Z0-830 exam exactly while running on the current LTS. This was verified to
produce byte-identical output on JDK 21, JDK 25 (Oracle build) and JDK 25
(Homebrew build) — so a JDK upgrade cannot silently invalidate the lesson.

`./jc` finds a JDK on its own and does not depend on your shell config. It also
discards a stale `JAVA_HOME` instead of failing, so an old terminal session
survives a JDK upgrade.

Homebrew's `openjdk` formulae are **keg-only** and are not registered with
macOS `/usr/libexec/java_home`. To make `java_home -V` aware of it:

```bash
ln -sfn /opt/homebrew/opt/openjdk@25/libexec/openjdk.jdk \
       ~/Library/Java/JavaVirtualMachines/openjdk-25.jdk
```

### Keeping the answer key honest

```bash
python3 tools/verify_solutions.py
```

This injects every method from `drills/SOLUTIONS.md` back into its drill, then
compiles and runs it against the drill's own self-checks. If a solution rots, it
says so instead of letting you discover it mid-lesson.

Everything is plain `javac`/`java`. **No Maven, no Gradle, no JUnit, no
dependencies.** Run any file directly:

```bash
java units/01-the-ten-lies/lab/L01_TrapDrill.java
```

## How a unit works

| Path | Purpose |
|---|---|
| `lesson.md` | The teaching. Read first. |
| `lab/PREDICT.md` | **Fill this in before running anything.** This is the point of the course. |
| `lab/*_TrapDrill.java` | Runnable predictions. Run after committing your answers. |
| `drills/` | Graded problems, each with self-checks. |
| `drills/SOLUTIONS.md` | Read **only after a genuine attempt**. |
| `quiz/` | 20 questions, timed, closed-book. Plus the answer key. |

## The one rule

**Predict, then run. Every time.**

The real exam gives you 50 questions, 90 minutes, 68% to pass, and **no IDE, no
compiler, and no Java documentation**. You cannot check your work on exam day.
The only thing that carries you is fast, accurate mental simulation of the
compiler and the runtime — and that is a skill you have to train on purpose.

A wrong prediction is worth more than a right one: it tells you exactly which
assumption to delete.

## Progress

```bash
./jc log 01 46      # record 46/50 for unit 01
./jc today          # spaced-repetition queue
./jc status         # weighted readiness per exam domain
./jc reset          # start over
```

State lives in `journal/progress.json`. `status` weights each exam domain by its
real share of the 50 questions and refuses to call you ready below 75%
weighted — with Generics and Concurrency held to 85%, because those are the two
that reliably sink candidates.

## Ground rules

1. Predict before you run. Non-negotiable.
2. Explain, don't memorise. "Because `Integer` caches -128..127" survives review;
   "`==` is weird" does not.
3. Never open `SOLUTIONS.md` before attempting. You're training retrieval, not
   recognition.
4. Practice at 1.8 minutes per question or the exam will surprise you.

## Layout

```
java/
├── README.md
├── ROADMAP.md              13 units, 3 phases, gates
├── jc                      course runner (log / today / status / reset)
├── runner/Jc.java          progress tracker, zero deps
├── journal/progress.json   your state
├── out/                    compiled runner (generated)
└── units/
    └── 01-the-ten-lies/
        ├── lesson.md
        ├── lab/
        ├── drills/
        └── quiz/
```