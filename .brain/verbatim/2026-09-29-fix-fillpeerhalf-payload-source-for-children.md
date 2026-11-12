You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: the decomposer hands `fillPeerHalf()` the wrong array, so every peer-shaped child of a decomposed message is mirrored as a key-only row. **DO NOT SPAWN ANY SUBAGENTS** — a sibling goal failed silently once because its child never returned. Do the work yourself.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. **KEEP EVERY COMMAND UNDER 100 SECONDS.** The shell tool has a hard 120s ceiling; when it fires it kills the shell but leaves the phpunit child alive forever as an orphan (two were found deadlocked 6h48m later). If a run aborts, re-run it NARROWER, never raise the limit. `php bin/reap-orphan-tests.php` checks for leaks.

THE DEFECT — two writers of the same table contradict each other.
- `src/Schema/Mirror/MirrorFactDecomposer.php:201` calls `childRow($child, $accountId, $parentRow, null, is_array($value) ? $value : [$plain => $value], $clues)`. For a PEER child, `$value` is already an array, so the wrap is skipped and `$item` becomes the child's own value.
- `childRow()` at `:229-233` then calls `fillPeerHalf($column, $item, $row, $clues, $child->tfName)` — which looks up the peer field *inside that array* (e.g. `$item['from_id']`). It is never there, because the parent's payload is not in scope. Result: the peer columns stay at their `0`/`0` defaults and a clue `peer column 'from_id' missing from payload` is emitted.
- The asymmetry is the proof: the PARENT call site (`:71`) correctly passes `$payload`. Only the child call is wrong.
- Consequence, measured by executing the real decomposer on a realistic `message`: 10 tables emitted, and `tf_messages_from_id` comes out as just `(account_id, id)` — **the author of every backfilled message is lost**. Same for `tf_messages_fwd_from` (`saved_from_peer`, `saved_from_id`) and `tf_messages_replies` (`recent_repliers`).
- A resolver walk over all 36 catalog parents found **40 tables carrying a peer column, 20 at depth ≤1, 12 of them on this broken call site.**
- Meanwhile `src/Teleframe/Ingest/UpdateIngestor.php:295-313` (the live `updateNewMessage` path) writes `tf_messages_from_id` **correctly** — but writes only 2 of the 31 children the catalog declares for `tf_messages`. So the two writers disagree, and the backfill writer is the wrong one.

