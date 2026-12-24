// D03_Dedupe.java  -- MEDIUM
//
// This is the drill where experienced people quietly write broken code and never
// find out, because `==` happens to work on the small ints in their test data.
//
// Your job: find every place the ORIGINAL (buggy) version is wrong, then write
// the correct one and prove it with a test that the buggy version fails.

import java.util.ArrayList;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Set;
import java.util.HashSet;
import java.util.Arrays;

public class D03_Dedupe {

    // ====================== PART A: find the bugs ==========================
    // Each method below is a NAIVE attempt at deduping. Each has a real bug.
    // Before you scroll down, write down: (1) what it does, (2) why it's wrong,
    // (3) a value of Integer or String that makes it fail.
    //
    // ---------------------------------------------------------------------

    // BUG A: uses == instead of .equals
    static List<Integer> dedupeIntsBroken(List<Integer> input) {
        List<Integer> out = new ArrayList<>();
        for (Integer candidate : input) {
            boolean seen = false;
            for (Integer existing : out) {
                if (existing == candidate) {   // BUG: reference comparison
                    seen = true;
                    break;
                }
            }
            if (!seen) out.add(candidate);
        }
        return out;
    }

    // BUG B: uses a HashSet<Integer> but then relies on insertion order
    static List<Integer> dedupeIntsOrderBroken(List<Integer> input) {
        Set<Integer> seen = new HashSet<>();
        List<Integer> out = new ArrayList<>();
        for (Integer candidate : input) {
            if (seen.add(candidate)) out.add(candidate);
        }
        return out;
    }

    // BUG C: == on Strings
    static List<String> dedupeStringsBroken(List<String> input) {
        List<String> out = new ArrayList<>();
        for (String candidate : input) {
            boolean seen = false;
            for (String existing : out) {
                if (existing == candidate) {   // BUG: reference comparison
                    seen = true;
                    break;
                }
            }
            if (!seen) out.add(candidate);
        }
        return out;
    }

    // BUG D: conflates "duplicates by value" with "adjacent duplicates"
    static List<Integer> removeAdjacentOnlyBroken(List<Integer> input) {
        List<Integer> out = new ArrayList<>();
        for (Integer candidate : input) {
            if (out.isEmpty() || !out.get(out.size() - 1).equals(candidate)) {
                out.add(candidate);
            }
        }
        return out;
    }

    // ======================================================================
    //  PART B: write the correct versions
    // ======================================================================

    // 1. Dedupe preserving FIRST-occurrence order.
    //    dedupeOrdered([3,1,3,2,1]) -> [3,1,2]
    // Think about which Set implementation gives you this for free.
    static List<Integer> dedupeOrdered(List<Integer> input) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // 2. Dedupe preserving first-occurrence order, for Strings.
    //    dedupeOrderedStrings(["a","b","a"]) -> ["a","b"]
    static List<String> dedupeOrderedStrings(List<String> input) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // 3. Dedupe by a key you supply, keeping first occurrence of each key.
    //    Use java.util.function.Function<K, ?> as the key extractor.
    //    This is THE generic template you will reuse for the rest of the course.
    static <T, K> List<T> dedupeBy(List<T> input,
                                   java.util.function.Function<T, K> keyFn) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // 4. Remove adjacent duplicates ONLY (a different, legitimate operation).
    //    adjacentDedup([1,1,2,1]) -> [1,2,1]
    //    Return a new list. Do not mutate the input.
    static List<Integer> adjacentDedup(List<Integer> input) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // 5. Count occurrences of each value, returned in first-seen order.
    //    counts([a,b,a,c]) -> {a:2, b:1, c:1}
    //    Return a LinkedHashMap so the order is deterministic.
    static java.util.Map<String, Integer> counts(List<String> input) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ======================================================================
    //  PART C: prove the bugs are real
    // ======================================================================
    // These are your regression tests. They MUST pass with your correct
    // versions. Then run the buggy versions through the same inputs and
    // CONFIRM (in SOLUTIONS.md) that they actually fail -- otherwise you
    // have not proven anything.
    // ======================================================================
    public static void main(String[] args) {
        // The killer input for `==` on Integer: values OUTSIDE the -128..127
        // cache. 1000 and 1000 are equal in value but different objects.
        List<Integer> bigInts = Arrays.asList(1000, 1000, 5, 5, 1000);

        checkList("dedupeOrdered(bigInts)",
                dedupeOrdered(bigInts), Arrays.asList(1000, 5));
        checkList("dedupeOrdered(smallInts)",
                dedupeOrdered(Arrays.asList(3, 1, 3, 2, 1)), Arrays.asList(3, 1, 2));
        checkList("dedupeOrdered(empty)",
                dedupeOrdered(List.of()), List.of());

        checkList("dedupeOrderedStrings",
                dedupeOrderedStrings(Arrays.asList("a", "b", "a", "c", "b")),
                Arrays.asList("a", "b", "c"));

        // Generic: dedupe by string length. "cat" and "dog" are both 3, so the
        // first one wins and everything of length 3 afterwards is dropped.
        checkList("dedupeBy(length)",
                dedupeBy(Arrays.asList("cat", "dog", "ox", "pig"),
                         s -> s.length()),
                Arrays.asList("cat", "ox"));

        checkList("adjacentDedup([1,1,2,1])",
                adjacentDedup(Arrays.asList(1, 1, 2, 1)), Arrays.asList(1, 2, 1));
        checkList("adjacentDedup([])",
                adjacentDedup(List.of()), List.of());

        checkMap("counts([a,b,a,c])",
                counts(Arrays.asList("a", "b", "a", "c")),
                expectedCounts("a", 2, "b", 1, "c", 1));
        checkMap("counts([])",
                counts(List.of()),
                new java.util.LinkedHashMap<>());
    }

    // ---- below: plumbing, leave alone -------------------------------------

    /** Tiny varargs helper so the expected map above is readable. */
    static java.util.Map<String, Integer> expectedCounts(Object... kv) {
        java.util.LinkedHashMap<String, Integer> m = new java.util.LinkedHashMap<>();
        for (int i = 0; i < kv.length; i += 2) {
            m.put((String) kv[i], (Integer) kv[i + 1]);
        }
        return m;
    }

    static void checkList(String what, List<?> actual, List<?> expected) {
        boolean ok = actual.equals(expected);
        System.out.printf("%-34s got=%-22s want=%-22s %s%n",
                what, actual, expected, ok ? "PASS" : "*** FAIL ***");
        if (!ok) throw new AssertionError(what + "\n  expected " + expected + "\n  got      " + actual);
    }

    static void checkMap(String what, java.util.Map<String, Integer> actual,
                         java.util.Map<String, Integer> expected) {
        boolean ok = actual.equals(expected);
        System.out.printf("%-34s got=%-22s want=%-22s %s%n",
                what, actual, expected, ok ? "PASS" : "*** FAIL ***");
        if (!ok) throw new AssertionError(what + "\n  expected " + expected + "\n  got      " + actual);
    }
}