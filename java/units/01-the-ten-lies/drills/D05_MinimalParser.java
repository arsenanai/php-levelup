// D05_MinimalParser.java  -- HARD
//
// A tiny CSV field parser. This is deliberately hard because it forces you to
// be precise about char/int arithmetic, index bounds, and off-by-one reasoning
// -- with no String library to hide behind.
//
// SPEC
// ----
// parse a single CSV line into fields, honouring double-quoted fields.
//
//   - Fields are separated by commas.
//   - A field may be wrapped in double quotes to protect commas inside it.
//   - Inside quotes, "" (two consecutive quotes) means one literal quote.
//   - Whitespace is preserved exactly. No trimming.
//   - Unterminated quote -> throw IllegalArgumentException.
//   - An empty input "" (the actual two-char string) yields zero fields? NO:
//     it yields a single field: the empty string. Special-cased per spec.
//
// Examples:
//   parse("a,b,c")        -> ["a", "b", "c"]
//   parse("a,,c")         -> ["a", "", "c"]
//   parse("")             -> [""]            (one empty field)
//   parse("\"a,b\",c")    -> ["a,b", "c"]
//   parse("\"a\"\"b\"")   -> ["a\"b"]
//   parse("\"\"")         -> [""]            (quoted empty field)
//
// IMPLEMENTATION CONSTRAINTS
// --------------------------
//   - No split(). No regex. No StringTokenizer. No String.join in the parser.
//   - Use StringBuilder for field accumulation.
//   - Work with charAt() and an explicit index. Be careful with i++ placement.
//   - Method must be O(n) time and O(n) space.

import java.util.ArrayList;
import java.util.List;

public class D05_MinimalParser {

    // ---------------------------------------------------------------------
    // ---------------------------------------------------------------------
    // TODO: implement this
    //
    // Hint: you need three pieces of state -- the output list, a StringBuilder
    // for the current field, and a boolean for whether you are inside quotes.
    // The subtlety is the QUOTE-OPENER RULE: a `"` only opens a quoted section
    // at the START of a field. Elsewhere it is a literal character, which is
    // why `a"b` must parse to a single field `a"b` and not blow up.
    // ---------------------------------------------------------------------
    public static List<String> parse(String line) {
        List<String> out = new ArrayList<>();
        // TODO
        throw new UnsupportedOperationException("TODO");
    }

    // =======================================================================
    //  SELF-CHECKS
    // =======================================================================
    public static void main(String[] args) {
        check("a,b,c",          parse("a,b,c"),        new String[]{"a", "b", "c"});
        check("a,,c",           parse("a,,c"),         new String[]{"a", "", "c"});
        check("empty line",     parse(""),             new String[]{""});
        check("single",         parse("solo"),         new String[]{"solo"});
        check("trailing comma", parse("a,b,"),         new String[]{"a", "b", ""});
        check("leading comma",  parse(",a"),           new String[]{"", "a"});
        check("only comma",     parse(","),            new String[]{"", ""});
        check("spaces kept",    parse(" a , b "),      new String[]{" a ", " b "});
        check("quoted comma",   parse("\"a,b\",c"),    new String[]{"a,b", "c"});
        check("quoted escapes", parse("\"a\"\"b\""),   new String[]{"a\"b"});
        check("quoted empty",   parse("\"\""),         new String[]{""});
        check("quoted only",    parse("\"abc\""),      new String[]{"abc"});
        check("two quoted",     parse("\"a\",\"b\""),  new String[]{"a", "b"});
        check("unquoted quotes",parse("a\"b"),         new String[]{"a\"b"});
        check("empty in middle",parse("a,,,b"),        new String[]{"a", "", "", "b"});
        check("quote then more",parse("\"a\"b,c"),     new String[]{"ab", "c"});

        checkThrows("unterminated quote",   "\"abc");
        checkThrows("unterminated then comma", "\"ab,c");
        checkThrows("trailing quote escape",  "\"a\"\"");
    }

    static void check(String what, List<String> actual, String[] expected) {
        List<String> exp = java.util.Arrays.asList(expected);
        boolean ok = actual.equals(exp);
        System.out.printf("%-30s got=%-26s want=%-26s %s%n",
                what, actual, exp, ok ? "PASS" : "*** FAIL ***");
        if (!ok) throw new AssertionError(what + "\n  expected " + exp + "\n  got      " + actual);
    }

    static void checkThrows(String what, String input) {
        try {
            List<String> r = parse(input);
            System.out.printf("%-30s got=%-26s want=IllegalArgumentException  *** FAIL ***%n", what, r);
            throw new AssertionError(what + ": expected throw, got " + r);
        } catch (IllegalArgumentException e) {
            System.out.printf("%-30s threw IllegalArgumentException              PASS%n", what);
        }
    }
}