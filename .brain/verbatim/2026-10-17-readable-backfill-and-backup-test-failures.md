STEP 2 of brain-test-smells: make failures READABLE, in tests/Backfill and tests/Backup. Repo: /home/codeh/Documents/projects/teleframe

STEP 0 and STEP 1 ARE DONE. Do not redo them. Read .brain/evidence/2026-10-17-step0-kill-the-lies.md FIRST — it records two traps I fell into and three I had a lane fall into, and will save you repeating them.

YOUR AREAS: tests/Backfill and tests/Backup only. Other lanes own the rest.

MEASURED for the whole suite: 777 test methods contain a control structure in the body, 1439 have >3 assertions, 326 have BOTH. Known examples in your areas:
- tests/Backfill/CrawlToMessageIdOneCases.php::test_the_crawl_walks_past_a_gap_to_message_id_one_and_stops (14 assertions + control flow)
- tests/Backfill/CrawlToMessageIdOneCases.php::test_a_mid_crawl_stop_persists_the_cursor_and_the_next_run_resumes_there (10 + control flow)
- tests/Backfill/CrawlToMessageIdOneCases.php::test_a_failure_inside_a_page_leaves_no_cursor_and_the_re_walk_converges (9 + control flow)
- tests/Backup/BackupRunnerTest.php::test_run_uploads_unique_chunks_and_posts_manifest_last (21 assertions)
- tests/Backup/BackupStalenessTest.php and ManifestHistoryTest.php

THE CRITICAL DISTINCTION — the corpus calls every `if`/`for`/`while` in a test body "a finding until proven otherwise", and it gives FOUR different remedies. Classify each control-flow hit as exactly one:
1. `if` steering to `fail` -> **Guard Assertion** (replace with a plain assert, no branch).
2. A LOOP COMPUTING THE EXPECTED VALUE -> **Production Logic in Test**. THE DANGEROUS ONE, and exactly how our shipped Telegram rtrim defect hid: the test recomputed the expectation with the same primitive it checked. Fix by ENUMERATING PRE-CALCULATED expected values. Never compute an expectation with the SUT's own formula.
3. A loop searching a collection -> move into a **Custom Assertion** naming what it searched for.
4. A loop over input/expected PAIRS -> **one Test Method per condition** or a data provider. Case 4 is often legitimate as written — DO NOT reflexively "fix" it. Lean DAMP; the corpus warns against extracting helpers the reader must unwind.

RULES:
- Never weaken or delete an assertion to shorten a method. 14 assertions each checking a DIFFERENT thing is Eager Test -> split, don't delete.
- Assertion Roulette's real signature: several assertions OF THE SAME KIND with no message, where a failure names only the first. Fix by giving every assertion past the first of its kind a minimal identifying message. A number counts.

PROOF — an unobserved fix is not a fix. For each fix: plant the defect, run, PASTE THE RED, restore, paste green. Report honestly for anything you cannot break.

An editor formatter hook rewrites whole files on save here (renames methods to snake_case, strips `new X()` parens). Use surgical script patches and re-read your diff.

GATE: cd /home/codeh/Documents/projects/teleframe && timeout -k 5 400 vendor/bin/phpunit tests/Backfill tests/Backup --colors=never
Do NOT commit. REPORT: classification counts by case (1/2/3/4), what you fixed, what you left and WHY, and red→green evidence.

I'll start by reading the STEP 0 evidence file that records the traps.

Now the skill itself, then my areas' files.

162 grep hits, but many sit inside test doubles/helpers, not test bodies. That distinction is exactly the STEP 0 trap — I'll write a token-level scanner that attributes each hit to its enclosing function.

Scanner bug: `array_filter` kept the line number too, so line315 matched `T_IF`. Rewriting.

58 in test bodies (not 162) — but I must check closures nested *inside* test bodies, which my pass treated as helpers.

Let me build one authoritative scanner with correct brace tracking to reconcile the two passes.

Scanner 3's closure attribution leaks (chains are nonsense — `tearDownAfterClass > test_...`), so I'll discard it. Scan 1's 58 test-body tokens is the working list. Now reading the actual methods.

