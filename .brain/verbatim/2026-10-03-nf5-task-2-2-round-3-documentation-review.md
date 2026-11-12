You are a SCOPED RE-REVIEWER for FIX ROUND 3/5 on Task 2.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. This round was DOCUMENTATION-ONLY. Verdict each finding ADDRESSED or NOT ADDRESSED, and flag NEW breakage only. Be brief — this diff is small.

Your inputs:
1. Brief: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-brief.md
2. Implementer report — "Round 3 fix" section at the end: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md
3. The diff ONLY (1 commit, 5.5 KB, 65825ece..00a89934): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-65825ece..00a89934.diff

## The two findings

1. **The report cited a function that does not exist.** `task-2.2-report.md:460` justified the `MirrorIngesterSeamTest` assertion inversion with `peerFlagColumns()` flagging `peer_id`; `grep -rn peerFlagColumns` hit only that line. The real mechanism is `MirrorFactDecomposer.php:465` (`$type === 0 || $id === 0` emits a clue) with the `return;` at `:470` — `:458` is blank, so the brief's own "458-470" range was also wrong. Required: replace the invented citation with the real file:line, verified.

2. **Two more stale key shapes.** `tf_message_search`'s real PK is `(account_id, token, peer_type, peer_id, id)`. The MIGRATION HEADER `2026_09_29_000300_create_tf_message_search_table.php:43` still said "(account_id, token, id)" — self-contradicting its own `:123` `->primary([...])` — and `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:29` said the same.

## What to check

- **The diff must be COMMENT-ONLY.** No runtime behaviour may change. The implementer claims it verified `git diff 65825ece HEAD` has no non-comment lines. Confirm independently.
- **The sweep, not just the instances.** Two prior partial sweeps of this class each missed occurrences, so round 3 was told to sweep repo-wide. The implementer reports: **4 live claims fixed** (migration `:43` PK shape; migration `:54-56` — a SECOND false claim in the same header, since the `tf_message_search_message_idx` index is on `(account_id, peer_type, peer_id, id)` and is addressed by both `index()` and `forget()`; `MessageSearchQuery.php:29`; report `:460`), **5 hits inspected and correctly left alone** as genuinely correct prose (including `TfMessageSearch.php:70`, which must keep naming the wrong shape as history), and **1 found but NOT fixed**: `docs/schema/model-relation-gap.md`-adjacent `docs/schema/model-build-order.md:208`/`:537-541` claiming `tf_message_search` has "no PK declared".
  - Adjudicate each of the three categories. For the 5 left alone, spot-check that they really are correct prose and not four more misses. For the 1 not fixed, judge whether deferring is defensible — note the report calls it "a different sub-class (never names the widened key) in a self-described dated analysis artifact". If you think it should have been fixed, say so plainly.
- **Verify the corrected citation is now TRUE**: that `MirrorFactDecomposer.php:465` really is the `$type === 0 || $id === 0` guard and `:470` really is the `return;`, and that `grep -rn peerFlagColumns` now hits no code.
- **Verify the migration header's corrected claims are true against the migration body** — particularly the `:54-56` index claim (name, column order, and which methods address it).
- Constraints: no DDL changed, dial ratchet unmoved (both pins 34, 34 migration files), no credential/session/`access_hash`/DB password.

## PARKED — do not re-raise
`MessageSearchIndexer` 0-default public signature; the `80.98%` / "136 dialogs" figures (inherited from the brief); `StreamSocketReadTimeoutTest.php:148`'s wall-clock bound.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT edit anything.

OUTPUT FORMAT:
A table: finding | ADDRESSED / NOT ADDRESSED / PARTIAL | evidence with file:line.
Then the three sweep categories with your adjudication.
Then NEW BREAKAGE: Critical/Important/Minor, or "none".
Be concise. No praise padding.

I'll start by reading the inputs.

Found a possible new issue. Let me verify line numbers precisely.

Found a likely new stale citation. Verifying.

Found a real issue. Verifying it precisely.

Let me verify the report's corrected citation and the `:460` region.

## Findings

