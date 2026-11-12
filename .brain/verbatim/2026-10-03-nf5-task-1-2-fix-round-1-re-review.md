You are a SCOPED RE-REVIEWER for FIX ROUND 1/5 on Task 1.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. Your job is narrow: verdict each finding ADDRESSED or NOT ADDRESSED, and flag NEW breakage introduced by the fix diff only. Do not wander into untouched code.

Your three inputs:
1. The brief: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-brief.md
2. The implementer report (read the "Lane A fix" and "Lane B fix" sections at the end): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md
3. The fix diff ONLY (2 commits, 714bfff1..68e3df3b): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-714bfff1..68e3df3b.diff

## The findings that were open, verbatim

**A1** — the gate could never pass and the cursor could never move on a host whose DDL lags the wire. RULING: keep all four buckets in the `$failed` set, but scope the WATERMARK HOLD to the buckets a retry can fix (`clues`, `fkClues`, `valueClues`); advance when `$failed === ['unmappedClues']` and say so in the output. Both halves must be pinned by tests.
**A2** — the rewritten `unmappedClues` comment did not tell the operator its role CHANGED (it used to say "Reported, never a failure").
**A3** — two comments propagated "discarded by four layers" when the prior implementer MEASURED TWO.
**B1** — `BackfillCommand.php` read `fkClues`/`unmappedClues`/`valueClues` and only `warn()`ed them; `buildResultRoute()` forwarded all four to a caller that dropped them.
**B2** — the bus path's `recordClues()` ran INSIDE `$db->transaction`, so the clue explaining a rollback died with the rows. Fix: accumulate by reference, write after the transaction returns.
**B3** — `2026_10_02_000500_create_tf_ingest_clues_table.php` was in NEITHER `APP_OWNED_MIGRATIONS` allow-list (SchemaRegenerator.php and ShipDialGoldenTest.php).
**B4** — `recordClues()` swallowed every `\Throwable` in an empty catch with no log.
**B5** — `MirrorFactWriter.php:322-341` accused already-repaired code of dropping `valueClues`.
**B6** — `UpdateIngestor.php:464-472` dropped `valueClues` entirely on the public `Teleframe::ingest()` path.
**B7** — `TfIngestClue.php:162` used `preg_match('/\s/', $head)` where a plain test is clearer.

## Constraints that bind the fix

- The watermark HOLD must not regress: a chunk with `clues`/`fkClues`/`valueClues` present must NOT advance the cursor (a failing chunk must never advance over data it failed to place).
- All four buckets must still affect the EXIT CODE, including `unmappedClues`.
- `valueClues` must stay a DISTINCT bucket from `fkClues`.
- The dial ratchet: both pins were 34 with 34 migration files. Neither lane added a migration, so both pins must still be 34 and the on-disk count must still be 34. Verify.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Verify no `preg_*` was introduced where it is banned.
- Tests must not be weakened to make them pass.
- Comment density with a CORRECT measurement is a requirement.
- No session value, access_hash, or DB password anywhere.

## Also adjudicate these three implementer self-flags

1. B4 was addressed but has NO failing-if-deleted test — i.e. if you delete the narrowed catch, nothing goes red. Judge whether that is acceptable or whether it leaves the finding effectively unpinned.
2. B6 is covered by suite-green rather than a new assertion — same question.
3. Lane B reports an OUT-OF-SCOPE defect it did not fix: `MirrorNestedSourceWalker` returns zero facts for `collect(['_' => 'updateNewMessage', 'message' => …])` because it only descends from a bare entity ctor, so the bus path's `ingestNestedSources()` finds nothing for the four update wrappers its own docblock claims to cover. Assess its severity and blast radius ONLY — do not fix it, and do not re-litigate the other findings.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT edit anything. You review; you do not fix.

If something lives in unchanged code and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it.

OUTPUT FORMAT:
A table: finding | ADDRESSED / NOT ADDRESSED / PARTIAL | evidence with file:line.
Then NEW BREAKAGE IN THE FIX DIFF: each labelled Critical / Important / Minor, or "none".
Then your adjudication of the three self-flags.
Be concise and specific. No praise padding.

I'll start by reading the three inputs.

## Verdict table

