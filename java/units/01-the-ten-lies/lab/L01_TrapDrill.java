// L01_TrapDrill.java
//
// THE RULE OF THIS COURSE:
//   Never run this file until you have written your predictions in PREDICT.md.
//
//   The exam gives you 90 minutes, 50 questions, no compiler and no docs.
//   The only way to survive that is to make your brain do the JVM's work.
//   So: predict -> commit -> run -> explain any mismatch.
//
// How to run:   java units/01-the-ten-lies/lab/L01_TrapDrill.java
// (single-file source launcher, JEP 330; no build step, no dependencies)

import java.util.ArrayList;
import java.util.Arrays;
import java.util.Iterator;
import java.util.List;

public class L01_TrapDrill {

    // ---------- helpers ----------
    static void p(String label, Object value) {
        System.out.println(String.format("%-46s => %s", label, value));
    }

    static class Box {
        int v;
        Box(int v) { this.v = v; }
        public String toString() { return "Box(" + v + ")"; }
    }

    // Trap 1: "Java passes objects by reference"
    static void reassignBox(Box b) {
        b = new Box(999);          // looks like it "changes" the caller's object
    }

    static void mutateBox(Box b) {
        b.v = 999;                 // this one really does change it
    }

    static void pushTo(List<String> list) {
        list.add("added-by-method");
    }

    // Trap 6: String is immutable
    static String append(String s) {
        s = s + "!";               // rebinds the local; caller's String untouched
        return s;
    }

