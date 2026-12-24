// Jc.java -- the course runner.
//
// Everything the course needs to track, with zero external dependencies:
//   ./jc log 01 46     record mastery for a unit
//   ./jc today         units due for spaced-repetition review
//   ./jc status        per-domain readiness vs the 1Z0-830 pass bar
//   ./jc reset         wipe progress
//
// Ledger format is JSON, but we hand-roll the read/write rather than depend on
// a library -- that is the whole point of this course. A tiny, deliberate
// subset is enough: flat objects of scalars, plus one array of strings.

import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.time.LocalDate;
import java.time.temporal.ChronoUnit;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

public class Jc {

    static final Path LEDGER = Paths.get("journal/progress.json");

    // 1Z0-830 domain -> the unit that covers it.
    static final String[][] DOMAIN_UNIT = {
        {"Types & Text",        "01"},
        {"Controlling Flow",    "01"},
        {"Object-Oriented",     "02"},
        {"Exceptions",          "04"},
        {"Arrays & Collections","05"},
        {"Generics",            "06"},
        {"Streams & Lambdas",   "07"},
        {"Date/Time",           "08"},
        {"Concurrency",         "09"},
        {"Packaging & JPMS",    "12"},
        {"I/O",                 "11"},
    };

    // Estimated share of the 50 exam questions, used to weight readiness.
    static final String[][] DOMAIN_WEIGHT = {
        {"Types & Text",         "12"},
        {"Controlling Flow",     "8"},
        {"Object-Oriented",      "14"},
        {"Exceptions",           "10"},
        {"Arrays & Collections", "14"},
        {"Generics",             "8"},
        {"Streams & Lambdas",    "10"},
        {"Date/Time",            "4"},
        {"Concurrency",          "10"},
        {"Packaging & JPMS",     "4"},
        {"I/O",                  "6"},
    };

    // Spaced repetition: intervals in days, indexed by consecutive correct reviews.
    static final int[] INTERVALS = {1, 3, 7, 16, 35};

    static final int PASS_PCT = 68;   // 1Z0-830 pass mark
    static final int READY_PCT = 75;  // our safety margin

    public static void main(String[] args) {
        if (args.length == 0) { usage(); return; }
        try {
            switch (args[0]) {
                case "log"   -> log(args);
                case "today" -> today();
                case "status"-> status();
                case "reset" -> reset();
                default      -> { usage(); System.exit(1); }
            }
        } catch (Exception e) {
            System.err.println("error: " + e.getMessage());
            System.exit(1);
        }
    }

    static void usage() {
        System.out.println("""
            jc -- Java course runner

              ./jc log <unit> <score>   record mastery, e.g. ./jc log 01 46
              ./jc today               units due for review today
              ./jc status              per-domain readiness
              ./jc reset               erase all progress
            """);
    }

    // ---------------------------------------------------------------- log ---

    static void log(String[] args) throws IOException {
        if (args.length < 3) throw new IllegalArgumentException("usage: log <unit> <score> [max]");
        String unit = args[1].length() == 1 ? "0" + args[1] : args[1];
        int score = Integer.parseInt(args[2]);
        int max = args.length > 3 ? Integer.parseInt(args[3]) : 50;
        if (score < 0 || score > max) throw new IllegalArgumentException("score out of range");

        Ledger l = Ledger.load();
        Unit u = l.units.getOrDefault(unit, new Unit(unit));
        u.score = score;
        u.max = max;
        u.pct = (int) Math.round(100.0 * score / max);
        u.attempts++;
        u.streak = u.pct >= PASS_PCT ? u.streak + 1 : 0;
        u.lastReviewed = LocalDate.now().toString();
        u.nextReview = LocalDate.now()
                .plusDays(INTERVALS[Math.min(u.streak, INTERVALS.length - 1)])
                .toString();
        l.units.put(unit, u);
        l.save();

        System.out.printf("logged unit %s: %d/%d (%d%%)%n", unit, score, max, u.pct);
        System.out.printf("  streak %d -> next review %s%n", u.streak, u.nextReview);
        if (u.pct < PASS_PCT) {
            System.out.println("  below the 68% pass bar. re-run the unit, then log again.");
        }
    }

    // -------------------------------------------------------------- today ---