| Finding | Verdict | Evidence |
|---|---|---|
| **A1** | **ADDRESSED** | `IngestGateCommand.php:207` `$holds = $failed !== [] && $failed !== ['unmappedClues'];` — all four buckets stay in `$failed` (:186-191) and in the exit condition. Unmarshal branch prints the modelling-gap line and persists, then still returns `FAILURE` (:216-228), with `--only` outranking the advance (:222). Both halves pinned: `IngestGateCommandClueAccountingTest.php:150` (exit 1 + cursor at `NEXT_PTS`) and `:207` (exit 1 + cursor at `PRIOR_PTS` + advance line asserted absent); `:231` guards the new persist-inside-a-failing-branch path. `valueClues` remains its own bucket (:169 print loop, :186 verdict loop). Constraint honoured: a `clues`/`fkClues`/`valueClues` chunk cannot advance. |
| **A2** | **ADDRESSED** | `IngestGateCommand.php:150-163` — states the old text verbatim ("Reported, never a failure"), says it now FAILS and why, and cross-references the advance condition. Tied to behaviour by `test_an_unmapped_field_alone_fails_the_run_but_advances_the_watermark` (exit 1 + `doesntExpectOutputToContain('Integrity OK')`). |
| **A3** | **PARTIAL** | Two fixed: migration docblock `:14` ("DISCARDED by TWO layers") and `MySqlDialPortabilityTest.php:123`. **A third carrier survives at `tests/Schema/ShipDialGoldenTest.php:120-121`** — still reads "discarded by four layers on the way to the console". It pre-existed at `714bfff1:108`, and this fix diff **edited that same file** (`:46-58`), so it was inside the blast radius and was left uncorrected. The wrong measurement is still in the tree. |
| **B1** | **ADDRESSED** | New helper `BackfillCommand.php:973` (`recordClues(int,array)` → `TfIngestClue::recordReport(DB::connection(), $report, $accountId)`, report whole, non-fatal via `QueryException` → `$this->components->warn`), called at all three sites: `:1022` (profile), `:1121` (collections), `:1417` (dialogs page closure). Failing-if-deleted test: `BackfillCommandCluePersistenceTest.php:1042`. |
| **B2** | **ADDRESSED** | Closure now only accumulates (`MirrorIngesterFactory.php:83` seed, `:497`/`:519` merges by reference, `&$clueReport` at `:483`); single write in `finally` at `:181`. `finally` is the right choice — a statement after the call would not run on throw. Test raises at the connection boundary and asserts `tf_messages` empty before claiming survival: `MirrorBusLedgerSurvivesRollbackTest.php:1505`. |
| **B3** | **ADDRESSED** | `SchemaRegenerator.php:190` and `ShipDialGoldenTest.php:58`. Both the warning-suppression path and the pinning half are covered. |
| **B4** | **ADDRESSED (code)** / unpinned | Catch narrowed to `QueryException\|\PDOException` with a PSR-3 `warning()` carrying account + class + message (`MirrorIngesterFactory.php:476-484`); `logger()` at `:510` uses `bound()` + memoised `make()`, so plain-PHP reachability is preserved. See self-flag 1 for the pinning gap. |
| **B5** | **ADDRESSED** | `MirrorFactWriter.php:322` retitled, stale line refs gone, to-do list inverted into a standing rule naming the two pinning tests. I verified the replacement's factual claims against the tree rather than trusting them: `MirrorResultIngester.php:112`, `MirrorUpdateIngester.php:85`, `MirrorChunkSync.php:76`, `MirrorIngesterFactory.php:295` (not-admitted arm) and `:310` (mirrored arm) — all four do name `valueClues`. The new text is true; the old text was not. |
| **B6** | **ADDRESSED (code)** / unpinned | `UpdateIngestor.php:484` — third loop, own `clue()` call, nothing folded into the FK list. See self-flag 2. |
| **B7** | **ADDRESSED** | `TfIngestClue.php:165` `strpbrk($head, " \t\n\r\0\x0B") !== false`. File is in `src/Laravel/` (regex allowed), so this is readability, not compliance. See Minor below on the comment's equivalence claim. |

**Ratchet verified:** `MySqlDialPortabilityTest.php:134` = 34, `ShipDialGoldenTest.php:127` = 34, `ls src/Laravel/Migrations/*.php | wc -l` = 34. Neither lane added a migration; correct.
**Zero-regex verified:** no `preg_*` in any touched file; the one removal was `TfIngestClue.php` (allow-listed anyway). No `preg_*` introduced into `src/Teleframe/` or `src/Core/`.
**No weakening detected:** the pre-existing 13 assertions from `714bfff1` are intact; three tests added to Lane A's file, two new files added.
**Credentials:** none. `access_hash` appears only as a table name `tf_users_access_hash`; the 1366 fixture message is a synthetic driver string.

## NEW BREAKAGE IN THE FIX DIFF

**Important — `BackfillCommand.php:940-972`: an existing 20-line docblock was orphaned.**
At base, the "WHY IT IS SAFE TO BE AWAITED HERE / IT IS OPT-IN BY CONSTRUCTION" block sat directly above `mirrorAccountProfile()`. The fix inserted the new `recordClues` docblock + method between that block and its function. Result: `mirrorAccountProfile` (now `:989`) has **no** docblock, and its rationale now floats above an unrelated method as a second consecutive comment. No behaviour change, but this is precisely the re-parenting-of-a-comment class this round exists to fix, and IDE/psalm will now attribute that rationale to `recordClues`. Fix is a one-line move.

