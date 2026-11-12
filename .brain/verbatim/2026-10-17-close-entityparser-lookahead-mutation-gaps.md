KILL 68 real mutation-survivor gaps in the entity scanner. Repo: /home/codeh/Documents/projects/teleframe

WHY: Infection measured `src/Core/Entities/EntityParser.php` at **65.35% covered MSI** — 404 mutants, 264 killed, **137 escaped**, 3 timed out. The single biggest family is **68 survivors in the scanner's lookahead bounds**, all from ONE root cause. Per brain-test-proof, a surviving mutant is a *demonstrated hole*, not a suspicion: the tool changed the code and the whole suite passed.

THE ROOT CAUSE (already diagnosed — trust it, then verify):
Mutations like `$i + 1 < $len` → `$i + 0`, `$i + 2 < $len` → `$i + 3`, `$j + 2 < $len` → `$j + 1`, `$chars[$j + 2]` → `$chars[$j + 0]`, `$closeBracket + 1 < $len`, `$k = $closeBracket + 1`, `$i = $closeParen + 0`.
**No test drives the markdown scanner with a delimiter in the LAST 1–2 characters of the input.** Every existing corpus case has content on both sides of the delimiter, so every end-of-string boundary is invisible.

YOUR TASK: write the boundary tests that close this family.
1. Read `src/Core/Entities/EntityParser.php` and find the exact lookahead expressions above (report each as `file:line`).
2. For EACH distinct lookahead expression, construct the smallest input that puts the delimiter against the END of the string, so that `<expr>` being true vs false changes the output. Think: unterminated `[` / `(` / backtick / `*` at end of string; a delimiter one char from the end; a nested close bracket at the very end.
3. Assert the OBSERVABLE output (entities, offsets, lengths, order) — never the internal scan state. If the parser's behaviour on a truncated input is genuinely unspecified by Telegram, say so and assert the CURRENT behaviour explicitly as the pinned contract, with a comment saying why that is the defensible pin.
4. **PROVE EACH TEST:** the rule is a new test must be shown to FAIL when the defect is planted. Plant the specific mutation (e.g. change `$i + 1` to `$i + 0`), run, paste RED, restore, paste GREEN. A test that was never observed red is not a fix.
5. Re-run Infection on the same scope and report the NEW covered MSI and how many of the 68 died. Scope note from the measuring lane: `phpUnit.configDir` (NOT `phpUnitConfig`) points at a dir holding `phpunit.xml`; `source.directories` must be ABSOLUTE because they resolve against the config file's dir. Put configs in `/tmp`, not the repo. Covering files: `tests/Core/EntityParserTest.php`, `tests/Core/EntityIndependentOraclePropertyTest.php`, `tests/Core/EntityLengthExcludesTrailingWhitespaceTest.php`, `tests/Message/EntityParserW17Test.php`, `tests/Message/MarkdownEntityParserTest.php`. ALWAYS pass `--with-timeouts` — the 3 timeouts are infinite loops that default settings score as KILLS; without it the number is inflated and lying.

HARD RULES: `preg_*()` banned in src/** — and do not introduce it into tests either. No `@generated` edits. The editor formatter rewrites whole files on save (snake_case, strips `new X()` parens) — use surgical script patches and re-read your diff. Never the full suite; targeted only; every command `timeout -k 5`.

DELIVERABLE: `.brain/evidence/2026-10-17-mutation-scanner-lookahead.md` — per lookahead expression: `file:line`, the boundary input, the red output, the green output, and the survivors closed. Then report NEW covered MSI, old vs new, and which of the 68 (if any) you could NOT kill and why.

DO NOT commit. DO NOT weaken an assertion to make something pass. If a mutant is genuinely equivalent, prove equivalence with a concrete example.

I'll start by setting the goal, then probe the skill stack and read the parser.

Now let me examine the test setup and existing entity tests.

Baseline reproduced (404 mutants, 137 escaped). Now let me extract the exact escaped-mutant work list.

Baseline reproduced exactly: **404 mutants, 137 escaped**. Let me confirm the 68-family membership precisely and build a differential probe.

Two more targeted inputs needed. Let me add them and re-run the differential.

Now let me machine-check the equivalence claim for the 29 unkillable mutants with an exhaustive search over all short strings.

All 68 classified. Now writing the boundary test file.

One assertion was wrong — the branch consumes the markup and drops only the entity. Let me correct it to the real behaviour.

GREEN: 22 tests. Now the RED proofs — planting each specific mutation by line number.

4 mutations didn't go red — I need to attribute the same-named mutants precisely. Let me redo the equivalence proof with exact per-mutant identification.