| # | Finding | Verdict | Evidence |
|---|---|---|---|
| 1 | Report cited non-existent `peerFlagColumns()` | **ADDRESSED** | `task-2.2-report.md:461-463` now cites `MirrorFactDecomposer.php:465` / `:470`. Verified true: `:465` is `if ($type === 0 \|\| $id === 0) {`, `:470` is `return;`, `:458` is blank, `:459` is the `normalize()` line. `grep -rn peerFlagColumns` now hits only `task-2.2-report.md:530`/`:599` (prose about the fix), `progress.md:412-413` (finding text), and `:599` (resolution row) — **no code**. |
| 2 | Migration header `:43` self-contradiction | **ADDRESSED** | `..._create_tf_message_search_table.php:43` now reads `(account_id, token, peer_type, peer_id, id)`, matching `primary([...])` — which is at **`:130`**, not `:123`. |
| 2b | `MessageSearchQuery.php:29` stale shape | **ADDRESSED (shape)** / stale pointer | `:29` shape now correct. But see NEW-1. |
| 3 | Diff comment-only | **CONFIRMED** | 17 added lines, **0** non-comment. No `Schema::`/`->index(`/`->primary(`/`DB::`/`$table->` lines in the diff. Migration file count 34 → 34; dial ratchet unmoved. No credentials/`access_hash`/session strings introduced. |

## Sweep adjudication

**4 fixed — all verified true:**
- Migration `:43` PK shape ✓ (matches `:130`).
- Migration `:54-56` index claim ✓ — `tf_message_search_message_idx` at `:149` on `['account_id','peer_type','peer_id','id']`; and `MessageSearchIndexer::index()` deletes on exactly `account_id, peer_type, peer_id, id` (`:316-320`), as does `forget()` (`:353-357`). Both writers, correct column order.
- `MessageSearchQuery.php:29` ✓ shape.
- Report `:460` ✓.

**5 left alone — I spot-checked all five; all are genuinely correct prose, not misses.** `TfMessageSearch.php:70` is the load-bearing one and correctly keeps naming the wrong shape as *what earlier revisions said*, followed by "both are wrong". `MessageSearchIndexer.php:271-272` is past tense. `MessageSearchIndexer.php:157` claims row *multiplicity* per `(account_id, id)` — a claim widening doesn't falsify. `TfMessageSearch.php:16` and `UpdateIngestor.php:647-649` already state the 4-column peer-scoped key. `SafeDelete.php:49-52` states the full 5-column key. No misses here.

**1 not fixed — deferral is defensible, with one correction to the report's reasoning.** `docs/schema/model-build-order.md:208`/`:537-541` claim cols `3` + "no PK declared", citing `2026_09_29_000300:77`. I verified `:77` is the `Schema::create` line and that the table had a PK at `:92` from its *original* commit `0a61f41b` — so "no PK declared" was false at capture date, exactly as the report argues, and the cols-3 figure was true then too (3 cols at `0a61f41b`). Correcting a frozen, self-described dated artifact would misrepresent its capture. **Deferral stands.** But the report's framing understates one thing: this is not merely a stale-shape claim, it is a stale *column count and absence-of-PK* claim about the very table this round rewrote, and it is the one instance a reader of the widening would most likely trip over. It should be carried on the task's residual list rather than closed.

## NEW BREAKAGE — Important

**NEW-1 — this commit broke three correct `file:line` citations by shifting the line it cites.** The header edit added **+7 net lines** to the migration (`13 insertions / 6 deletions`), moving `primary([...])` from `:123` → `:130`. Three citations still say `:123`, which now lands on a comment line (`plans \`SEARCH tf_message_search USING COVERING INDEX`):

- `MessageSearchQuery.php:30` — **newly authored by this diff**, so it was stale on arrival.
- `SafeDelete.php:52` — was correct at `65825ece`, broken by this shift.
- `TfMessageSearch.php:69` — was correct at `65825ece`, broken by this shift.

All three must read `:130`. This is precisely the stale-citation class this round was chartered to eliminate, and it is now three instances deep in files the round declared swept and correct. Self-referential hazard: a future round that greps for `:123` will find these and must distinguish "cited the PK" from "cited the plan-measurement comment" (that block starts `:121`).

**Minor — `MessageSearchQuery` is not strictly peer-unconstrained.** The new migration header text says "`MessageSearchQuery` constrains NO peer — a search is account-wide". True of the `tf_message_search` subquery (`:150-153`), but `search()` takes `?int $peerId, ?int $peerType` and applies them to `tf_messages` (`:176-179`). The claim is about the index path only; worth a clause so a future reader doesn't "fix" the peer legs into the PK on the strength of it.

No Critical breakage: comment-only diff, no runtime path touched, migration count and dial ratchet both unchanged.