Driver loops (L163, L339, L454) and the L404 `if` is fault injection inside the `onBatch` stub — a simulated SUT input, not test logic. Found two message-less assertions already. Let me confirm the helper regions and read the next files.

`fetch()` is a fake wire modelling Telegram's DESC pagination — a double, not test logic. Now the rest of the candidates.

Backfill's `MultiEndpointHistoryLandsCases` is exemplary — per-iteration messages already present. Now the Backup candidates.

`test_run_uploads_unique_chunks_and_posts_manifest_last` is textbook roulette: 21 assertions, 10 of them `assertSame`, **zero** messages. Let me see the remaining BackupRunner candidates.

L539 uses `Chunker::split` as the oracle — that's the case-2 boundary. The deciding fact is whether the SUT actually calls it.

Confirmed: `BackupRunner` has its own `streamChunks` generator and never calls `Chunker::split` — the oracle is an **independent** implementation, so that's a differential test, not case 2. Continuing.

Now the remaining Backup files with control-flow hits.

Let me measure roulette mechanically rather than by eye — same-kind assertions whose *expected value is identical*, since identical expectations can't self-identify in PHPUnit's diff.

My scanner counts statements, not executions — it misses message-less assertions *inside* loops (which is exactly the operator's named case). Extending it.

Rule A has a bug — loop depth never decrements, so it flags statements after a loop closes (L371-373 aren't in a loop). Fixing with a real stack, since a missed hit is an unreadable failure left behind.

Two more scanner bugs: a `for` header's `;` breaks the body-brace search, and message arity differs per assertion kind (`assertTrue($v,$msg)` vs `assertSame($e,$a,$msg)`). Fixing both.

`assertArrayHasKey`/`assertCount` take the message as arg **3**, not 2 — I filed them in the wrong family. Correcting.

Now I must verify each candidate by reading, not trusting the instrument. Reading the Rule-B spots I haven't seen.

Reading the last unverified candidates before I fix anything.

Classification is settled and every candidate verified by reading. Recording the plan, then patching surgically.

Baseline green first, so I can attribute any red to my own edits.

Baseline green: 258 tests, 1413 assertions. Now the split.

Apostrophe inside a single-quoted PHP string. Fixing.

My split invented a stronger claim than the original (`sub/b.txt` vs the real `b.txt`). Reverting to the original expectation — a step-2 fix must not change what a test claims.

Split is green: 18 tests, 81 assertions. Now the case-3 named finders.

Now the case-3 finders in `VaultManifestTrustTest`, `TelegramVaultPeerKindTest`, and `TelegramVaultUploadKeyTest`.

Now the `TelegramVaultUploadKeyTest` spec-line search (case 3) plus its in-loop roulette.

Now the case-4 hand-rolled loop → data provider (the corpus remedy, and the idiom `ChunkerTest` already uses in this same area).

Now the Assertion Roulette messages, batched per file.

Two identical occurrences — disambiguating with context.

Green: 264 tests, 1419 assertions. Re-running the detectors to confirm the roulette is actually gone.

Two remain. Reading both before judging.

Both are true positives — two *different* claims sharing one printed value. Fixing.

Both detectors clean. Now the proof obligation — planting defects to observe each fix actually red.

Now the proof. Each fix must be observed RED. Let me build a safe mutate/restore harness first.

**PROOF1** — FetchQueueTest roulette (both the identical-expected group and the in-loop one).

Red now names the input. Let me isolate the **second** assertion so only its own message can identify it — the decisive contrast.

Defect wasn't isolating (remaining=10 hit the guard too). Making it hit **only** the second assertion.

Decisive: assertion #1 passed, and line 21 self-identifies. Now the **in-loop** message at L75.

**PROOF2** — the in-loop message: dead-letter at attempt 3 instead of 5, so `pop()` returns null mid-loop.

"attempt 4:" — the in-loop message names the iteration. Restoring; next proof.

**PROOF3** — ChunkerTest in-loop messages: emit a raw binary hash instead of hex.

Honest negative: that loop is **unreachable** — the two assertions above it fire first (same two chunks, same property). I'll report that rather than fake a proof. Next: the data provider.

**PROOF4** — the data provider. Plant: let `chunk_size: 0` through, so both cases must go red *separately*.

Decisive: **both** data sets now report separately and by name (`"zero"`, `"negative"`). Under the old loop, `self::fail` on iteration 1 aborted the rest — one red, naming one size. Next: the case-3 finder.

**PROOF5** — the `manifestFileNamed` finder: plant a defect that drops zero-byte files from the manifest.

Count assertion fired first. Planting a defect that keeps the count but renames the entry, so the finder itself must speak.

The finder speaks. Now let me verify the **before** state honestly rather than assert it — temporarily reverting this one hunk with the defect still planted.

Confirmed the before-state honestly: `null is identical to Array &0 []` + 2 warnings — no idea why. After: `the posted manifest carries no file named empty.txt`. Restoring both.

**PROOF6** — the split's whole purpose: one defect must now land in *one* named test. Planting a non-hex salt.

Split localises the defect to one named test. Restoring, then batching the remaining proofs.

**PROOF7** — `assertIsCallable` (L198): make one `scopeApi` value a non-callable, keys unchanged so the earlier key assertion still passes.

**PROOF8** — the 150-iteration loop's `assertIsString`: emit an int id for one row.

**PROOF10** — BackupW26Test's two nested-directory perm messages: create dirs0700 but re-chmod only the top one.

`mkdir(..., true)` already applies 0700 to the whole tree, so that defect was masked. Isolating it properly — corrupt only the nested dirs.

The walk collects deepest-first, so my index was backwards. Flipping it.

**PROOF11** — PrunerTest's two `assertCount(1, …)` messages: acquire the lock twice.

Too coarse — it made the prune skip. Targeting the SET itself instead.

Running the remaining proofs as one batch.

The message is likely above the diff — I truncated the output. Re-running with full context.

**PROOF14** — TelegramVaultUploadKeyTest's in-loop messages. Making the encoder emit the wrong constructor.

The encoder re-serialises in declared order, masking that. Let me check whether L173 is falsifiable at all before claiming so.

Confirmed: `encodeObject` packs `TLRegistry::id($constructor)` — the test supplies both sides. Let me plant a registry inconsistency to prove the assertion *is* live.

Running the last proofs as one batch.

L103's message adds context but the value was already self-identifying — I'll report that honestly. Now testing whether L115 (address book) genuinely needed its message.

`assertArrayHasKey` prints the key too — so that one was already self-identifying. Proceeding with the remaining four.

L41 fires first. Isolating so the counts stay correct and only the file goes missing.

Honest negative: the restore's own rename throws first, so L45 can't be the first red. Last three proofs.

Still valid base64. Planting a character that actually breaks the decode.

The finder still found a sendText. Making the vault post nothing at all, so the finder returns null.

**PROOF23** — PrunerTest's *release* count message (L164), the sibling of the one I proved at L157.

**PROOF24** — VaultCryptoTest's two `assertNotSame($base, …)` key-derivation messages.

Length leaked the passphrase. Using a constant instead.

Last: direct observation of the pure-reshaper finders (no test-observable difference by construction).

Wrong channel id in my harness. Fixing.

`postDocument` doesn't record into `$calls` — only the `scopeApi` closures do. Driving it through the real vault.

All finders verified. Running the gate.

`src/` is clean; the `tests/App`, `tests/Core`, `tests/Mirror` changes are other lanes' — untouched by me. Let me review my own diff.

Diff is clean and surgical. Cleaning up scratch and recording the evidence.

Those are the known stale-autoload LSP noise AGENTS.md warns about — but the "Unexpected 'Name'" cluster deserves a check rather than a wave-through.

Let me resolve the one remaining token I never verified — `VerifierTest` L283.

Confirmed a scanner misattribution — L283 is inside `CorruptingVault::getChunk()`, a double. True test-body count is 57, not 58. Correcting the evidence file.
