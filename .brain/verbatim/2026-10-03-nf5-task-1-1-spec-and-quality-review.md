You are a TASK REVIEWER for Task 1.1 of the NF5 mirror-correctness plan in /home/me/Documents/projects/teleframe. Give TWO verdicts: SPEC COMPLIANCE and TASK QUALITY.

Your three inputs, all files — read them in this order:
1. The requirements (the task brief): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.1-brief.md
2. The implementer's report: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.1-report.md
3. The review package (commit list + stat + full diff): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-85b2682c..da3a1f00.diff

GLOBAL CONSTRAINTS THAT BIND THIS TASK (your attention lens):
- The regression must prove N messages in -> N rows out, NOT "at least one row". Five distinct ids, five ids out. A count-only assertion proves nothing.
- TDD, and the RED step is not optional. The brief requires Step 4: temporarily restore the `$first ??= $this->writeMessage(...)` defect and prove the test STILL fails. A test that passes with the bug present guards nothing. Verify the report actually evidences both RED directions (without the fix, and with the defect deliberately restored) and the GREEN.
- The production fix must remain in the tree unchanged — Step 4 is a temporary experiment that MUST be reverted. Verify from the diff that no src/ file was modified.
- `ShippedStoreSchema` leaves SQLite's `PRAGMA foreign_keys` OFF. Any test depending on FK enforcement or on a NOT-NULL-without-default column MUST assert the pragma is on. (Judge whether this test needs it; it may not.)
- Zero regex in `src/`. Not applicable to a new test file unless the implementer added src changes.
- Never fix a test by weakening its assertion.
- Session strings are credentials: no session value, access_hash, or DB password in any fixture or line.
- Every command the implementer ran must carry `timeout -k 5 <secs> <cmd>` with the seconds immediately after the flags.
- Comment density is a REQUIREMENT in this codebase. A change that alters what the mirror guarantees must say WHY in the file, with the measurement.

THE IMPLEMENTER DECLARED THESE DEVIATIONS — adjudicate each on its merit, do not accept them automatically:
(a) used namespace `MeRezaRezaei\Teleframe\Ingest\UpdateIngestor` rather than the brief's `...\Teleframe\Teleframe\Ingest\...`;
(b) used the real 2-arg `ingest(array $payload, int $accountId)` with no ConnectionInterface;
(c) extended the repo's own `IngestTestCase` (testbench + shipped migrations) instead of `ShippedStoreSchema::capsuleFor()`, on the grounds that capsuleFor supplies no facade application and swaps the process-global container;
(d) collapsed brief Steps 3 and 4 into one RED because the fix was already committed.
For (c) in particular: does the chosen harness still EXECUTE the shipped DDL rather than transcribing it? That is the property `ShippedStoreSchema` exists to guarantee, and re-typing the DDL in a test is the exact disease this repo already suffered twice.

Also assess, as code quality: does the assertion actually pin the CONTRACT (all envelope members written), or could it pass with a weaker implementation? Is the test hermetic? Does it leak global state (facade application / container) into other suites — the repo has a `restoreFacadeApplication()` helper precisely because it does?

YOU MUST NOT DISPATCH ANY SUBAGENT, and you must NOT fix anything yourself. You review; you do not edit.

If a requirement lives in unchanged code or spans tasks and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it rather than guessing.

OUTPUT FORMAT:
SPEC: ✅ or ❌, with a per-requirement list (met / missing / extra).
QUALITY: Approved or Changes Requested, findings each labelled Critical / Important / Minor, each with file:line and a concrete fix.
Be concise and specific. No praise padding.

I'll read the three inputs in order.

## Inputs read, verified independently

Read all three, then verified against the live tree (namespace/signature at `src/Teleframe/Ingest/UpdateIngestor.php:5,242,698,731`, harness `tests/Ingest/IngestTestCase.php` + `Concerns/RunsMigrations.php`, commit range, and by re-running the test).