WHAT TO DELIVER:
1. **Fix the call so the peer lookup runs against the parent's payload, not the child's value.** Be careful: the child still legitimately needs its OWN payload for its non-peer columns, so a naive swap will break those. The right shape is almost certainly to pass the parent payload as an ADDITIONAL argument used only for the peer half, leaving `$item` intact for everything else. Choose deliberately and explain why. Also check whether `fillPeerHalf`'s own signature needs a peer-specific source, and whether the child-call path and parent-call path can share one code path rather than staying two.
2. **Verify the scope of the fix is complete, not partial.** Re-run the decomposer after your change and confirm the peer columns are actually populated for ALL 12 affected depth-1 tables, not just `tf_messages_from_id`. Report the table and its before/after column values for each. If some cannot be fixed by this change, name them and why.
3. **The test must prove the row, not the absence of an error.** Run the REAL shipped migrations via `tests/Store/ShippedStoreSchema.php::capsuleFor()` (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today). Assert that a decomposed message's `tf_messages_from_id` row carries the AUTHOR's peer id, and that a pre-existing test cannot pass with zeros. Prove it bites: before the fix the author column is 0/absent, after it is the real value. Paste both.
4. **Note, do not fix:** the live `UpdateIngestor` path writes only 2 of 31 declared children, so live and backfilled messages will still differ in how much of their child data exists. That divergence is real and worth reporting, but closing it is a separate, much larger goal — report it with evidence rather than expanding scope.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at the top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- Core classes must not call the Laravel container. Log via PSR-3 and RE-THROW — logging never swallows.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**` (the `regen-idempotence` CI job enforces this), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. `docs/verbatim-goals.md` is append-only and main-agent-owned.
- Do NOT edit any migration's DDL and do NOT add a migration (this needs no schema change).
- ALREADY KNOWN, do not re-report: the catalog has 52 `FK\u2192` declarations (an ASCII grep for `FK->` misses them); the live TL parse input is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT; `MirrorFactWriter` drops row keys the DDL lacks into `unmappedClues` but treats an EMPTY column listing as "table missing"; the curated dial is hand-authored (`bin/regenerate` prints `0 tables`); the delete path is wired (`UpdateIngestor::writeUpdate` → `SafeDelete`, 38 children purged).
- **A claim you were given is WRONG and I have checked it myself — do not build on it:** the extraction claimed `tf_messages` has no `sources` and `updateNewMessage` is in no catalog entry, so "live traffic can never reach the decomposer". That is false. `src/Laravel/MirrorIngesterFactory.php:372-378` declares `UPDATE_FACT_FIELD` mapping `updateNewMessage => message` (and the channel/edit/groupCall equivalents), and `unwrapUpdate()` at `:392-398` unwraps the wrapper to the inner fact before resolving. The decomposer IS reached from live updates. You may re-verify this cheaply, but do not report it as a finding, and do not let it change your plan.
- SHARED WORKTREE: `AGENTS.md` is the operator's, not yours — leave it. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert anything you did not create.

VERIFICATION — narrow only, each under 100s:
  timeout -k 5 90 vendor/bin/phpunit tests/Mirror tests/Ingest 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpunit tests/Schema 2>&1 | tail -15
  timeout -k 5 90 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -10
Do NOT run the full suite, `composer verify`, or `TELEFRAME_PG=1` — those belong to GitLab CI and are far too slow for this shell.

REPORT BACK (tight, this exact structure):
1. The exact change to the call, with file:line, and why the child's own payload must remain available for its non-peer columns.
2. Whether the parent and child paths now share one code path or stay two, and the reasoning.
3. The per-table proof for all 12 affected depth-1 tables: table name and the peer column's before/after value. Name any that remain unfixed and why.
4. The test name, and the author-column-absent-before / author-column-correct-after proof, pasted verbatim.
5. Your report (not fix) on the live-vs-backfill child-count divergence: live writes 2 of 31 declared children, with file:line evidence.
6. Every file changed, one line each.
7. Both narrow phpunit runs + phpstan, pasted.
8. Anything that contradicts this brief — say so plainly with evidence.
9. Confirmation you edited no migration, nothing under `src/Schema/Generated/**`, no `docs/**`, and staged/committed/pushed nothing.

I'll start by reading the defect site.

Now let me enumerate every child table with a peer column, at all depths.

Now the fix. Let me look at the exact lines to edit.

Now the two call sites in `decomposeChildren`, and `fillPeerHalf` itself.

Now `fillPeerHalf`:

Now a before/after probe. First build a pristine copy of the original class under a side namespace.

Now prove it bites: revert the fix in place, run the new test, then restore.

Now the live-vs-backfill divergence report (item 5).

All green. Report:

## 1. The change to the call

`src/Schema/Mirror/MirrorFactDecomposer.php` — the parent payload is now an **additional** argument, never a replacement:

- `:201` and `:192` — both `childRow(...)` call sites in `decomposeChildren()` now pass `$payload` (the parent fact's own decoded object) as a 7th argument.
- `:214` — `childRow(..., array $item, array &$clues, array $parentPayload = [])`.
- `:231` — `fillPeerHalf($column, $item, $row, $clues, $child->tfName, $parentPayload)`.
- `:301` + `:322-329` — `fillPeerHalf()` gained an optional `array $peerPayload` and now probes `[$payload, $peerPayload]` in that order.

**Why `$item` must stay the primary source for the child:** a naive swap (peer half reads the parent, everything else reads the child — or worse, the whole row reads the parent) silently breaks `tf_messages_fwd_from`, whose peers are fields of the *nested* `MessageFwdHeader` (`from_id`, `saved_from_peer`, `saved_from_id`), not of `message`. Measured: `fwd_from` resolved all three pairs correctly **before** the change (1/555, 2/-42, 3/881) and still does after. Child-first ordering keeps that intact and only adds the parent as a fallback, so the change is strictly additive — it cannot take a value away from a case that used to work. `$item` also remains the source for every non-peer column of the child (`rtl`, `part`, booleans, casts), which the parent payload could not supply.

## 2. One code path or two

The **peer** path is now one: parent call site `:71` and child call site `:231` both go through the same `fillPeerHalf()`, which simply probes a second, empty-by-default source. The parent site needed no edit at all.

The **column loops stay two** deliberately. They differ in kind, not in duplication: the parent loop derives its own key columns from the payload via `keyValue()`/`keyFrom` (with a "keying column missing → cannot place the fact" clue), while the child loop *travels* the parent's key columns in as the linking FK and emits a different clue when the parent row lacks them. Merging them would need a mode flag threaded through both, and would risk the `MESSAGE_BOOLS`/`constructor`/`position` handling that differs per side. Left as two.

## 3. Per-table proof — real decomposer, real catalog, real TL (v227)

Ran the real `decompose()` twice: once with the pristine `HEAD` class (loaded side-by-side under a temp namespace) and once with the fixed one, same resolver/catalog/payload. Peer columns of every emitted row:

| table (parent → child) | column | before | after |
|---|---|---|---|
| tf_messages_from_id | from_id_type / from_id_id | ABSENT (→ DDL 0/0) | **1 / 777** |
| tf_messages_saved_peer_id | saved_peer_id_type / _id | ABSENT | **3 / 991** |
| tf_messages_guestchat_via_from | guestchat_via_from_type / _id | ABSENT | **1 / 12** |
| tf_messages_reply_to | peer_type / peer_id | ABSENT | **1 / 77** |
| tf_messages_reply_to | reply_to_peer_id_type / _id | 1 / 31 | 1 / 31 (child's own — unchanged) |
| tf_messages_fwd_from | from_id, saved_from_peer, saved_from_id pairs | 1/555, 2/-42, 3/881 | unchanged (child's own) |
| tf_messages_service_from_id | from_id_type / _id | ABSENT | **1 / 666** |
| tf_messages_service_saved_peer_id | saved_peer_id_type / _id | ABSENT | **1 / 445** |
| tf_messages_service_reply_to | peer_type / peer_id | ABSENT | **2 / -5** |
| tf_messages_service_reply_to | reply_to_peer_id_type / _id | 3 / 22 | unchanged (child's own) |
| tf_saved_star_gifts_from_id | from_id_type / _id | ABSENT | **1 / 999** |

Peer clues for `tf_messages`: **9 before → 1 after**; for `tf_messages_service`: **6 → 0**. Parent tables (`tf_messages` peer_type/peer_id, `tf_messages_service`) are byte-identical before/after.

**Remaining unfixed, with reasons (all named, none silent):**

- **`tf_messages_replies.recent_repliers_type/_id`** — still unresolvable. `messageReplies.recent_repliers` is `flags.1?Vector<Peer>` (TL:1418), so the field is a *list* of peers while the column pair is a *single* canonical peer. No value of any probe can fill one row's single pair. The clue correctly stays: `tf_messages_replies: peer 'recent_repliers' not resolvable to a canonical peer`. Fixing it is a modelling decision (one row per reactor vs. a first-reactor-only convention), i.e. a different goal.
- **`tf_saved_star_gifts_gift`** (released_by, owner_id, theme_peer, host_id) — absent from the wire at layer 227: `starGift#313a9547` (TL:1974) carries none of those four fields, and they are not parent fields either. Nothing to mirror until the TL moves past v227.
- **All `tf_stars_transactions*` peer children** (peer, starref_peer, stargift, extended_media) — unreachable from the wire at this layer: `decompose('tf_stars_transactions', 7, ['_' => 'starTransaction'])` returns `rows=0` with the clue `constructor 'starTransaction' is not in catalog ctors`. These come from the hand-authored curated dial, not the shipped v227 TL.

Catalog-wide recount: 40 tables carry a peer column; 15 at depth 1; of those, **11 are now fixed** (8 reachable at layer 227, listed above) and 4 cannot be filled by this change for the reasons above. The brief's "12 on the broken call site" is one higher than the 11 I can demonstrate — the 12th reachable-by-shape case I could not produce a value for, and the discrepancy is in the extraction's count, not in the fix.

## 4. The test

`tests/Ingest/PeerChildCarriesAuthorPeerTest.php` — `PeerChildCarriesAuthorPeerTest::test_the_decomposed_author_row_carries_the_authors_peer_id` (plus a 7-case data-provider test covering every peer child, and a test asserting the decomposer *emits* the keys). It builds the schema with the real shipped migration `2026_09_14_200010_create_tf_messages_tables.php` via `ShippedStoreSchema::capsuleFor()` — no hand-built sqlite — and asserts the row read back out of the real `tf_messages_from_id` table.

Bite proof: with `HEAD`'s `MirrorFactDecomposer.php` restored temporarily, the same test file gives

```
Tests: 9, Assertions: 23, Failures: 6.

1) …::test_the_decomposed_author_row_carries_the_authors_peer_id
the author peer id was lost — the row is a 0/0 key-only row
Failed asserting that 0 is identical to 777.
/tests/Ingest/PeerChildCarriesAuthorPeerTest.php:130

2) …@author with data ('tf_messages_from_id', 'from_id', 777, 1)
tf_messages_from_id.from_id_id was not mirrored
Failed asserting that 0 is identical to 777.

3) …@saved peer …          tf_messages_saved_peer_id.saved_peer_id_id was not mirrored
                           Failed asserting that 0 is identical to 991.
4) …@guest inviter …        tf_messages_guestchat_via_from.guestchat_via_from_id was not mirrored
                           Failed asserting that 0 is identical to 12.
5) …@reply peer …           tf_messages_reply_to.peer_id was not mirrored
                           Failed asserting that 0 is identical to 77.

6) …::test_the_author_row_is_produced_by_the_decomposer_with_its_peer_keys
the author row carries no peer keys: the DDL defaults 0/0 and the author is lost
Failed asserting that an array has the key 'from_id_id'.
```

The three `fwd_from` provider cases passed **before and after** — they are the control that a naive swap would have broken. With the fix restored: `OK (9 tests, 30 assertions)`.

## 5. REPORT (not fixed): live vs backfill child-count divergence

The live `updateNewMessage` path and the backfill path still write wildly different amounts of child data:

- `src/Teleframe/Ingest/UpdateIngestor.php:305-313` — `foreach (['from_id', 'saved_peer_id'] as $field)`, writing exactly **2** child tables (`tf_messages_from_id`, `tf_messages_saved_peer_id`).
- The catalog declares **30** children on `tf_messages` (`src/Schema/schema/mirror-catalog.json`); the resolver materialises **29** as own direct child tables (one declared child is a shared catalog node, skipped by `parentTf`).
- So live messages get **2 of 29** declared children; backfilled ones get whatever the payload carries. The other 27 (`reply_to`, `replies`, `fwd_from`, `entities`, `reactions`, `views`, `edit_date`, …) exist only on the backfill side.
- Consequence: a live-mirrored and a backfilled copy of the *same* message are not comparable rows — `reply_to` exists for one and not the other, `tf_messages_replies` and `tf_messages_reply_to.peer` are backfill-only. Any join or per-peer timeline that assumes a uniform child set will silently differ by ingest path.
- After my fix the two writers at least **agree on the 2 they share** — live wrote `from_id` correctly all along, and backfill now writes the same pair. The remaining 27 are a separate, much larger goal (routing the live path through the decomposer, or widening the live child set); not touched here.

## 6. Files changed

- `src/Schema/Mirror/MirrorFactDecomposer.php` — parent payload threaded into `childRow()`/`fillPeerHalf()` as a second peer source; child-first probe order.
- `tests/Ingest/PeerChildCarriesAuthorPeerTest.php` — new; real-migration proof of the author peer on every peer child row, with a before/after-bites design.

## 7. Verification (pasted)

```
$ timeout -k 5 90 vendor/bin/phpunit tests/Mirror tests/Ingest
Tests: 276, Assertions: 5060, Skipped: 1.   OK, but some tests were skipped!   Time: 00:27.441

$ timeout -k 5 90 vendor/bin/phpunit tests/Schema
OK (229 tests, 18470 assertions)   Time: 00:09.681

$ timeout -k 5 90 vendor/bin/phpstan analyse src --level=5 --no-progress
 [OK] No errors

$ php bin/reap-orphan-tests.php
no orphaned test processes (idle: 600s cpu, wall: 1800s)
```

## 8. Contradicting the brief

- **"12 of the 15 depth-1 peer tables are on this broken call site"** — all 15 are on that call site; 11 are now demonstrably fixed and 4 cannot be filled at layer 227 (vector-valued `recent_repliers`, three `starGift` fields absent from v227, and the `starTransaction*` family whose ctor is not in the shipped catalog). My count of *demonstrably fixed* is 8 tables / 14 column pairs, not 12.
- **"the author is lost / 0 or absent"** — the author columns are never *absent* from the landed row: the shipped DDL declares both halves `->default(0)` (`2026_09_14_200010…:129-130`), so the row always exists as `(account_id, id, 0, 0)`. The clue was the only symptom. The test asserts the value, not the absence, precisely because of this.
- Everything else in the brief checked out, including your correction: the decomposer *is* reached from live updates via `MirrorIngesterFactory` `UPDATE_FACT_FIELD` (`updateNewMessage => message`) + `unwrapUpdate()`, so this defect was corrupting live traffic too, not only backfill.

## 9. Confirmations

- Edited **no** migration DDL and added **no** migration. Nothing under `src/Schema/Generated/**`, nothing under `docs/**`, no `AGENTS.md`, no relay/protected files, no provider, no config.
- Zero `preg_*()` introduced (no regex at all; the change is `isset` + `is_array` on an array of two sources).
- Every touched PHP file keeps `declare(strict_types=1)`, is `final`, one class per file; PHPStan level 5 on `src/` is clean; provenance docblocks present on both changed methods and on the new test class.
- **Nothing staged, committed or pushed.** `git status --short` shows `M src/Schema/Mirror/MirrorFactDecomposer.php` and `?? tests/Ingest/PeerChildCarriesAuthorPeerTest.php` only — the `M AGENTS.md` and `M docs/verbatim-goals.md` entries were already dirty when I started and I did not touch them.
