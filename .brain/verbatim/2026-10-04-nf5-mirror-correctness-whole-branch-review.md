You are the FINAL WHOLE-BRANCH REVIEWER for the NF5 mirror-correctness plan in /home/me/Documents/projects/teleframe. You have the most capable model available for this role because this is an architecture-level judgement, not a diff scan. All seven per-task reviews already passed; your job is what they structurally could not see.

## Your input

The review package: **26 commits, 886 KB** — `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-85b2682c..54949882.diff`

The plan that produced it: `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-10-02-nf5-mirror-correctness.md`

The per-task reports, which carry the measurements each task made (read the ones relevant to your findings):
`/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-{1.1,1.2,2.1,2.2,3.1,4.1,5.1}-report.md`, plus `defect-child-text-column-report.md` and `stale-defect-expectation-report.md`.

Read the diff in sections — it is too large for one pass. Prioritise by blast radius.

## What this branch claims to have done

Phase 1 stopped silent loss; Phase 2 made every primary key Telegram's real identity; Phase 3 made every catalogued table reachable or documented-unreachable; Phase 4 made the mirror self-auditing; Phase 5 produced the measured relation graph and corrected the spec's false guarantees. The operator's four acceptance criteria were: (A) no fetched fact silently discarded, (B) every PK is Telegram's real identity, (C) relations correct and documented in advanced form, (D) a full-history backfill loses nothing.

**Criterion D was NOT verified and cannot be** — live verification is operator-only by explicit constraint, and no automated agent touched Telegram or `.env`. Judge whether the branch's static evidence honestly supports (D) or merely asserts it.

## What I want from you, in priority order

1. **Does the branch actually deliver its claims, or does it deliver tests that describe the work?** Per-task reviews checked each task in isolation and each found real defects (good sign), but a branch can pass seven task reviews and still not be correct. Specifically: are there claims in the plan's terms that the diff does not deliver?
2. **Cross-task consistency.** Each task's review saw one task. Look for defects that only exist BETWEEN tasks: a doc that describes a key shape another task changed; a comment that two tasks made inconsistent; a test that pins behaviour another task altered; a pin, a count, or a wire-key that drifted. This is where the remaining defects are.
3. **The unfinished work, judged honestly.** The branch deliberately left these — say whether each leaving is defensible and whether any is load-bearing for the claims above:
   - Phase C group 5 `tf_bot_infos` + children ("derivable" is not a blocker; the flagged `user_id` is a real identity)
   - Phase C groups 1/2/6 deferrals (`tf_dialog_filters_*_peers`, `tf_todo_lists`/`_items`, `tf_forum_topics`) — all pinned as unreachable
   - 213 of 266 tables carry no FK; ~80 tables still never analysed; `MirrorFactWriter fkClues` / `PeerShapeTool` unverified
   - `tf_message_entities` — edge blocked on a colliding key (identity is `(message, offset, length)`)
4. **The two defects reported but not fixed**, both in files another task owned: `tests/Console/BackfillBareDialogsCtorTest.php:14-22,142` asserts a MEASURED-FALSE claim (that the wire spells `_ => 'dialogs'` — the wire sends `messages.dialogsSlice`, and the bare spelling is not a registered constructor); and `src/Laravel/Console/BackfillCommand.php:157-162`'s `DIALOGS_CTOR_BY_WIRE_TYPE` maps two bare spellings the wire never produces, in a map whose own comment says they cannot occur. Judge severity — a green test pinning a false wire spelling is the exact class Phase 4 exists to kill.
5. **A known load-sensitive flake**: `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:148` asserts wall-clock `elapsed < 2.0` and trips at ~2.02s under full-suite parallel load; passes standalone. It predates this branch. Judge whether a wall-clock assertion belongs in a correctness suite at all.
6. **Deferred minors and parked findings** — triage which must be fixed before merge and which may ship. Read the ledger at `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/progress.md`; every line beginning `Task <N>: minor (deferred)`, `parked`, or `Ruling:` is yours to triage.

