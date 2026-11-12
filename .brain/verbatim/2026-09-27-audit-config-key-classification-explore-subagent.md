READ-ONLY recon task. Repo: /home/me/Documents/projects/teleframe (PHP, git branch main). You MUST NOT modify, create, or delete ANY file. Do NOT run git commands that write (no add/commit/checkout/stash/reset/clean). Do NOT run the full phpunit suite or `composer verify`. EVERY shell command must be bounded with `timeout -k 5 <seconds>`. Exit 124 is a reportable failure. Never ask a question you can answer by reading code.

CONTEXT: Commit a94f90c7 "fix(config): two keys were declared, read, and unclassified" claims a self-policing mechanism catches config keys that are declared in the published config and read somewhere, but left UNCLASSIFIED in a registry. I need to know whether the mechanism ACTUALLY catches that defect class, or whether it can be silently bypassed.

YOUR SLICE: Area A only.

Investigate and report on:
1. Read `tests/Config/ConfigKeyRegistry.php` in full. Then read `tests/Config/DeclaredKeyCoverageTest.php` in full. Quote the real lines with file:line references.
2. Where does the registry of "classified" keys live? Is it a hand-maintained literal list (READ / DEAD / READ_BUT_IGNORED / READ_CONDITIONAL) or is it derived automatically from the config file? Answer definitively with quoted code.
3. HOW does DeclaredKeyCoverageTest compute the set of DECLARED keys? Does it read `src/Laravel/config/teleframe.php` (or wherever the published config lives)? Does it discover keys automatically from that array, or from a hardcoded list? Quote the derivation code.
4. HOW does it compute the set of READ keys? Does it scan `src/` text for `teleframe.foo.bar` strings, or use a hardcoded list? Quote the scanning logic. Note any exclusions/allow-lists in the reader.
5. THE KEY QUESTION: if someone adds a NEW config key to the published config array and reads it in src/, but does NOT add it to ConfigKeyRegistry, does the test FAIL (catches it) or does it slip through? Trace the exact comparison logic and the assertCount arithmetic. The test asserts hardcoded counts (151 declared, 141 READ, 5 DEAD, 0 READ_BUT_IGNORED, 5 READ_CONDITIONAL) — work out whether the arithmetic is a genuine identity check (derived declared == READ+DEAD+IGNORED+CONDITIONAL) or a tautology over the same hand-maintained arrays.
6. Is there a check that every declared key is classified AT ALL (i.e. a key present in declaredKeys() but in none of the four buckets)? Quote it. If such a check is only implicit via the count arithmetic, explain exactly why it holds or fails.
7. Identify the EXACT EDIT that would slip past: describe a concrete one-line change a hostile/future contributor could make such that the mechanism reports green while the defect exists. Consider: adding a key read via a variable-built string, adding a key read only in a docblock, adding a key read in a file the scanner excludes, adding a key and bumping the hardcoded counts, adding a key to a bucket whose name sounds safe, etc. Be concrete about which files/lines the edit touches.
8. Note: the two keys added in a94f90c7 were `teleframe.notify.transport` and `teleframe.notify.user_scope.dialog_limit`, claimed READ at NotifyServiceProvider::registerTransport() :492 and :523. Verify by reading src/Laravel/Providers/NotifyServiceProvider.php (or wherever it is) whether those reads actually exist and at those lines, and whether the READ scanner would find them. If the registry says READ but the reader scanner would NOT find the string, that's a false GREEN — report it.
9. Also check: are READ_CONDITIONAL / DEAD keys subject to the same scan verification, or are they purely declarative assertions that can go stale without any check?

Deliverable: a findings list with SEVERITY (CRITICAL/HIGH/MEDIUM/LOW), file:line, quoted real evidence lines, and what must change. Also give a direct yes/no: "does DeclaredKeyCoverageTest actually catch a declared-but-unclassified config key?" with the decisive file:line. If the mechanism is sound, say so and name what you tried to break it. If it is theatre, say so plainly and show why. Quote real code — never paraphrase from memory.

I'll start by locating and reading the key files.

Now the companion test that does the scanning, plus the commit itself.

Critical structural question: does a READ-key scanner exist at all? Let me verify and check the claimed reader sites.

Now verifying the claimed reader sites for the two new keys.

Both reads exist exactly as claimed. Now let me empirically test the mechanism's set logic in-memory (read-only, no files written).

The identity holds genuinely today. Now let me hunt for the bypass surface — the reader scanner's allow-lists and its blind spots.