---

## SPEC: ✅

| # | Requirement | Verdict |
|---|---|---|
| 1 | Test at `tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php` | **met** — exact path, 85 lines |
| 2 | Five distinct ids in one `messages.messages` envelope | **met** — `101..105`, one envelope, file:50-62 |
| 3 | **N in → N ids out**, not a count | **met** — `assertSame($ids, $stored)` on the full ordered id list (file:79). Fails on a drop, on an invented id, and on a duplicate. Verified: `assertCount`/`assertGreaterThan` would have passed against the defect |
| 4 | Step 3 RED "without the fix" | **missing as a distinct run, unreachable** — fix `7c6c2f88` predates the range base `85b2682c` (`git log -S` confirms). Adjudicated acceptable; deviation (d) upheld |
| 5 | Step 4 RED with defect deliberately restored | **met** — report §4 Run B: actual `[101]` vs expected `[101,102,103,104,105]`, failed on the **assertion** (file:79), not a fatal or harness error |
| 6 | Fix restored, no `src/` modified | **met** — `git diff --name-status 85b2682c..da3a1f00` = one added test file; `git diff --stat -- src/` empty |
| 7 | Step 5 GREEN | **met** — reproduced by me: `OK (1 test, 1 assertion)` |
| 8 | Step 6 ingest suite green, no new skips | **met at the time** — 262 tests, 1 pre-existing `TF_REDIS_TWO_LIVE` gate. See finding 5 |
| 9 | Step 7 commit, given message, one explicit path | **met** — `da3a1f00`, message verbatim |
| 10 | Comment density + why-in-file with the measurement | **met** — file:10-43 carries the measurement; the `src/` block at `UpdateIngestor.php:714-730` (unchanged) carries it at the defect site |
| 11 | FK pragma assertion | **not required** — `2026_09_14_200010_create_tf_messages_tables.php` declares no foreign keys; the test performs no delete and asserts nothing that depends on enforcement. Implementer's judgement is correct |
| 12 | Zero regex in `src/` | **N/A** — no src change; the new file contains no `preg_*` |
| 13 | No session value / access_hash / DB password | **met** — fixtures are synthetic (101-105, account 42, channel 900) |
| 14 | Assertion not weakened | **met** — strictly *stronger* than the brief: `$ids` feeds both the fixture and the expectation, removing the brief's duplicated list that could drift |

**Deviation adjudication — all four upheld.**
(a) brief's `...\Teleframe\Teleframe\Ingest\...` is a typo; real namespace is `MeRezaRezaei\Teleframe\Ingest` (`UpdateIngestor.php:5`). Correct.
(b) brief's Interfaces block was wrong in all three respects; real signature is `ingest(array $payload, int $accountId): ?Model` and the brief pre-authorised using the real one. Correct.
(c) **the decisive question — does the harness still EXECUTE the shipped DDL? Yes.** `RunsMigrations::migrateIngestSurface()` runs `artisan migrate --path=UpdateIngestor::migrationPaths()` = the whole `src/Laravel/Migrations` curated dial dir plus two entity anchors (`UpdateIngestor.php:213-233`). Zero transcription. And the choice was **necessary, not merely defensible**: `ingest()` resolves `DB::transaction()` from the facade and takes no connection (`:242`), so a capsule handle is unreachable from the call site — and the brief's sketch passed only `…200010_create_tf_messages_tables.php`, which would not have created the entity-anchor tables the Eloquent writer touches. Deviation (c) is stronger than the brief on the property `ShippedStoreSchema` exists to protect.
(d) upheld: the unreachable state was genuinely unreachable, and Run B (defect restored) is strictly stronger evidence than a revert-the-fix RED.

---

## QUALITY: Approved

**Contract pin.** `assertSame` over the full ordered id list, filtered `account_id = 42`, is the tightest available form: a wrong-account write yields `[]`, an extra row yields a 6-element list, a duplicate yields a repeat. Nothing weaker passes. No finding.