**Minor — `TfIngestClue.php:161-165`: the comment's equivalence claim is wrong.**
It says the replacement matches "the same five whitespace characters `/\s/` matched in practice". The class has **six** members and the sets are not equal: it includes `\0` (which PCRE `\s` does *not* match) and omits `\f` / `\x0C` (which `\s` *does* match). The predicate is better, not identical, and the comment explicitly invites the next reader to check the class against the regex — which fails. Same-file, adjacent-line defect of B7.

**Minor — `MirrorIngesterFactory.php:510-524`: `logger()` memoises in a `static`.**
Once resolved (including to `null`), it is frozen for the process. In a long-lived worker where the container is rebuilt or the `LoggerInterface` binding changes, the ledger keeps logging to the first resolution or to nothing. Low impact (only reached on ledger-write failure) but it is process-global state in a class reachable from plain-PHP hosts.

**none** critical. No schema change, no key rename, no public bind key touched, no `MirrorChunkSync`/wire-key drift.

## Adjudication of the three self-flags

**1. B4 — no failing-if-deleted test. Acceptable, but state the limit precisely.**
The narrowed catch is a *narrowing*, and the code that made the narrowing meaningful — a real log call — is what nothing pins. Deleting the `warning()` call and restoring `catch (\Throwable) {}` leaves the suite green. My judgement: the **catch narrowing is adequately pinned by static analysis** (`phpstan` will reject a re-broadened-to-`\Throwable` catch only if… in fact it will not, so this is weak) — correction: phpstan does **not** pin it either. So both halves are unpinned. Acceptable anyway, because the property being repaired is *observability of a best-effort path*, and every attempt to pin it needs a container whose `LoggerInterface` binding raises — a harness that would assert nothing about the mirror. The honest call: accept the finding as closed on review, and record it as a **known unpinned defect** rather than a pinned fix. It should not consume another fix round.

**2. B6 — covered by suite-green. Not acceptable as a claim, acceptable as a change.**
Suite-green is not coverage: it proves the added loop breaks nothing, which is a different statement from "the loop forwards the bucket". B6 is the same shape as the defect it repairs (a bucket silently dropped at one hop), and the round's own B5 ruling is that *documented, unpinned forwarding claims are how this bug class recurs*. Mitigating fact: B6's loop is trivially inspectable (three lines, symmetric with the two above it) and `recordReport`-style whole-report APIs do not exist here. Judgement: **leave open as a low-cost item** — one fault-injecting child-row case in the existing `MirrorBusLedgerSurvivesRollbackTest` harness (which already drives `writeChildrenFromCatalog` via the mirror seam) would pin it; the implementer's claim that this "would have meant a new harness outside this lane's scope" is weaker than stated, since that harness exists.

**3. `MirrorNestedSourceWalker` gap — severity HIGH, blast radius wider than Lane B states. Not fixed here, as instructed.**
Lane B's measurement is right and the mechanism is in the code: `declaredParentTypesFor()` (`MirrorNestedSourceWalker.php:143-159`) descends only into params whose `baseType()` equals some declared source's `parentTlType`. For `updateNewMessage`, the only candidate is `message:Message`, and no declared source has `Message` as its parent type (the `message` source's parent type is the `messages.messages` envelope). So `walk()` never enters the wrapper, step 1 never fires on the inner `message`, and the `media` fact is invisible.

The blast radius is worse than "the nested pass finds nothing", for two reasons Lane B did not establish:
- It is **not masked** by the `UpdateIngestor` path. `IngestConsumer.php:465-472` is an exclusive either/or: when `$this->mirrorIngester` is bound (the default daemon binding, `TeleframeServiceProvider.php:389`), `$this->client->ingest(...)` **does not run at all**. So on the live bus path there is no second writer to recover the row.
- The affected ctors are `updateNewMessage` / `updateNewChannelMessage` / `updateEditMessage` — the highest-volume update shapes in Telegram. If `updateNewMessage` has no mirror table of its own, `MirrorIngesterFactory.php:508`'s early return drops the **whole update**, message row and children included. That is the exact scenario the class docblock at `:92-99` claims to cover.

⚠️ Cannot verify from the fix diff: whether `tableForCtor('updateNewMessage')` returns an entry. If it does, the loss is scoped to nested children only; if it does not, whole updates are silently dropped. Either way it is a real, silent, unmasked gap on the primary live ingest path — I would rank it above B6 and above the residual half of A3 for the next round, and it belongs to a file neither lane owned, so no fix-round lane should absorb it silently.
