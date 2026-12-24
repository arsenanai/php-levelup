// D02_Money.java  -- WARM
//
// Money is the classic place where Java beginners ship a real bug. PHP's
// floats are terrible for money too, but PHP's ints are 64-bit so you have a
// way out. In Java `int` is 32-bit, so the way out is `long` -- and you must
// never use double for money.
//
// Rules: use `long` cents throughout. No double. No float.

public class D02_Money {

    // ---- 1. Add two amounts given in CENTS --------------------------------
    // addCents(500, 250) -> 750. Trivial, but make it compile and be explicit.
    static long addCents(long a, long b) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ---- 2. Multiply an amount by a whole quantity ------------------------
    // unitPriceCents * quantity. Watch out: if unitPriceCents is declared `int`
    // anywhere, this can silently overflow. Always long.
    static long multiplyCents(long unitPriceCents, long quantity) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ---- 3. Detect overflow before it happens -----------------------------
    // Return true if a + b would overflow a long.
    // Hint: overflow happened iff (a > 0 && b > 0 && a + b < 0)
    //                      or (a < 0 && b < 0 && a + b > 0)
    static boolean wouldOverflowLong(long a, long b) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ---- 4. Format cents as human-readable dollars ------------------------
    // 123456 -> "$1234.56"   (note: thousands separators are OPTIONAL, do none)
    // 5      -> "$0.05"
    // 100    -> "$1.00"
    // 0      -> "$0.00"
    // Negative: -50 -> "-$0.50"
    // HINT: dollarPart = cents / 100 ; centPart = cents % 100 ; pad centPart
    //       to 2 digits with String.format("%02d", ...). Getting the negative
    //       case right is the actual test.
    static String formatCents(long cents) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ---- 5. Distribute a total into n equal shares (banker's rounding) ----
    // Split totalCents into `shares` parts, distributing the remainder so the
    // parts sum EXACTLY to totalCents. When totalCents is not divisible by
    // shares, give the extra cents to the EARLIEST parts (index 0 first).
    // Example: splitCents(100, 3) -> [34, 33, 33]
    // Return a new long[]. Use java.util.Arrays or a plain loop.
    static long[] splitCents(long totalCents, int shares) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ---- 6. The one that bites in production ------------------------------
    // Sum a stream of amounts and report whether we silently wrapped.
    // Return -1 if overflow occurred at any point, else the total.
    // This is the defensive pattern you should use everywhere.
    static long sumCentsOrSignalOverflow(long... amounts) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // =======================================================================
    //  SELF-CHECKS
    // =======================================================================
    public static void main(String[] args) {
        check("addCents(500,250)", addCents(500, 250), 750L);

        check("multiplyCents(199,3)", multiplyCents(199, 3), 597L);
        check("multiplyCents(50_000_000,40)", multiplyCents(50_000_000L, 40), 2_000_000_000L);

        check("wouldOverflow(MAX,1)", wouldOverflowLong(Long.MAX_VALUE, 1), true);
        check("wouldOverflow(MAX-1,1)", wouldOverflowLong(Long.MAX_VALUE - 1, 1), false);
        check("wouldOverflow(MIN,-1)", wouldOverflowLong(Long.MIN_VALUE, -1), true);
        check("wouldOverflow(5,5)", wouldOverflowLong(5, 5), false);

        check("formatCents(123456)", formatCents(123456), "$1234.56");
        check("formatCents(5)", formatCents(5), "$0.05");
        check("formatCents(100)", formatCents(100), "$1.00");
        check("formatCents(0)", formatCents(0), "$0.00");
        check("formatCents(-50)", formatCents(-50), "-$0.50");
        check("formatCents(-123456)", formatCents(-123456), "-$1234.56");

        checkArr("splitCents(100,3)", splitCents(100, 3), new long[]{34, 33, 33});
        checkArr("splitCents(90,3)", splitCents(90, 3), new long[]{30, 30, 30});
        checkArr("splitCents(7,3)", splitCents(7, 3), new long[]{3, 2, 2});
        checkArr("splitCents(5,1)", splitCents(5, 1), new long[]{5});

        check("sumCents(1,2,3)", sumCentsOrSignalOverflow(1, 2, 3), 6L);
        check("sumCents(MAX,1)", sumCentsOrSignalOverflow(Long.MAX_VALUE, 1), -1L);
        check("sumCents(empty)", sumCentsOrSignalOverflow(), 0L);
    }

    static void check(String what, Object actual, Object expected) {
        boolean ok = actual.equals(expected);
        System.out.printf("%-40s got=%-14s want=%-14s %s%n",
                what, actual, expected, ok ? "PASS" : "*** FAIL ***");
        if (!ok) throw new AssertionError(what + ": expected " + expected + " got " + actual);
    }

    static void checkArr(String what, long[] actual, long[] expected) {
        boolean ok = java.util.Arrays.equals(actual, expected);
        System.out.printf("%-40s got=%-18s want=%-18s %s%n",
                what, java.util.Arrays.toString(actual),
                java.util.Arrays.toString(expected), ok ? "PASS" : "*** FAIL ***");
        if (!ok) throw new AssertionError(what);
    }
}