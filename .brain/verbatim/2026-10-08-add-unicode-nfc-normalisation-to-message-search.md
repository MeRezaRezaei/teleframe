You are an L2 agent (child level L2 of an L0 orchestrator). You own ONE goal end to end: add Unicode NFC normalisation to the message search path so canonically-equivalent text matches, and declare the `ext-intl` dependency that makes it correct. You must NOT widen into any other concern — another agent owns `bytes` column widths in src/Laravel/Migrations/, and another owns the footprint measurement. Touching either is level drift.

FIRST ACTION, before anything else: append a row to `docs/agent-registry.md` tail with these fields — id `nfc-normalisation`, level `L2`, rung `execution`, parent `L0-orchestrator`, artifact `src/Teleframe/Message/MessageSearchIndexer.php` + `MessageSearchQuery.php` + `composer.json`, start time. Then proceed.

REPO: /home/me/Documents/projects/teleframe, branch main. THE TREE IS DIRTY AND OTHER AGENTS ARE WORKING IN IT. Never run `git add -A`, never commit, never revert, never `git checkout`/`stash`. Stage nothing. Only touch YOUR OWN files.

THE DEFECT (verified):
No Unicode normalisation exists anywhere in `src/`. A precise grep for `Normalizer`/`normalizer_normalize`/`iconv`/`grapheme*` returns nothing. The only case-folding is `mb_strtolower()` at `src/Teleframe/Message/MessageSearchIndexer.php:212`, which produces NEITHER NFC NOR NFD.

Consequence: a canonically-decomposed `é` (U+0065 U+0301) and a precomposed `é` (U+00E9) become two different tokens, and neither matches the other. This is precisely the failure UAX #15 exists to prevent — https://unicode.org/reports/tr15/: "If two strings x and y are canonical equivalents, then toNFC(x) = toNFC(y)".

It is SILENT and it fails in the dangerous direction. The search path depends on byte-identical agreement between the writer's tokenizer and the reader's tokenizer — see the stated invariant at `src/Teleframe/Message/MessageSearchIndexer.php:175-181`. Canonical equivalence breaks that guarantee and produces FALSE NEGATIVES (misses), the same defect class as the token-cap bug already documented there.

Under MySQL's `utf8mb4_unicode_ci` collation an equality test WOULD fold these forms; under SQLite's default `BINARY` collation it would NOT. So the bug is engine-dependent, which is why nobody caught it.