## Constraints that bound the whole branch

Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/` — `src/Core/**` and `src/Teleframe/**` are strictly zero-regex. Session strings are credentials: no session value, `access_hash` VALUE, or DB password anywhere. Redis wire keys are opaque state (`tg:stream:updates`, group `teleclient`, `tg:bus:routes`, DL, reload channel). Public bind keys stay fixed (`teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backup.vault-factory`). Generated artifacts are never hand-edited. The dial ratchet is a ratchet, not a freeze — both pins (`CURATED_DIAL_COUNT`, `assertLessThanOrEqual` in `ShipDialGoldenTest`) move together, never deleted. Current state: 34 migration files, both pins 34, `tests/Console tests/Ingest tests/Schema` = 660 tests / 20635 assertions / 0 errors, phpstan level 5 clean, full suite ~4036 tests.

Note also: the branch was executed with several lanes dying to infrastructure (`canceled: parent canceled`, `child_rejected`) and their residues recovered by hand. Check specifically for any half-finished work that a lane left behind and that no review caught — a stray scratch file, a probe test, a commented-out assertion, a `# [sic]`, an orphaned docblock.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT fix anything. You review.

OUTPUT FORMAT:
- **VERDICT**: is this branch correct as it stands — YES / YES WITH FOLLOW-UPS / NO
- **Findings**, each labelled Critical / Important / Minor, with file:line and a concrete fix. Say which of criteria A–D each one bears on.
- **Deferred-minor triage**: which must be fixed before merge, which may ship.
- **What the branch genuinely does NOT deliver**, stated plainly.

Be concise and specific. No praise padding. If the work is good, say so once and move to what is wrong.

I'll start by orienting myself in the package, then read the diff in sections by blast radius.

Read the plan, the ledger, all 26 commits' diffs by blast radius, and independently re-ran `tests/Schema`+`tests/Mirror` (359 tests / 23220 assertions, green) and `tests/Console`+`tests/Ingest` (388 tests, 1 pre-existing skip, green).

## VERDICT

**YES WITH FOLLOW-UPS.** The engineering is genuinely strong — measured claims, real RED-then-GREEN mutation proofs, and several cross-task defects (the `tf_messages_media` column-name collision in `SafeDelete`, the wrong join legs on `TfMessageMedia`) were caught and fixed with regression tests, which is exactly the failure mode I was told to hunt for. No lane residue: clean tree, no untracked files, no scratch/probe/`[sic]`/commented assertions in any changed file, zero-regex clean on `src/Core`+`src/Teleframe`, both dial pins moved together (34 files / 34 / 34), wire keys and public bind keys untouched. Five Important items must be dealt with; none is a runtime data-loss bug.

## Findings

### Important

**1. Phase 5's headline artifact publishes primary keys in the wrong column order — and the gate cannot catch it. (criterion C)**
`bin/generate-relation-graph.php:97-103` appends any column with `pk > 0` in `PRAGMA table_info` **declaration** order and discards the `pk` ordinal, which in SQLite *is* the 1-based position in the key. So `docs/schema/mirror-relation-graph.md:581` publishes `tf_messages` as `(account_id, id, peer_type, peer_id)` when `2026_09_14_200010_create_tf_messages_tables.php:186` declares `(account_id, peer_type, peer_id, id)`. Same for `tf_messages_entities` (:584) and ~32 other rows, and for `tf_message_search` (:580), where the published order `(account_id, token, id, peer_type, peer_id)` **inverts the exact argument the migration's own docblock rests on** ("token IMMEDIATELY after account_id … so the prefix range scan stays contiguous"). `tests/Schema/RelationGraphIsCurrentTest.php:442` repeats the identical bug (`if ((int) $column->pk > 0)`), so the two-round-hardened "independent reflection" shares it — the reviewed claim that the gate "must reflect INDEPENDENTLY of the generator" is true of *cardinality and constraint counting* and false of *key order*.
Fix: `usort` the collected columns by `(int) $column['pk']` in both files; regenerate the graph; the headline counts (53/213/54/55) are unaffected because they are group-based.
Also fix `bin/generate-relation-graph.php:210`: `$primaryKey[$candidate] === $primaryKey[$table]` is order-**sensitive** on an order-corrupted array, so `1:1` cardinality inference can be wrong. `array_diff` at :206 and :187 is order-insensitive and fine.

**2. The key widening is `Schema::create`-only; on the operator's populated database the defect this branch fixes is still live. (criteria B, D)**
No `Schema::table('tf_messages'…)` exists anywhere in the dial; there is no ALTER, no backfill migration, and no documented rebuild step. `peer_type`/`peer_id` are now NOT NULL with no default, so an in-place alter is impossible anyway. Meanwhile the branch's own comment (`2026_09_14_200010:673`) records that `MirrorFactWriter` derives its upsert key from the **live** primary key — so on the existing database `tf_messages` keeps `(account_id, id)` and the 80.98% silent overwrite the branch measured continues until the table is dropped and re-ingested. Nothing in the diff, the migration, the relation graph, or the spec tells the operator this. At minimum add an operator-facing note; ideally state that the already-collided rows are unrecoverable and a full re-backfill is required. **This is the single largest gap between what the branch asserts and what a host experiences.**

**3. `src/Teleframe/Ingest/UpdateIngestor.php:669-674` contradicts its own body.** The `applyDeleteSideEffect()` docblock still reads: *"The curated dial keys BOTH message surfaces (account_id, id) … there is no narrower predicate the schema can express, and inventing one would make channel deletes a silent no-op."* Task 2.2 widened the dial, and lines 707-716 are precisely that narrower predicate. This docblock was not touched by the branch (confirmed: no diff hunk), which is the textbook cross-task miss — Task 1's reviewer saw `(account_id, id)`, Task 2.2's reviewer saw only migrations/resolver.
Fix: rewrite the four lines to describe the peer-scoped predicate and the unknown-peer over-broad fallback that `SafeDelete` now implements. (criterion B)

**4. `tests/Console/BackfillBareDialogsCtorTest.php:14-22,142` — a green test pinned to a wire spelling the wire never produces.** `api_full.tl:279-281` declares `messages.dialogs` / `messages.dialogsSlice`; there is no bare `dialogs` constructor in the scheme, and `src/Teleframe/Backfill/DialogDiscovery.php:68` itself compares against the **qualified** `messages.dialogsNotModified`. The file's central claim — "a fixture that spoke the convenient spelling could not have caught a defect that only exists in the spelling the wire actually uses" — is inverted: the wire's spelling *is* the convenient one. It passes solely because of the two dead map entries at `BackfillCommand.php:158,160`. The real hole this file was written to guard (`dialogsSlice` was a genuine second ctor the catalog did not declare) is already covered by the qualified entries and by `BackfillBareDialogsCtorTest`'s own sibling coverage.
Fix: delete the file, or re-anchor it on the qualified `messages.dialogsSlice` — which *is* a real second wire ctor and a real regression risk. Either way the 35-line docblock asserting a measured-false wire fact must not ship. (criterion A)

**5. `src/Teleframe/Ingest/MessageSearchIndexer.php:299,350` — public defaults of `0` against NOT NULL-no-default columns.** `2026_09_29_000300:103-104` declares `peer_type`/`peer_id` with no default; `index()` and `forget()` default both to `0`. A caller omitting them writes an unreachable `(account_id, token, 0, 0, id)` row — silent, and the exact shape the branch spent 26 commits removing. The ruling ("a signature decision beyond this task's mandate") is weak: there is no valid zero value, so the fix is a *tightening*, not a behaviour change, and it cannot break a caller that passes the pair (the ruling itself states every in-repo caller does).
Fix: drop the two defaults. (criterion A)

### Minor

**6. `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:17` and `:26`** — two stale `(account_id, id)` claims ("The parent message key is carried INLINE as (account_id, id)", "The button carries the message key half INLINE (account_id, id) exactly as the entities child does") in the *same docblock* whose list four lines above was corrected to the 4-column shape by this very commit. Two-line fix. Line 42's `(account_id, id) RESTRICT` is about `tf_channels`, which is unchanged — leave it.

**7. `src/Laravel/Console/BackfillCommand.php:1374-1379`** — "the caller's page … keeps the bare constructor that actually came off the wire" is measured-false. The two dead map entries it enables are harmless at runtime (the qualified entries carry the work) and it is the in-file false claim that let finding 4 stand unchallenged for the whole branch.

**8. `src/Laravel/Models/TfIngestClue.php:161-165`** — "a six-character membership test says **exactly** what the regex said". `strpbrk($head, " \t\n\r\0\x0B")` includes `\0` (PCRE `\s` does not) and omits `\f` (PCRE `\s` does). The predicate is better; the equivalence claim is false and the branch's own rule ("a comment's job is to carry the measurement") makes this a fix, not a defer.

**9. `src/Teleframe/Ingest/MirrorResultPolicy.php:62`** — claims `messages.getAllStickers` is admitted; `DEFAULT_METHODS` (:107-116) contains no such entry. Pre-existing, file untouched by the branch, and it errs in the safe direction (under-admission). May ship.

**10. `docs/schema/model-build-order.md:208`** — "**no PK declared**" citing `2026_09_29_000300:77`; the PK is at `:92`. Deferred as a "frozen dated artifact", but the header carries **no capture date or commit**, so "frozen" is unevidenced — a reader takes it as current. Fix: stamp the capture commit in the header, which makes the deferral true. (This is the one ledger deferral whose stated justification does not hold.)

**11. `tests/Ingest/EveryCataloguedTableIsReachableTest.php:326`** — the `tf_message_entities` excuse defers the fix as "a MIGRATION change, out of this task's scope (Task 2.2 owns migrations)"; Task 2.2 then owned migrations, widened 32 siblings, and did not fix it. Worth recording in the excuse: the sibling `tf_messages_entities` (`2026_09_14_200011`) already carries the correct `(account_id, peer_type, peer_id, id, position)` key, so `tf_message_entities` is a **duplicate of a table that already works** — the honest end state is either key it with `position` or retire it as a duplicate, not indefinite deferral. The *current* leaving (documented-unreachable, no edge declared) is defensible and is the right call; declaring the edge before the key fix would have been silent data loss.

**12. Asymmetric fatality for the new ledger.** `IngestGateCommand.php:105-112` calls `TfIngestClue::recordReport()` unguarded, while `BackfillCommand::recordClues()` wraps the identical call in `catch (QueryException)` on the stated principle that "a host that has not run the new migration must still be able to crawl history". A gate on an un-migrated host dies before printing its verdict. Defensible either way, but the asymmetry is undocumented at the gate site.

**13. Operational judgement on the gate's new verdict, not a code defect.** `unmappedClues`-alone now **fails** the exit code while advancing the watermark, and the same comment block states that unmapped fields are "the expected bucket on live traffic, not a transient fault". If that is true, the daily gate exits 1 on essentially every real run — which destroys its signal value and reproduces the "printed, then ignored" defect the change was made to end. The gate currently cannot distinguish "expected modelling gap" from "regression". Worth deciding deliberately before this ships, not after an operator disables it.

## The load-sensitive flake (`StreamSocketReadTimeoutTest.php:148`)

**A wall-clock assertion is legitimate *in kind* here, and this one is not vacuous — but the value is wrong.** The property named ("a genuine EOF must raise on the first read, not be retried until some budget runs out") is genuinely wall-clock, there is no observable read-attempt counter on a real socket, and the discrimination is sound: correct cost is ~0 ms against `READ_RETRY_BUDGET_SECONDS = 30.0` and `DEADLINE_S = 20.0`, so `< 2.0` does exclude the retry path (and the `assertSame('RuntimeException', …)` catches the SIGKILL case). The defect is that 2.0 is simultaneously ~15× the plausible correct cost — too loose to catch a partial regression such as one backoff — and tight enough to trip at 2.02 s under parallel load. Derive it instead of hardcoding it: `assertLessThan(self::READ_RETRY_BUDGET_SECONDS / 10, $elapsed)` (3.0 s) ties the bound to the shipped budget and gives it scheduler headroom. It predates the branch; **not a merge blocker.**

## Deferred-minor triage

**Fix before merge:** findings 1 (generator + test, one-line each, regenerate), 3 (four lines), 4 (delete or re-anchor the test), 6 (two lines), and finding 2 at least as an operator-facing note. Findings 1 and 3 are the branch violating its own stated rules — a published key shape that is wrong, and a comment that contradicts its own code — which is the precise defect class Phase 5 exists to eliminate; shipping them would leave the branch's central claim hollow.

**Fix, cheap:** findings 5 and 8.

**May ship:** 7, 9, 10, 11 (with the duplicate-table note), 12, 13, the flake retune, and the parked rule-4 fabrication at `MirrorTableResolver.php:224-238` — that one is a documented, measured, deliberate policy boundary with the reasoning recorded inline, which is the correct way to park a judgement call.

**One parked item I do not accept as-is:** none besides the above. The parked `unmappedClues` hold-scoping ruling (progress.md:52) is well argued and correctly notes the failure is still recorded and still fails the exit code — I accept it, subject to finding 13.

## What the branch genuinely does NOT deliver

- **Criterion D is asserted, not supported, for the operator's actual database.** The key-widening evidence is unusually strong (live measurement: 136 dialogs holding `id=1`; 165 312 562 messages, 80.98%, sharing an `(account_id, id)` slot), and the write-path argument (`peer:` would be decoration if ids were global) is decisive. But **no full-history backfill was run and none can be**, and per finding 2 the fix cannot even take effect on a populated database without a drop-and-re-ingest that nothing documents. Static evidence supports D *for a freshly migrated schema*. It does not support it for the live one, and the branch does not claim otherwise anywhere I can find — the reports correctly mark Step 5's live-mirror claim OPERATOR-ONLY. That honesty is the right posture.
- **Criterion B is delivered for the messages domain and not elsewhere.** ~32 tables plus `tf_messages_service` and its children are correct. `tf_message_entities` remains keyed on a column no constructor carries. `MirrorTableResolver` rule 4 can still fabricate a key for a *new* catalog entry (parked, documented). 213 of 266 tables carry no FK, so "the mirror never holds an orphan fact" is false for peers — correctly retracted in the spec rather than asserted.
- **Criterion C is delivered in measurement but not in accuracy.** The 53/213/54/55 counts, the disjoint45+6+2+1+1 partition, the two-mechanism cross-check, and the retraction of `model-relation-gap.md` §1's false numbers are all real and well-evidenced. But the per-table key *shapes* the graph publishes are in the wrong order for the entire messages family (finding 1), so the artifact is currently wrong about the one relation family this branch was built to fix.
- **Criterion A holds on every live write path I could trace** — the `$first ??=` short-circuit, the four discarded clue buckets (now ledgered at three sites), the delete path's cross-dialog blast radius, the `tf_messages_media` column collision, and the `1264`-out-of-range `TINYINT position` overflow are all genuinely closed, each with a behavioural test. The exception is finding 4, where a gate for a real hole was pinned to a fiction instead.
- **No relation integrity is enforced for peers.** Impossible by construction (one FK cannot branch on a type int), and the branch says so instead of implying otherwise — but `MirrorFactWriter fkClues` and `PeerShapeTool`, named in `299999` as the substitute, remain unread, and the spec's §7a correction now rests on that unverified claim. That is honestly flagged in the branch's own docs; it is still the largest unverified premise left standing.
