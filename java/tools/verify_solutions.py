#!/usr/bin/env python3
"""
verify_solutions.py -- prove that every solution in SOLUTIONS.md still compiles
and still passes the drill's own self-checks, on the installed JDK.

Method: for each drill, take the drill source and substitute in the matching
method definitions from SOLUTIONS.md, keyed by method name + arity. A TODO body
(`throw new UnsupportedOperationException("TODO")`) is replaced by the solution
method's body, leaving the drill's own signature and self-checks untouched.

If a solution stops compiling, or a self-check starts failing, this reports it.
The answer key is otherwise free to rot silently, which is worse than no key.
"""
import re
import subprocess
import pathlib
import shutil
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
DRILLS = ROOT / "units/01-the-ten-lies/drills"
SOLUTIONS = DRILLS / "SOLUTIONS.md"

JAVA_HOME = pathlib.Path("/opt/homebrew/opt/openjdk@25/libexec/openjdk.jdk/Contents/Home")
JAVA = JAVA_HOME / "bin/java"
JAVAC = JAVA_HOME / "bin/javac"

if not JAVAC.exists():
    sys.exit(f"ERROR: no javac at {JAVAC}. Set JAVA_HOME or install a JDK.")

TODO = 'throw new UnsupportedOperationException("TODO");'


def find_matching_brace(src: str, open_idx: int) -> int:
    """Index of the '}' matching the '{' at open_idx, string/comment aware."""
    depth = 0
    i = open_idx
    n = len(src)
    while i < n:
        c = src[i]
        if c == '"':                       # skip string literal
            i += 1
            while i < n and src[i] != '"':
                i += 2 if src[i] == "\\" else 1
        elif c == "/" and i + 1 < n and src[i + 1] == "/":
            while i < n and src[i] != "\n":
                i += 1
        elif c == "/" and i + 1 < n and src[i + 1] == "*":
            i = src.find("*/", i + 2)
            i = n if i < 0 else i + 1
        elif c == "'":                     # char literal
            i += 1
            while i < n and src[i] != "'":
                i += 2 if src[i] == "\\" else 1
        elif c == "{":
            depth += 1
        elif c == "}":
            depth -= 1
            if depth == 0:
                return i
        i += 1
    return -1


def method_spans(src: str) -> list:
    """(name, arity, brace_open_idx, brace_close_idx) for every method."""
    spans = []
    for m in re.finditer(r"\b(\w+)\s*\(([^()]*)\)\s*\{", src):
        # skip control-flow keywords and plain calls/constructors of new exprs
        name = m.group(1)
        if name in ("if", "for", "while", "switch", "catch", "return", "new"):
            continue
        close = find_matching_brace(src, m.end() - 1)
        if close < 0:
            continue
        params = [p for p in m.group(2).split(",") if p.strip()]
        spans.append((name, len(params), m.end() - 1, close))
    return spans


def solution_methods(section: str) -> dict:
    """'(name/arity)' -> method source text, from one SOLUTIONS.md section."""
    out = {}
    for block in re.findall(r"```java\n(.*?)```", section, re.S):
        for name, arity, open_i, close_i in method_spans(block):
            out.setdefault(f"{name}/{arity}", block[open_i:find_matching_brace(block, open_i) + 1])
    return out


def drill_section(fname: str) -> str:
    """Slice the SOLUTIONS.md section for a given drill file.

    Note the lookahead: the heading is `## D01_Ascii`, and `_` is a word
    character, so a trailing `\\b` after `D01` never matches. That is exactly
    why the first version of this script silently found nothing.
    """
    key = fname.split("_")[0]
    text = SOLUTIONS.read_text()
    m = re.search(rf"^##\s+{re.escape(key)}(?=[_\s]|$)(.*?)(?=^##\s|\Z)",
                  text, re.S | re.M)
    return m.group(1) if m else ""


def main() -> int:
    work = pathlib.Path("/tmp/solverify")
    if work.exists():
        shutil.rmtree(work)
    work.mkdir(parents=True)

    failures = 0
    total_injected = 0

    for drill in sorted(DRILLS.glob("D0*.java")):
        name = drill.name
        print(f"=== {name}")
        src = drill.read_text()

        # Some drills (e.g. D04_Explain) are pure "explain this" exercises: no
        # TODO stubs and no code in the key. Nothing to substitute, so skip.
        if TODO not in src:
            print("    no TODO stubs (explain-this drill) - nothing to inject")
            continue

        methods = solution_methods(drill_section(name))
        if not methods:
            print("    !! TODO stubs present but the answer key supplied nothing usable")
            failures += 1
            continue
        injected = []

        # Rewrite right-to-left so earlier indices stay valid.
        edits = []
        for m_name, arity, open_i, close_i in method_spans(src):
            key = f"{m_name}/{arity}"
            body = src[open_i + 1:close_i]
            if TODO not in body:
                continue
            sol = methods.get(key)
            if sol is None:
                continue
            sol_open = sol.index("{")
            sol_body = sol[sol_open + 1:sol.rindex("}")].strip("\n").rstrip()
            new_body = "\n        " + sol_body.strip() + "\n    "
            edits.append((open_i + 1, close_i, new_body, key))

        for start, end, new_body, key in sorted(edits, reverse=True):
            src = src[:start] + new_body + src[end:]
            injected.append(key)
        total_injected += len(edits)

        if not edits:
            print("    !! TODO stubs remain but the key supplied nothing usable")
            failures += 1
            continue

        f = work / name
        f.write_text(src)
        print(f"    injected {len(edits)}: {', '.join(sorted(injected))}")

        c = subprocess.run([str(JAVAC), "--release", "21", "-d", str(work), str(f)],
                           capture_output=True, text=True)
        if c.returncode != 0:
            print("    COMPILE FAILED:")
            for line in c.stderr.strip().splitlines()[:8]:
                print(f"      {line}")
            failures += 1
            continue
        print("    compiles")

        r = subprocess.run([str(JAVA), "-cp", str(work), f.stem],
                           capture_output=True, text=True)
        out = (r.stdout + r.stderr).strip()
        if r.returncode != 0:
            print(f"    RUNTIME FAILED (exit {r.returncode}):")
            for line in out.splitlines()[:8]:
                print(f"      {line}")
            failures += 1
            continue

        oks = len(re.findall(r"(?i)\bok\b|\bpass(ed)?\b", out))
        bad = len(re.findall(r"(?i)\bfail|error|mismatch", out))
        print(f"    runs clean: {oks} ok/pass, {bad} fail/error")

    print()
    print(f"injected {total_injected} solution(s) total")
    print("RESULT:", "all solutions compile and run" if not failures
          else f"{failures} problem(s)")
    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main())