YOUR DELIVERABLES:
1. Apply NFC at **BOTH** write and read points on the search path. Find every place a message's text is tokenised for storage and every place a query's tokens are built, and normalise both. A one-sided fix does not work — prove why in your reasoning.
2. Decide and state the normalisation FORM. Use **NFC only**. Do NOT use NFKC or NFD: UAX #15 warns "Normalization Forms KC and KD must not be blindly applied to arbitrary text. Because they erase many formatting distinctions, they will prevent round-trip conversion." Quote this in your docblock.
3. Decide where normalisation sits relative to `mb_strtolower()` and relative to `MAX_TOKEN_BYTES`/`MAX_TOKENS` truncation. The current truncation is at `MessageSearchIndexer.php:166-173` and `:481-496` (cutting on a character boundary with `mb_strcut()` so the driver's stored token matches the query token byte for byte). Reason explicitly about whether normalisation changes any byte-bound arithmetic — NFC can change string LENGTH (a precomposed é is 2 bytes, decomposed is 3), so the 255-byte cut point can land differently. State the order you chose and defend it.
4. Handle the **existing data** problem honestly. Existing rows in `tf_message_search` were written without normalisation, so they will not match normalised queries. Options: (a) a reindex command, (b) accept the divergence and document it, (c) normalise at read time only, which fixes queries but leaves stored tokens unnormalised. Pick one, implement it if it is (a) or (c), and record the migration cost. Do NOT silently ship a fix that makes previously-findable messages unfindable — that would trade a false negative for a worse one.
5. Add `ext-intl` to the `require` block of `composer.json`. `Normalizer` is a PHP INTL class; it is NOT part of ext-mbstring. I have measured that intl IS loaded on this host, but it is NOT declared as a dependency — so the code would fatal on a host without it. Add it in the same alphabetical position as the other `ext-*` entries (bcmath, dom, fileinfo, gmp, hash, json, libxml, mbstring, openssl, pdo, sodium, zlib).
6. Decide whether to DEGRADE GRACEFULLY if intl is missing. The repo has a house pattern for this (`ext-amqp` is a `suggest`, and `src/Laravel/Store/Queue/AmqpUploadQueue.php` refuses to arm without it). Recommend either hard-require or guarded-degradation, and implement whichever you argue for. State the trade-off: hard-require is simpler and honest about the requirement; guarded-degradation keeps the package installable but silently reintroduces the bug for anyone who opts out. **My read is that a silent correctness bug is worse than an install-time error, but this is your call to make and defend.**
7. Tests in `tests/` with a name no other agent will collide with, covering: decomposed query matching precomposed stored text and vice versa; a token whose NFC form exceeds the 255-byte cut; and the truncation-order invariant that writer and reader still agree. Note that a real Turkish-dotless-i / German-sharps-s case (`mb_strtolower` is not Unicode case folding) may be worth a test — `mb_strtolower` is locale-sensitive and can be an order of magnitude slower under a Turkish locale; check how the repo currently calls it and whether that is a latent hazard worth recording.
8. An entry in `docs/decisions.md` recording the decision, alternatives, why, and what would falsify it. Append only — never rewrite existing decisions.

HARD CONSTRAINTS (violating any is a failure):
- **ZERO regex.** `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*` — phpstan `disallowedFunctionCalls` enforces it. The tokenizer is `strtr()` over a literal separator map plus `explode()` precisely because of this (`MessageSearchIndexer.php:85-113`). Your normalisation must not introduce `preg_*`.
- Generated artifacts NEVER hand-edited: `src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`, `docs/schema/fidelity-audit.md`.
- Session strings are credentials — never commit `.env`, tests never need real credentials.
- Do NOT touch `src/Laravel/Migrations/` — another agent owns that directory. If you conclude a migration is needed for the reindex, write it as a proposal in your report and say exactly what it should contain; do not create the file.
- One test class per file. `tests/` mirrors `src/` by coverage area, not as a literal directory tree — most suites sit flat, and only Control/Daemon/Realtime nest under `tests/Teleframe/`.

Every command bounded: `timeout -k 5 <secs> <cmd>` (10-40s reads). Exit 124 is a NAMED FAILURE you report — never a silent retry loop. Do not wait on a long test suite in a terminal; bounded local spot-checks behind a timeout are fine, the full suite belongs to GitLab CI via `glab`.

You MAY nest further subagents (your children are L3, depth cap 5) if you split the work — you are explicitly permitted and encouraged to parallelise.

RETURN: a report stating (1) every file you changed with file:line and the exact diff intent; (2) your decision on form, ordering relative to `mb_strtolower` and truncation, and the existing-data strategy, each with reasoning; (3) your decision on hard-require vs graceful degradation for intl; (4) every test you ran with exit code and quoted output; (5) proof that writer and reader tokenisers still agree byte-for-byte after normalisation; (6) anything UNDETERMINED with what you inspected. Quote real command output — never claim a result you did not observe.

I'll start with the mandatory registration, then explore the actual code.

Registered. Now reading the actual code.

Paths differ from the brief (`Ingest/`, not `Message/`). Reading both.

The reader calls the *same* tokenizer — that reshapes the whole design. Let me verify the wiring and the surrounding facts before dispatching research.

Critical structural finding already: **both write and read funnel through the same function** (`tokenizeWithReport()`). Let me fan out the three independent research strands while I verify that myself.

While those run, I verify the shared-choke-point claim myself.

Confirmed: the only insert is `MessageSearchIndexer.php:346`, the only read is `MessageSearchQuery.php:150` — both via `tokenizeWithReport()`. Now let me prove the truncation-order claim myself, since that's the decision the brief asks me to defend.

Decisive: truncate-first yields **254 vs 255 bytes / 127 vs 170 chars** for canonically-equivalent input, and the decomposed cut ends on a *dangling combining mark* (`8165cc81` = U+0301 with no base). Normalise-first yields byte-identical tokens. Now the case-folding order.

Both orderings agree on these samples, but `lower→NFC` is the only one that *guarantees* the invariant (lowercasing re-introduced non-canonical `69cc87` after NFC). Collecting the research lanes now.

Child is alive and thinking. Polling the other two lanes while I continue.

All three lanes alive. Continuing to collect.

Critical: `reindexAccount()` exists and is resumable but has **zero callers** — no command, no test. That makes the existing-data decision load-bearing. Collecting the last two lanes.

`docs/decisions.md` is already dirty (another agent). Appending only, never rewriting. Continuing to collect.

The intl-audit child died `child_rejected` after 39 min. Its cached thinking line claimed CI lacks intl — but a cached thinking line is not evidence, so I'll verify that myself. First, LAW 12: resume the same `task_id` rather than start over.

Not resumable. The child produced no report, so I'll gather the decision-critical facts myself — targeted and cheap.

Now I have the decisive fact, measured myself: `.php-setup` installs `bcmath gmp zip pdo_pgsql sockets`, and the comment enumerates what the image bundles — **intl is in neither list**. So a bare `ext-intl` require would fail `composer install` in every CI job. Sizing that before I decide.

`.gitlab-ci.yml` is clean, 8 jobs share `.php-setup` — one anchor edit fixes CI. Collecting the last child before I write.

Second child died the same way. Resume only applies to interrupted runs, so I'll gather these last facts directly rather than re-dispatch for a 30-second read.

All facts gathered. Now implementing. First the tokenizer — the single choke point both sides share.

Now the docblock section recording the form choice and its quoted authority:

Now the actual normalisation in the shared choke point:

Now the `toNfc()` helper, placed beside `truncate()`:

The import edit was reverted — likely a concurrent write. Let me inspect actual state before re-applying.

My other edits survived; only the `use` block was lost. Re-applying it:

Imports in place. Now proving the real tokenizer agrees — the byte-for-byte proof for deliverable 5:

That `false` is my probe's bug (comparing a 1-element array to a 3-element one), not the code's. Re-checking properly plus the byte-boundary cases:

All proofs hold: idempotent, ASCII untouched, and both spellings agree past the cut (254 B / 127 chars, tail `a9c3a9` — a valid boundary, no dangling mark). Now composer.json:

Correctly alphabetised. Now the CI consequence — `ext-intl` in `require` means `.php-setup` must actually install it, or `composer install` fails in all 8 jobs:

Those `!reference` errors are GitLab-specific tags the local linter doesn't know — pre-existing, at lines far from my edit. Confirming, then building the reindex entry point:

YAML valid (21 jobs). Now the reindex entry point — `reindexAccount()` exists but has zero callers, so strategy (a) needs a command. Matching an existing command's shape first:

Now the reindex command:

Tidying the inline FQCN into a proper import:

Now register it so the command is actually reachable:

Those three are in the pre-existing backup-schedule block. Verifying, then writing the tests:

Pre-existing noise on lines I never touched (my diff is +7/−1). Now the `mb_strtolower` locale hazard the brief asked me to check — the repo passes an explicit encoding, which likely makes it locale-*insensitive*:

`tr_TR.UTF-8` is **not installed** on this host, so my `setlocale` silently failed there — that row proves nothing. Re-measuring honestly, verifying the locale actually took:

Now the test class — name chosen to avoid collision (no existing file contains "nfc"/"normalis"):

Fixing a typo in my docblock, then running the suite:
