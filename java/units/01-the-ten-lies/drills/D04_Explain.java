// D04_Explain.java  -- MEDIUM
//
// This drill has NO hidden self-checks, because the exam has no compiler.
// It is pure mental simulation.
//
// HOW TO WORK:
//   1. Read each snippet.
//   2. Write the output in ANSWERS.md BEFORE running.
//   3. Run this file.
//   4. For every mismatch, write a ONE-SENTENCE explanation naming the
//      language rule you violated.
//
// Then answer the WRITTEN questions at the bottom. Those are the ones the
// exam actually asks.

public class D04_Explain {

    static void p(String label, Object value) {
        System.out.println(String.format("%-40s => %s", label, value));
    }

    record Point(int x, int y) {}

    public static void main(String[] args) {

        // 1-6 : primitives, overflow, division
        p("1  int a = Integer.MAX_VALUE; a++", Integer.MAX_VALUE + 1);
        p("2  Integer.MIN_VALUE - 1", Integer.MIN_VALUE - 1);
        p("3  byte b = (byte)200; b", (byte) 200);
        p("4  short s = 40000; s", (short) 40000);
        p("5  -17 / 5", -17 / 5);
        p("6  -17 % 5", -17 % 5);

        // 7-10 : char is a number
        p("7  (char)('z' + 1)", (char) ('z' + 1));
        p("8  (int)'z'", (int) 'z');
        p("9  \"x\" + 'y' + 1", "x" + 'y' + 1);
        p("10 1 + 'y' + \"x\"", 1 + 'y' + "x");

        // 11-14 : widening, casting, compound assignment
        int i = 7;
        p("11 (double)(7/2)", (double) (7 / 2));
        p("12 (double)7/2", (double) 7 / 2);
        byte b = 10;
        p("13 b *= 2 then b+1", ((byte) (b *= 2)) + 1);
        p("14 char c='a'; c+=1; c", ((char) ('a' + 1)) - ('a' + 1) + ('a' + 1));

        // 15-18 : == vs equals, boxing, caching
        Integer x1 = 130, x2 = 130;
        p("15 Integer 130 == 130", x1 == x2);
        Integer y1 = 130;
        int y2 = 130;
        p("16 Integer vs int ==", y1 == y2);
        p("17 Integer.valueOf(130)==valueOf(130)", Integer.valueOf(130) == Integer.valueOf(130));
        Long l1 = 130L, l2 = 130L;
        p("18 Long 130L == 130L", l1 == l2);

        // 19-22 : ternary type rules
        p("19 true ? 1 : 2.0", true ? 1 : 2.0);
        p("20 false ? 'a' : 98", false ? 'a' : 98);
        int cst = 98;
        p("21 false ? 'a' : cst", false ? 'a' : cst);
        p("22 true ? 'x' : null", true ? 'x' : null);

        // 23-25 : arrays and covariance
        Object[] oa = new String[3];
        p("23 oa.length", oa.length);
        p("24 oa.getClass().getSimpleName()", oa.getClass().getSimpleName());
        try {
            oa[0] = Integer.valueOf(1);
            p("25 oa[0] = Integer", "stored");
        } catch (Throwable t) {
            p("25 oa[0] = Integer", t.getClass().getSimpleName());
        }

        // 26-28 : string immutability and concat
        String s = "ab";
        p("26 s +=\"cd\" then s", (s += "cd"));
        p("27 \"a\" + null", "a" + null);
        p("28 (char)('a' + 'b')", (char) ('a' + 'b'));
        p("29 'a' + 'b'", 'a' + 'b');

        // 30-32 : switch on String with and without break
        String kind = "two";
        int out = 0;
        switch (kind) {
            case "one"   -> out += 1;
            case "two"   -> out += 2;
            case "three" -> out += 3;
        }
        p("30 arrow switch on \"two\"", out);

        int legacy = 0;
        switch (2) {
            case 1: legacy += 1;
            case 2: legacy += 2;
            case 3: legacy += 4;
        }
        p("31 colon switch fallthrough on 2", legacy);

        // 33 : compound assignment with implicit cast
        int q = 100;
        q += 3.9;                     // int + double -> double, then narrowed
        p("32 int q=100; q+=3.9", q);

        // 34 : Integer cache lower bound
        Integer n1 = -128, n2 = -128;
        p("33 Integer -128 == -128", n1 == n2);
        Integer m1 = -129, m2 = -129;
        p("34 Integer -129 == -129", m1 == m2);

        // 35 : char overflow
        p("35 (char)('a' + 26)", (char) ('a' + 26));

        // 36-37 : nested ternary and StringBuilder vs concat
        p("36 1>2 ? \"a\" : 2>1 ? \"b\" : \"c\"", 1 > 2 ? "a" : 2 > 1 ? "b" : "c");
        StringBuilder sb = new StringBuilder();
        sb.append(1).append('a').append(true);
        p("37 StringBuilder append chain", sb.toString());
    }

    // ======================================================================
    //  WRITTEN QUESTIONS -- answer these in ANSWERS.md.
    //  These are the actual exam question shapes.
    // ======================================================================
    // W1. Why does `Integer.valueOf(130) == Integer.valueOf(130)` print false
    //     while `Integer.valueOf(127) == Integer.valueOf(127)` prints true?
    //     (Answer in terms of what valueOf() does, not "because of caching".)
    //
    // W2. Does `Long.valueOf(130L) == Long.valueOf(130L)` behave the same way
    //     as Integer? Investigate the javadoc contract. What is the difference?
    //
    // W3. `Object[] a = new String[2]; a[0] = 5;` compiles. Why does the
    //     compiler allow it? What exactly happens at runtime?
    //
    // W4. Explain why `false ? 'a' : 98` has type char but
    //     `false ? 'a' : someIntVariable` has type int. Which rule governs?
    //
    // W5. Given `int q = 100; q += 3.9;` what is q, and why is the double
    //     value silently lost? Which JLS rule permits this?
    //
    // W6. A colleague writes:
    //         for (String s : list) { if (s.isEmpty()) list.remove(s); }
    //     on a 3-element list ["", "a", "b"]. Does it throw? Explain using
    //     the cursor/size rule from the lesson.
    //
    // W7. Which of these would a beginner most likely get wrong on the exam,
    //     and why? (pick one, justify in two sentences)
    //        a) Integer 1000 == 1000
    //        b) 7 / 2
    //        c) String s = "a"; s += "b";
    //        d) final int[] arr = {1}; arr[0] = 2;
}