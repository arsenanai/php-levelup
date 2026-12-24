// D01_Ascii.java  -- WARM
//
// Goal: become so comfortable that char IS a number that you stop reaching for
//        String when a single letter is involved.
//
// Rules:
//   - Do NOT use String for letters. char and int only.
//   - Every method has a self-check. Run and make the SELF-CHECKS pass.
//   - If you get stuck, read the hint at the bottom. If STILL stuck, read
//     drills/SOLUTIONS.md.

public class D01_Ascii {

    // ---- 1. ROT13 on a single char -----------------------------------------
    // Return the character 13 places after c, wrapping within a-z.
    // 'a' -> 'n', 'n' -> 'a', 'z' -> 'm'
    // HINT: subtract 'a' to get an offset 0..25, add 13, take % 26, add 'a' back.
    static char rot13(char c) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ---- 2. Is it a digit? -------------------------------------------------
    // Return true for '0'..'9'. Do NOT use Character.isDigit.
    static boolean isAsciiDigit(char c) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ---- 3. Hex digit -> value --------------------------------------------
    // '0'..'9' -> 0..9, 'a'..'f' -> 10..15, 'A'..'F' -> 10..15.
    // Assume the input is always a valid hex digit.
    static int hexValue(char c) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ---- 4. Letter distance ------------------------------------------------
    // Number of steps from c1 to c2, both assumed lowercase a-z.
    // HINT: 'z' - 'a' is 25 (see the lesson). Two chars are ints already.
    static int letterDistance(char c1, char c2) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ---- 5. Digit count of a positive long -------------------------------
    // How many decimal digits. 0 has 1 digit. No String allowed.
    static int digitCount(long value) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // ---- 6. The payoff ------------------------------------------------------
    // Sum of every char's numeric value. This is a checksum-style function.
    // The famous demo string is FJFIQUERIFJVA, which sums to 972.
    // 'a'+1 is 98, so you never need String.charAt(int) here -- but note that
    // chars.charAt(0) is the char 'F', NOT the int 70. That asymmetry is the
    // whole lesson of this drill.
    static int checksum(char[] chars) {
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // =======================================================================
    //  SELF-CHECKS -- do not delete. Fix the code above until these all pass.
    // =======================================================================
    public static void main(String[] args) {
        check("rot13('a')", rot13('a'), 'n');
        check("rot13('n')", rot13('n'), 'a');
        check("rot13('z')", rot13('z'), 'm');
        check("rot13('g')", rot13('g'), 't');

        check("isAsciiDigit('5')", isAsciiDigit('5'), true);
        check("isAsciiDigit('z')", isAsciiDigit('z'), false);
        check("isAsciiDigit(' ')", isAsciiDigit(' '), false);

        check("hexValue('0')", hexValue('0'), 0);
        check("hexValue('9')", hexValue('9'), 9);
        check("hexValue('a')", hexValue('a'), 10);
        check("hexValue('f')", hexValue('f'), 15);
        check("hexValue('A')", hexValue('A'), 10);

        check("letterDistance('a','z')", letterDistance('a', 'z'), 25);
        check("letterDistance('c','f')", letterDistance('c', 'f'), 3);
        check("letterDistance('f','c')", letterDistance('f', 'c'), -3);

        check("digitCount(0)", digitCount(0), 1);
        check("digitCount(7)", digitCount(7), 1);
        check("digitCount(12345)", digitCount(12345), 5);
        check("digitCount(1_000_000_000L)", digitCount(1_000_000_000L), 10);
        check("digitCount(Long.MAX_VALUE)", digitCount(Long.MAX_VALUE), 19);

        check("checksum(\"FJFIQUERIFJVA\")",
                checksum("FJFIQUERIFJVA".toCharArray()), 972);
    }

    static void check(String what, Object actual, Object expected) {
        boolean ok = actual.equals(expected);
        System.out.printf("%-34s got=%-12s want=%-12s %s%n",
                what, actual, expected, ok ? "PASS" : "*** FAIL ***");
        if (!ok) {
            throw new AssertionError(what + ": expected " + expected + " but got " + actual);
        }
    }
}