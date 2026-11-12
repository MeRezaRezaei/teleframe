You are a TASK REVIEWER for Task 1.2 of the NF5 mirror-correctness plan in /home/me/Documents/projects/teleframe. Give TWO verdicts: SPEC COMPLIANCE and TASK QUALITY.

Your three inputs, all files — read them in this order:
1. The requirements (the task brief): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-brief.md
2. The implementer's report: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md
3. The review package (commit list + stat + full diff): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-da3a1f00..714bfff1.diff

GLOBAL CONSTRAINTS THAT BIND THIS TASK (your attention lens):
- The four clue buckets are `clues` (decomposer's coverage signals), `fkClues`, `unmappedClues`, `valueClues`. ALL FOUR must affect the exit code. Before this task only `fkClues` did, while the command printed "Integrity OK".
- The watermark must be persisted AFTER the clue check, never before. A failing chunk must not advance the cursor — with monotonic cursors that data falls outside the resync window and is never revisited. This is the highest-stakes correctness property in the task: verify the ORDER in the diff, not just that both exist.
- `valueClues` must stay DISTINCT from `fkClues`. "The value does not fit the column" is a different axis from "a relationship the mirror lacks"; a ledger that reports a binary-encoding fault as an FK failure sends the next reader to the wrong place.
- THE DIAL RATCHET: two pins guard the curated-migration count — `CURATED_DIAL_COUNT` in tests/Schema/MySqlDialPortabilityTest.php and an assertLessThanOrEqual in tests/Schema/ShipDialGoldenTest.php. They were BOTH 33 before this commit; the new migration makes 34. BOTH must move, TOGETHER, each carrying the reason in its own comment. Never delete a pin to make a count pass. Verify the on-disk migration file count actually equals the new pin value.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Files here are under src/Laravel/ so preg_* is allowed, but prefer `str_contains`.
- TDD: the RED step is mandatory and must fail for the RIGHT reason (no tf_ingest_clues table + gate returning success), not a fatal or harness error.
- Comment density is a REQUIREMENT; a change altering what the mirror guarantees must say WHY in the file with the measurement.
- Session strings are credentials: no session value, access_hash, or DB password anywhere.
- The harness must EXECUTE the shipped DDL, never transcribe it — re-typing columns in a test is a disease this repo already suffered twice.

THE IMPLEMENTER FLAGGED SIX ITEMS — adjudicate each on its merit. Most important is #1, which it asks to be reviewed hardest:
1. Per the brief's "any bucket non-empty" rule, `unmappedClues` now FAILS the gate, where two pre-existing shipped comments said unmapped fields are "reported, never a failure". The implementer followed the brief and rewrote the stale comments. Judge: is this the correct reading of the brief, and is the rewritten comment honest about the behaviour change for an operator whose mirror schema is incomplete?
2. It measured 2 drop layers, not the brief's 4 (MirrorIngesterFactory:112 and ingestNestedSources()). Verify the claim that the other layers already forward all four.
3. Pin move 33 -> 34. Verify.
4. Harness deviation: used IngestGateCommandTest's Testbench instead of BackfillDiscoveryPersistTest.
5. Unreconciled: a bus-path clue is lost if its write rolls back, because the clue ledger shares the transaction deliberately, while the gate's survives. Judge whether sharing the transaction is defensible or whether it silently loses accounting.
6. `composer verify` and TELEFRAME_PG were not run locally (CI-lane).

Also assess as code quality: does the migration name the table `tf_ingest_clues` and keep it OUT of the mirror-catalog table set (it is local/app state, not a Telegram mirror table)? Are the bucket names consistent with the report and the model? Is `TfIngestClue`'s shape coherent with what Step 6 inserts (account_id, bucket, table, detail, seen_at)? Does the model land at src/Laravel/Models/TfIngestClue.php with the right namespace? Does anything still discard a return value?

YOU MUST NOT DISPATCH ANY SUBAGENT, and you must NOT fix anything. You review; you do not edit.

If a requirement lives in unchanged code or spans tasks and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it rather than guessing.

OUTPUT FORMAT:
SPEC: ✅ or ❌, with a per-requirement list (met / missing / extra).
QUALITY: Approved or Changes Requested, findings each labelled Critical / Important / Minor, each with file:line and a concrete fix.
Be concise and specific. No praise padding.

I'll read the three inputs in order.

Read all three inputs; verified the load-bearing claims against the tree (pins, on-disk count, forwarding layers, catalog exclusion, and I ran the new test plus `tests/Schema tests/Console` = 326 tests OK).

## SPEC: ✅ (with two Important findings, below)

| Requirement | Verdict |
|---|---|
| All four buckets affect the exit code | **met** — `IngestGateCommand.php:169-181`, iterates `TfIngestClue::buckets()`, prints which axes fired |
| Watermark persisted AFTER the clue check, failing chunk never advances | **met, and the ORDER is correct in the diff** — `put()` at `:189-191`, verdict `return FAILURE` at `:180`, ledger write at `:106` (before verdict, as required). Old `put()` at the top of `handle()` is gone |
| `valueClues` distinct from `fkClues` | **met** — own bucket, own table row (`:131`), own warn label (`:160`), own comment at `:154-159`, plus a test assertion that a coverage gap yields 0 `fkClues` rows (`IngestGateCommandClueAccountingTest.php:100-105`) |
| Migration `2026_10_02_000500_create_tf_ingest_clues_table.php`, table `tf_ingest_clues` | **met** — `:27-39`, matches the brief's DDL |
| Kept OUT of the mirror-catalog set | **met** — `grep tf_ingest_clues src/Schema/schema/mirror-catalog.json` → 0 |
| Model at `src/Laravel/Models/TfIngestClue.php`, ns `…\Laravel\Models` | **met** — `:7`, sits beside `TfAccount`/`UpdateRoutingRule` |
| Shape coherent with Step 6 insert (`account_id, bucket, table, detail, seen_at`) | **met** — fillable `:66-72`, insert `:98-108`, migration columns `:28-36` |
| `MirrorIngesterFactory:112` return captured; `ingestNestedSources()` returns a real aggregate incl. merged `clues` | **met** — `:124`, `:347-399` (`(): array`, `inserted` summed, all four buckets, `clues` merged before the `rows === [] continue`) |
| Dial ratchet 33 → 34 in BOTH, together, reason in each | **met** — `MySqlDialPortabilityTest.php:131` = 34, `ShipDialGoldenTest.php:114` = 34 **and** the human sentence moved to "under 35"; on-disk `src/Laravel/Migrations/*.php` = **34**. Both comments carry the reason. No pin deleted |
| RED failed for the right reason (no table + gate returned success) | **met** — reported RED is `no such table: tf_ingest_clues` + `Expected status code 1 but received 0`; both are the two named defects, not a harness error. GREEN `OK (2 tests, 13 assertions)` reproduced by me |
| Harness executes the shipped DDL, nothing transcribed | **met** — `UpdateIngestor::migrationPaths()` (`UpdateIngestor.php:227-233`, includes `src/Laravel/Migrations`); Item 4 deviation accepted, it is the *better* harness for this command |
| Comment density with measurement | **met** — heavy and specific (`:100-104`, `:163-168`, `:183-188`), but see Minor-1 on a propagated wrong number |
| Zero regex outside the allow-list | **met** — one `preg_match` at `TfIngestClue.php:162`, file is under `src/Laravel/` |
| No credential/session/access_hash/DB password | **met** — none in the diff |
| `composer verify` / `TELEFRAME_PG` deferred to CI | **acceptable** — correct per doctrine; I ran `tests/Schema tests/Console` locally: **OK (326 tests, 19013 assertions)** |

### Adjudication of the six flagged items

1. **unmappedClues now failing the gate** — reading the brief: **correct**, it is unambiguous and the plan constraint repeats it. But see **Important-1**: it is correct *and* it will make the gate permanently red on a real install.
2. **Two drop layers, not four** — **verified true.** `MirrorChunkSync.php:65-76`, `MirrorUpdateIngester.php:75-86`, `MirrorResultIngester.php:108-113`, `MirrorIngesterFactory.php:181-202` and `:249-270` all name the buckets. The brief's "four" was the older valueClues-cycle count. **But the report's correction is itself incomplete** — see Important-2.
3. **Pins 33 → 34** — **verified** on disk and in both files, 34 migrations present.
4. **Harness deviation** — **accepted**, better than the brief's suggestion, for the stated container reason.
5. **Bus-path clue lost on rollback** — the reasoning in the docblock is half-right and the fix is cheap. See **Important-3**.
6. **CI-lane gates** — fine.

---

## QUALITY: Changes Requested

**Critical**

- **Important-1 — the gate can now never pass, and the cursor can never move, on any host whose DDL lags the wire.** `IngestGateCommand.php:169-181` + `:189`. `UnmappedMirrorFieldIsAModellingGapTest.php:22-24` states the load-bearing fact: *"A TL payload legitimately carrying a field the curated DDL does not model is NORMAL for a mirror — the wire runs ahead of the dial."* So `unmappedClues` is the *expected* bucket on live traffic, not a fault. Gating on it means the session-register gate — whose stated purpose is "prove my app is working" — returns1 forever, and the no-advance rule then freezes the pts cursor forever, so the same chunk is re-fetched on every run. The brief's rule is satisfied literally; the operator consequence is a permanently unusable command. **Fix:** keep all four buckets in `$failed` (the constraint is met, all four affect the exit code), but scope the *watermark hold* to the buckets that mean data was actually lost — `clues`, `fkClues`, `valueClues`. Concretely, in `:176-191`: advance the watermark when `$failed` is exactly `['unmappedClues']` and say so in the message (`…; unmapped fields are a modelling gap, watermark advanced`), hold it otherwise. Failing that, add an explicit `--ack-unmapped` escape so an operator with a knowingly-incomplete dial is not trapped.

**Important**

- **Important-2 — the backfill/result path still discards every clue, so a fourth real discarder survives and the report's claim #2 is wrong about that.** `BackfillCommand.php:962-971`, `:1058-1068`, `:1352-1362` read `fkClues`/`unmappedClues`/`valueClues` and only `$this->components->warn(...)` them. So `buildResultRoute()` "forwards all four" to a caller that drops them. A backfill page that cannot place a fact is still invisible — the same defect this task exists to remove, on the path that writes the most rows. **Fix:** one `TfIngestClue::recordReport(DB::connection(), $written, $accountId)` per call site (non-fatal, like `MirrorIngesterFactory::recordClues`), or state in `task-1.2-report.md` §1 that the backfill path is explicitly out of Task 1.2's scope and name the task that owns it.
- **Important-3 — the bus path's ledger is written inside the transaction it describes, and the failure that loses it is exactly the one the ledger exists to explain.** `MirrorIngesterFactory.php:88-92` wraps everything in `$db->transaction`; `recordClues()` is called *inside* it at `:101` and `:124`. Any FK/serialization/disk failure raises out of `write()`, the transaction rolls back, and the clue explaining the rollback is destroyed with the rows. So the gate survives rollback (`:106`, post-commit) and the bus path does not — the two surfaces disagree about the property the migration docblock promises (`seen_at` "can never fall outside the resync window"). **Fix:** accumulate into a by-reference `$clueReport = []` inside the closure, and call `self::recordClues($db, $accountId, $clueReport)` *after* `$db->transaction(...)` returns. Costs one array; makes the bus path match the gate path.
- **Important-4 — the new migration is not registered as app-owned, so regen warns about it and nothing pins it as hand-authored.** `SchemaRegenerator.php:171-179` + `ShipDialGoldenTest.php:40-46` both carry an `APP_OWNED_MIGRATIONS` allow-list, and the regenerator's own comment says *"W-04 finding e: register the filename before merge."* `2026_10_02_000500_create_tf_ingest_clues_table.php` is in neither, so every `teleframe:regenerate` emits `leaving unrecognized hand-authored migration in place`, and `test_curated_migrations_are_hand_authored` (`:146-157`) does not cover it (not in the list, not in the `2026_09_14_2000*` glob). **Fix:** add the filename to both `APP_OWNED_MIGRATIONS` constants.
- **Important-5 — `recordClues()` swallows every `\Throwable` silently, which is the mechanism by which this defect could recur invisibly.** `MirrorIngesterFactory.php:141-152`. An empty `catch` with no PSR-3 notice means a host that never ran the migration gets *no ledger and no log* — byte-for-byte the pre-Task-1.2 state, and nothing anywhere reports it. **Fix:** narrow to `catch (\Illuminate\Database\QueryException)` (or `QueryException|PdoException`) and pass the message to the existing logger seam; keep it non-fatal.

**Minor**

- **Minor-1 — three new comments propagate a number the report itself corrected.** `2026_10_02_000500_create_tf_ingest_clues_table.php:13-14`, `MySqlDialPortabilityTest.php:118-119`, `ShipDialGoldenTest.php:105-107` all say "discarded by **four** layers". The report measured **two**. In a change whose comment-density requirement is that comments carry the measurement, a wrong measurement is worse than none. **Fix:** "by the mirror's own layers — measured 2026-10-02: two discard sites, `MirrorIngesterFactory::build()`'s `ingest()` call and `ingestNestedSources()`".
- **Minor-2 — the rewritten `unmappedClues` comment does not tell the operator its role changed.** `IngestGateCommand.php:148-152` dropped "Reported, never a failure" but replaced it only with the FK-distinctness note; the class docblock carries the four-bucket rule globally. The comment an operator stops at is the one that changed. **Fix:** add "…and it now FAILS the run: a field the DDL does not model is a mirror gap, and a gate that prints it and exits 0 is the defect this command was repaired for (2026-10-02)."
- **Minor-3 — `preg_match('/\s/', $head)` where a non-regex test is clearer.** `TfIngestClue.php:162`. **Fix:** `strpbrk($head, " \t\n\r\0\x0B") !== false`.
- **Minor-4 — the gate's ledger write is unguarded, so an unmigrated host gets a raw PDO stack trace mid-command.** `IngestGateCommand.php:106-111`. Loud is right, but a stack trace is not a diagnosis. **Fix:** `try { … } catch (QueryException) { $this->error('clue ledger unavailable — run migrate'); return self::FAILURE; }`.
- **Minor-5 — discarded return value.** `TfIngestClue::recordReport()` returns a row count that neither call site uses (`IngestGateCommand.php:106`, swallowed inside `recordClues`). Harmless, but it is the one place a "wrote 0 rows when4 clues existed" mismatch would be visible. **Fix:** use it in the gate's table row, or drop the return type.
- **Minor-6 — `tests/Console/IngestGateCommandClueAccountingTest.php` re-declares the whole Testbench harness** that `tests/Ingest/IngestGateCommandTest.php` already has (base path, providers, env, `migrateMirror()`). **Fix:** extract a shared `IngestGateTestCase` rather than a second copy.

**⚠️ Cannot verify from diff**
- `src/Schema/Mirror/MirrorFactWriter.php:322-341` still lists `MirrorIngesterFactory.php:250-255` and `:245` as layers that silently drop `valueClues`. Both refs are now wrong (the file shifted) and that layer was repaired by this commit. Unchanged file, outside the brief's file list — but it is now a stale doc pointing at fixed code.
- `src/Teleframe/Ingest/UpdateIngestor.php:464-472` forwards `fkClues` and `unmappedClues` to the PSR-3 logger and **drops `valueClues` entirely**, on the public `Teleframe::ingest()` path. Unchanged by this task; it is a fifth discard site the report does not list. Flagging, not judging — out of Task 1.2's file list, but it belongs to whoever owns that path.
- `valueClues` reaching `Teleframe::ingest()` consumers at all, and the PG-truth behaviour of the new table under `TELEFRAME_PG=1` (CI-lane, not run).