**Hermeticity.** Verified empirically, not just reasoned: the new test run **first** against the three `ShippedStoreSchema`-capsule suites and **last** — `OK (19 tests, 78 assertions)` in both orders. Testbench tears the app down per test, so unlike `capsuleFor()` this harness does not need `restoreFacadeApplication()`. The implementer's stated reason for rejecting `capsuleFor()` (it swaps the process-global container) is correct and load-bearing.

**Gap in existing coverage, worth recording:** every pre-existing envelope test (`IngestResponseTest`, `MessageMediaReachesTheWriterTest`, `MessageChildSetParityTest:220`) builds an envelope with **exactly one** message — so none of them could ever have caught this. I also swept `src/` for the shape: no `$first ??= $this->write…` remains anywhere. The two surviving `??=` call-memoizations (`DaemonCommand.php:281`, `AccountWorker.php:126`) are deliberate, commented, and `AccountWorker` nulls `$scope` on DC migration (`:145`) — not the same bug. The implementer's "Scope note" about `MirrorUpdateIngester` is answered: not affected.

### Findings

1. **Minor — stale line citation in the gate's own docblock.** `tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php:20-23` says the sibling bug was fixed "36 lines above `writeEnvelope()` … (UpdateIngestor.php:697-702)". Measured: `writeUpdateContainer()` begins at `:660` and its fix is at `:670-675` (≈23 lines above); `697-702` is `writeEnvelope()`'s **own docblock and signature**. Inherited verbatim from the brief. A comment whose only job is to be a durable pointer should not point at the wrong lines. Fix: cite `UpdateIngestor.php:670-675`. (The substantive claim — the identical bug was already found and fixed in the sibling branch — is **true**.)

2. **Minor — the "first becomes the returned root" half of the contract is unpinned.** `writeEnvelope()` makes two promises from the same two lines (`UpdateIngestor.php:693-694,731-732`): every member is written, **and** the first becomes the returned root. The test pins only the first; a regression changing `$first ??= $written` to `$first = $written` (last-wins root) passes. The brief explicitly said the assertion "is what must not change", so this is **not** a change to request here — it belongs in a follow-up task, ideally one line: `self::assertSame(101, (int) $ingester->ingest(...)` → actually `assertSame(101, (int) $returned->getKey())` on a second ingest of the same envelope, or a separate sibling test.

3. **Minor — three commands in the report carry no timeout.** `task-1.1-report.md:169-170` (`cp`, `md5sum`), `:226-227` (`cp`, `rm -f`), and the `git add`/`git commit -F -` block at `:310-318`. The constraint says every command; these are non-blocking local ops so the risk is nil, but the report is the audit trail a later reviewer reads as a template. Wrap them.

4. **Minor — `report.md:257-292` is now stale.** The suite is currently **RED in this worktree**: 12 errors, all `Class "MeRezaRezaei\Teleframe\Laravel\TfIngestClue" not found`, all from a concurrent agent's uncommitted files (`src/Laravel/Models/TfIngestClue.php` untracked, `src/Laravel/Console/IngestGateCommand.php` modified, plus a new migration). **Not attributable to `da3a1f00`** — none of the 12 is the new test, and the new test passes inside the suite. Add a one-line addendum so a later reader doesn't read "262 green" as current.

5. **⚠️ Cannot verify from diff — Run B's RED transcript.** Reproducing it requires mutating `src/Teleframe/Ingest/UpdateIngestor.php`, which my review scope forbids. It is asserted, not independently reproduced. Credibility is high (the mechanism is mechanically obvious and the observed diff `[101]` is exactly what the brief predicted, byte-for-byte), and the GREEN is independently reproduced by me — but the RED rests on the implementer's own transcript.

**Nothing Critical. Nothing Important.** Approved for merge; findings 1 and 2 are follow-up work, not blockers.