    static void today() throws IOException {
        Ledger l = Ledger.load();
        if (l.units.isEmpty()) {
            System.out.println("no progress yet. start with units/01-the-ten-lies/lesson.md");
            return;
        }
        LocalDate today = LocalDate.now();
        List<String> due = new ArrayList<>();
        List<String> upcoming = new ArrayList<>();

        l.units.forEach((id, u) -> {
            if (u.nextReview == null) return;
            LocalDate d = LocalDate.parse(u.nextReview);
            if (!d.isAfter(today)) due.add(id);
            else upcoming.add(id + " (" + ChronoUnit.DAYS.between(today, d) + "d)");
        });

        if (due.isEmpty()) {
            System.out.println("nothing due today. next up: " + String.join(", ", upcoming));
        } else {
            System.out.println("DUE FOR REVIEW:");
            due.forEach(id -> System.out.printf("  unit %s  %d%%  last %s%n",
                    id, l.units.get(id).pct, l.units.get(id).lastReviewed));
            System.out.println("\npredict-before-you-run. no notes, no search.");
        }
    }

    // ------------------------------------------------------------- status ---

    static void status() throws IOException {
        Ledger l = Ledger.load();
        Map<String, Integer> weight = new LinkedHashMap<>();
        for (String[] d : DOMAIN_WEIGHT) weight.put(d[0], Integer.parseInt(d[1]));

        System.out.println("1Z0-830 readiness  (pass bar " + PASS_PCT + "%, our bar " + READY_PCT + "%)");
        System.out.println("-".repeat(62));

        int weighted = 0, totalW = 0;
        List<String> weak = new ArrayList<>();

        for (String[] d : DOMAIN_UNIT) {
            String domain = d[0], unit = d[1];
            int w = weight.getOrDefault(domain, 5);
            Unit u = l.units.get(unit);
            int pct = u == null ? 0 : u.pct;

            weighted += pct * w;
            totalW += w;
            if (pct < READY_PCT) weak.add(domain);

            // Domain-specific bars: these two are the classic sinks.
            int bar = switch (domain) {
                case "Generics", "Concurrency" -> 85;
                default -> READY_PCT;
            };
            System.out.printf("  %-24s unit %s  %3d%%  w=%-3d %s%n",
                    domain, unit, pct, w, bar(pct, bar));
        }

        double overall = totalW == 0 ? 0 : weighted / (double) totalW;
        System.out.println("-".repeat(62));
        System.out.printf("  WEIGHTED READINESS: %.1f%%%n", overall);
        if (totalW > 0 && weighted == 0) {
            System.out.println("  (no units logged yet -- start with units/01-the-ten-lies/lesson.md)");
        }

        boolean gen = unitPct(l, "06") >= 85;
        boolean con = unitPct(l, "09") >= 85;
        System.out.printf("  Generics   >= 85%% : %s%n", gen ? "yes" : "NO");
        System.out.printf("  Concurrency>= 85%% : %s%n", con ? "yes" : "NO");

        if (overall >= READY_PCT && gen && con && weak.isEmpty()) {
            System.out.println("\n  READY FOR THE EXAM (provisionally). Take a real 50-question mock next.");
        } else {
            if (weighted == 0) {
                System.out.println("\n  NOT READY. nothing logged yet.");
            } else {
                System.out.println("\n  NOT READY. weakest: " + String.join(", ", weak));
            }
        }
    }

    static int unitPct(Ledger l, String unit) {
        Unit u = l.units.get(unit);
        return u == null ? 0 : u.pct;
    }

    static String bar(int pct, int threshold) {
        int filled = pct / 5;
        StringBuilder sb = new StringBuilder("[");
        for (int i = 0; i < 20; i++) sb.append(i < filled ? '#' : '.');
        sb.append("] ");
        sb.append(pct >= threshold ? "ok" : "below " + threshold);
        return sb.toString();
    }

    // -------------------------------------------------------------- reset ---

    static void reset() throws IOException {
        if (Ledger.load().units.isEmpty()) { System.out.println("already empty."); return; }
        try (var in = System.in) {
            System.out.print("This deletes all recorded progress. Type 'yes' to confirm: ");
            String s = new String(in.readAllBytes()).trim();
            if (!s.equalsIgnoreCase("yes")) { System.out.println("cancelled."); return; }
        }
        Files.deleteIfExists(LEDGER);
        System.out.println("progress cleared.");
    }

    // ------------------------------------------------------------- model ---

    static class Unit {
        String id = "", score0 = "0", max0 = "50", lastReviewed = "", nextReview = "";
        int score, max, pct, attempts, streak;

        Unit(String id) { this.id = id; }

