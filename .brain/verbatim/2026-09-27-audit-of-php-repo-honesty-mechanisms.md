READ-ONLY ADVERSARIAL AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main).

HARD CONSTRAINTS — violating any is a failure:
1. Do NOT modify, create, or delete ANY file. This is the most important constraint: your slice is ABOUT a test that asserts a collection is empty, and the temptation will be to prove your point by adding an entry. DO NOT. Instead, reason precisely about what edit WOULD slip through and describe it. No git command that writes.
2. Do NOT run the full `vendor/bin/phpunit`, no `composer verify`. The tree is DIRTY (two other agents working) so a test run reports their noise. Reason from source and read test bodies. You may run a single targeted test file ONLY if you must, bounded, and you must say the tree was dirty.
3. EVERY command bounded: `timeout -k 5 <seconds>`. Exit 124 is a named reportable failure.
4. Never ask a question you can answer by reading code.
5. You MAY spawn your own subagents (depth up to 5) and MUST wait for and collect all of them.

YOUR SLICE: THE HONESTY MACHINERY — "the part most likely to rot". Three self-policing mechanisms claim to catch specific classes of defect. Your job is to find out whether they actually catch them, by reading the code and reasoning about the edits that would slip past.

A) Commit a94f90c7 "fix(config): two keys were declared, read, and unclassified"
   Inspect: `git show a94f90c7`. Claim: two config keys were declared and read but left UNCLASSIFIED, and the commit classifies them.
   - Find the mechanism that decides whether a config key is "classified". Where does the registry of classified keys live? Is it a list that must be manually extended, or is it derived from the config file automatically?
   - THE KEY QUESTION: if a host or a future commit adds a NEW config key that is declared in the published config and read somewhere, but NOT added to the classification list, is that CAUGHT? Or can it slip in silently? Describe the exact edit that would slip through.
   - Is the classification derived automatically from the config array (so it cannot drift), or hand-maintained (so it drifts the moment someone adds a key)?

B) `WorkflowTypeCatalog` — empty `ACKNOWLEDGED_UNSERVED`, gaps recorded through a CONSTRUCTOR MAP.
   Find the class (likely under src/Schema/ or src/Teleframe/). Inspect: `git show 2350ff61` and `git show 9c44f927`.
   - What is the constructor map? How are gaps recorded, and by whom?
   - Claim to test: an UNSERVED workflow type is caught/visible. Try to add a type that is neither served nor acknowledged — can it exist? What happens?
   - Is the served set derived from the actual code (e.g. the registered task queues / service methods) or hand-maintained? A hand-maintained set that claims a type is served when the code does not serve it is the dangerous direction — that would make a false GREEN. Check the DIRECTION of the failure for both sets: does an unserved-but-acknowledged type silently pass? does a served-but-actually-broken type pass?

C) `tests/Schema/CatalogueBoundaryIsEnforcedTest` — an empty `KNOWN_PROSE_DISAGREEMENTS` that the test ASSERTS IS EMPTY.
   Inspect: `git show 791d6bcd`, then read the test.
   - The design: if prose and code disagree, the disagreement must be RECORDED in `KNOWN_PROSE_DISAGREEMENTS`; the test asserts that list is empty. So the list existing-and-empty is the passing state, and a prose disagreement should force an entry.
   - THE KEY QUESTION: does the test actually COMPARE the prose against the code, or does it only assert a hardcoded array is empty? An assertion that a manually-maintained array is empty can NEVER fail on its own — it fails only if some other code path populates that array automatically. Find out which it is. If the array is only ever populated by a human writing an entry, then the "test" is theatre: a prose drift never populates it, and the test passes forever.
   - Determine: what is the SOURCE OF TRUTH for the prose? Which doc file(s) does the test read? What exactly does it parse out of them, and how does it compare to the code? Show the comparison logic.
   - Try to construct a prose sentence that is now FALSE (a number or a count that the code contradicts) and determine whether the test would catch it. Do not make the edit — describe it.

REPORT FORMAT:
- Findings: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — what is wrong — evidence (quoted real lines) — what must change.
- For EACH of A, B, C: a direct yes/no — "does this actually catch what it claims?" with the decisive file:line and quoted code. If the answer is "it is theatre", say so plainly and show why.
- Describe the EXACT edit that would slip past each mechanism.
- Name the strongest thing you tried. If an area is genuinely sound, say so and name what you tried.

I'll start by reading the commits and the relevant code directly, then fan out subagents for the independent areas.

Now let me fan out three read-only recon subagents (one per area) while I read the decisive files myself.