    public static void main(String[] args) {

        System.out.println("=== L01 TRAP DRILL ===");

        // --- 1. Pass-by-value, both flavours ---------------------------------
        Box original = new Box(1);
        reassignBox(original);
        p("1a Box after reassignBox", original);
        mutateBox(original);
        p("1b Box after mutateBox", original);

        List<String> list = new ArrayList<>();
        pushTo(list);
        p("1c List after pushTo", list);

        // --- 2. == vs .equals() --------------------------------------------
        Integer i127a = 127, i127b = 127;
        Integer i128a = 128, i128b = 128;
        p("2a Integer 127 == 127", i127a == i127b);
        p("2b Integer 128 == 128", i128a == i128b);
        p("2c Integer 128 .equals 128", i128a.equals(i128b));

        String litA = "java";
        String litB = "ja" + "va";
        String newA = new String("java");
        p("2d \"java\" == \"ja\"+\"va\"", litA == litB);
        p("2e \"java\" == new String(...)", litA == newA);
        p("2f \"java\".equals(new String(...))", litA.equals(newA));

        // --- 3. int is a fixed 32-bit box that silently wraps ---------------
        int max = Integer.MAX_VALUE;
        p("3a Integer.MAX_VALUE", max);
        p("3b Integer.MAX_VALUE + 1", max + 1);
        p("3c Integer.MIN_VALUE", Integer.MIN_VALUE);
        p("3d Integer.MIN_VALUE - 1", Integer.MIN_VALUE - 1);
        p("3e (long)MAX + 1", (long) max + 1);
        p("3f Integer.parseInt(\"2147483648\")",
                safeParseInt("2147483648"));

        // --- 4. Integer division truncates toward zero; % takes dividend sign
        p("4a 7 / 2", 7 / 2);
        p("4b -7 / 2", -7 / 2);
        p("4c 7 / -2", 7 / -2);
        p("4d -7 % 2", -7 % 2);
        p("4e 7 % -2", 7 % -2);
        p("4f -7 % -2", -7 % -2);
        p("4g 7.0 / 2", 7.0 / 2);
        p("4h (double)(7 / 2)", (double) (7 / 2));
        p("4i 7 / 2.0", 7 / 2.0);
        p("4j Math.floorDiv(-7, 2)", Math.floorDiv(-7, 2));
        p("4k Math.floorMod(-7, 2)", Math.floorMod(-7, 2));

        // --- 5. char is an unsigned 16-bit NUMBER, not a letter -------------
        char c = 'a';
        p("5a 'a'", c);
        p("5b 'a' + 1", c + 1);
        p("5c (char)('a' + 1)", (char) (c + 1));
        p("5d \"\" + 'a'", "" + c);
        p("5e 'a' == 97", c == 97);
        p("5f Character.isLetter(c)", Character.isLetter(c));
        p("5g 'z' - 'a'", 'z' - 'a');

        // --- 6. String is immutable -----------------------------------------
        String s = "count:";
        String s2 = s;
        s2 += "42";
        p("6a String after s2 += ...", s);
        p("6b String s2", s2);
        p("6c append(s) returns", append(s));

        // --- 7. Arrays are fixed-length AND covariant (the killer) ----------
        Object[] asObjects = new String[2];
        p("7a Object[] = new String[2] compiles", asObjects.length);
        p("7b now store an Integer in it", storeInt(asObjects));

        p("7c String[] is an Object[]",
                Object.class.isAssignableFrom(String[].class));
        try {
            Object[] bad = new String[1];
            bad[0] = Integer.valueOf(1);
            p("7d assigning Integer to String[]", "no throw");
        } catch (Throwable t) {
            p("7d assigning Integer to String[]", t.getClass().getSimpleName());
        }

        // --- 8. Static types: the compiler is a gate, not a suggestion ------
        p("8a String.valueOf(42)", String.valueOf(42));
        p("8b String.valueOf('c')", String.valueOf('c'));
        p("8c \"n=\" + 42", "n=" + 42);
        p("8d \"n=\" + 'c'", "n=" + 'c');
        p("8e \"n=\" + 42 + 'c'", "n=" + 42 + 'c');
        p("8f String + null", "n=" + (String) null);
        p("8g char + String", 'a' + "bc");
        p("8h 'a' + \"bc\" == \"abc\"?", 'a' + "bc" == "abc");

        // --- 9. The ConcurrentModificationException rule (see lesson) -------
        p("9a  remove(1) via Iterator.remove()", removeViaIterator(1));
        p("9b  remove(1) via List.remove()", removeViaList(1));
        p("9c  remove(2) via List.remove()  <-- surprise", removeViaList(2));
        p("9d  remove(0) via List.remove()", removeViaList(0));
        p("9e  remove(3) via List.remove()", removeViaList(3));

        // --- 10. The ternary operator has a TYPE, and it can surprise you ---
        p("10a true ? 1 : 2.0", true ? 1 : 2.0);
        p("10b false ? 'a' : 98   (98 fits in char!)", false ? 'a' : 98);
        int notAConstant = 98;
        p("10c false ? 'a' : notAConstant", false ? 'a' : notAConstant);
        p("10d false ? 'a' : 98 + 1", false ? 'a' : 98 + 1);

        System.out.println("=== end ===");
    }

    static String safeParseInt(String s) {
        try {
            return String.valueOf(Integer.parseInt(s));
        } catch (Throwable t) {
            return t.getClass().getSimpleName() + ": " + t.getMessage();
        }
    }

    static String storeInt(Object[] arr) {
        try {
            arr[0] = Integer.valueOf(7);
            return "stored, value=" + arr[0];
        } catch (Throwable t) {
            return t.getClass().getSimpleName() + ": " + t.getMessage();
        }
    }

    static String removeViaIterator(int idx) {
        List<String> l = new ArrayList<>(List.of("a", "b", "c", "d"));
        try {
            Iterator<String> it = l.iterator();
            for (int i = 0; i < idx; i++) it.next();
            it.next();
            it.remove();
            while (it.hasNext()) it.next();
            return "ok " + l;
        } catch (Throwable t) {
            return t.getClass().getSimpleName() + " partial=" + l;
        }
    }

    static String removeViaList(int idx) {
        List<String> l = new ArrayList<>(List.of("a", "b", "c", "d"));
        try {
            int seen = 0;
            for (String ignored : l) {
                if (seen++ == idx) l.remove(idx);
            }
            return "ok " + l;
        } catch (Throwable t) {
            return t.getClass().getSimpleName() + " partial=" + l;
        }
    }
}