        Map<String, String> fields() {
            Map<String, String> m = new LinkedHashMap<>();
            m.put("score", String.valueOf(score));
            m.put("max", String.valueOf(max));
            m.put("pct", String.valueOf(pct));
            m.put("attempts", String.valueOf(attempts));
            m.put("streak", String.valueOf(streak));
            m.put("lastReviewed", lastReviewed);
            m.put("nextReview", nextReview);
            return m;
        }
    }

    /** Minimal ledger: a map of unit id -> scalar fields. */
    static class Ledger {
        Map<String, Unit> units = new LinkedHashMap<>();

        static Ledger load() throws IOException {
            Ledger l = new Ledger();
            if (!Files.exists(LEDGER)) return l;
            String raw = Files.readString(LEDGER, StandardCharsets.UTF_8);
            // Only the unit objects live inside the top-level "units" array, so
            // parse each object that actually carries an "id" key.
            for (Map<String, String> obj : Json.parseObjects(raw)) {
                if (!obj.containsKey("id")) continue;
                String id = obj.get("id");
                Unit u = new Unit(id);
                u.score   = num(obj, "score", 0);
                u.max     = num(obj, "max", 50);
                u.pct     = num(obj, "pct", 0);
                u.attempts= num(obj, "attempts", 0);
                u.streak  = num(obj, "streak", 0);
                u.lastReviewed = obj.getOrDefault("lastReviewed", "");
                u.nextReview   = obj.getOrDefault("nextReview", "");
                l.units.put(id, u);
            }
            return l;
        }

        void save() throws IOException {
            Files.createDirectories(LEDGER.getParent());
            StringBuilder sb = new StringBuilder("{\n  \"units\": [\n");
            int i = 0;
            for (Unit u : units.values()) {
                sb.append("    { \"id\": \"").append(u.id).append("\"");
                u.fields().forEach((k, v) ->
                        sb.append(", \"").append(k).append("\": \"").append(v).append("\""));
                sb.append(i++ < units.size() - 1 ? " },\n" : " }\n");
            }
            sb.append("  ]\n}\n");
            Files.writeString(LEDGER, sb.toString(), StandardCharsets.UTF_8);
        }

        static int num(Map<String, String> o, String k, int dflt) {
            try { return Integer.parseInt(o.getOrDefault(k, String.valueOf(dflt))); }
            catch (NumberFormatException e) { return dflt; }
        }
    }

    /**
     * A deliberately tiny JSON reader. It walks the text tracking brace depth
     * and only decodes objects at depth 2 (the unit records inside the
     * top-level "units" array), each mapping string keys to string scalars.
     *
     * Naive "indexOf('{') then indexOf('}')" splitting is WRONG here: the outer
     * object and its array open before the first unit, so it merges them into
     * one bogus record and silently loses every key. Depth tracking avoids that.
     */
    static class Json {
        static List<Map<String, String>> parseObjects(String raw) {
            List<Map<String, String>> out = new ArrayList<>();
            int i = 0, depth = 0, start = -1;

            while (i < raw.length()) {
                char c = raw.charAt(i);
                if (c == '"') {                      // skip over string literals
                    i++;
                    while (i < raw.length()) {
                        if (raw.charAt(i) == '\\') { i += 2; continue; }
                        if (raw.charAt(i) == '"') break;
                        i++;
                    }
                } else if (c == '{') {
                    if (depth == 1) start = i + 1;    // an object inside "units"
                    depth++;
                } else if (c == '}') {
                    depth--;
                    if (depth == 1 && start >= 0) {
                        out.add(decode(raw.substring(start, i)));
                        start = -1;
                    }
                }
                i++;
            }
            return out;
        }

        /** Decode a flat "key": "value", ... body into a map. */
        static Map<String, String> decode(String body) {
            Map<String, String> obj = new LinkedHashMap<>();
            int i = 0;
            while (i < body.length()) {
                int kStart = body.indexOf('"', i);
                if (kStart < 0) break;
                int kEnd = body.indexOf('"', kStart + 1);
                if (kEnd < 0) break;
                String key = body.substring(kStart + 1, kEnd);

                int colon = body.indexOf(':', kEnd);
                if (colon < 0) break;
                int vStart = body.indexOf('"', colon);
                if (vStart < 0) break;
                int vEnd = body.indexOf('"', vStart + 1);
                if (vEnd < 0) break;

                obj.put(key, body.substring(vStart + 1, vEnd));
                i = vEnd + 1;
            }
            return obj;
        }
    }
}