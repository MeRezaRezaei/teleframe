You are a SCOPED RE-REVIEWER for FIX ROUND 1/5 on Task 2.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. Verdict each finding ADDRESSED or NOT ADDRESSED, and flag NEW breakage introduced by THIS fix diff only. Do not wander into untouched code and do not re-litigate anything already closed.

Your three inputs:
1. Brief: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-brief.md
2. Implementer report — the "Round 1 fix" / takeover sections near the end: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md
3. The fix diff ONLY (2 commits, 234b1c8b..e8ed1875): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-234b1c8b..e8ed1875.diff

## Findings that were open

**C1** `SafeDelete.php` — `tf_messages_media` was in `MESSAGE_CHILD_TABLES`, so the peer-scoped delete applied the MESSAGE's peer to the media table's OWN payload-peer columns (defaulting to 0), deleting it a second time correctly on `message_peer_*`. Net effect: deleting message 5 in dialog X also deleted message 5's media in every OTHER dialog whose media payload carried that peer — the exact cross-dialog damage the file's own comment claimed to prevent. Required: remove it from the list (or skip it), correct the false comment, and add a test seeding message 5 in dialog X and in dialog Y where Y's media payload carries X's peer, asserting Y's media SURVIVES the delete from X.

**C2** `TfMessageMedia::message()` called `pinPeerScopeBelongsTo()`, pinning the media's own payload peer instead of the `message_peer_*` columns the FK declares, so the relation resolved to nothing for any real row. Worse, `RelationIntegrityTest` asserted the same wrong legs for media AND entity, green-lighting it, while its own comment said media's legs were the prefixed pair. Required: fix the model's legs, make the test's expected legs PER-CHILD, and add a test that actually RESOLVES `$media->message` on a seeded row.

**C3** `2026_09_29_000300_create_tf_message_search_table.php` — the index `tf_message_search_message_idx` had been DELETED while the comment still claimed it was "load-bearing and is kept" and "WIDENED rather than left narrow", leaving `index()`/`forget()` to full-scan the largest derived table on every message write and every delete. Required: re-add it as `['account_id','peer_type','peer_id','id']`.

**I1** `MirrorTableResolver.php:405-406` carried a false measurement: it claimed `MirrorFactWriter` classifies MySQL 1264 as a VALUE fault turned into a `valueClue`, but the constant is `[1265, 1364, 1366, 1406]` and `:472` re-raises, so a strict-mode `position` overflow RAISES. Required: fix the sentence, and NOT add 1264 to the constant.

**I2** three stacked/orphaned docblocks introduced by the prior commit: `MirrorTableResolver.php:413-421` (the whole "WHY position IS INTEGER" rationale orphaned), `MirrorScopedKeyCorrectnessTest.php:213-214` (stale `@return` from a deleted provider), `DeleteUpdateRemovesTheMessageTest.php:407-414` (orphaned FIXTURE CORRECTION block). Required: merge each pair.

**I3** stale key-shape comments: `TfMessageSearch.php:13-14,16,23-26`; `MessageSearchIndexer.php:42`; `UpdateIngestor.php:646-647`.

**I4** the report's deviation list omitted an ASSERTION INVERSION in `MirrorIngesterSeamTest.php:209-232` (previously asserted the row STORES at 0/0, now asserts it does NOT).

**M1** TL citation off by three: `api_full.tl:121` is `message#7600b9d3`, `:122` is `messageService#7a800e0a`. **M2** `DeleteUpdateRemovesTheMessageTest.php:507` still upserted on `['account_id','id']` while every seeded table is keyed `(account_id, peer_type, peer_id, id, …)`. **M3** `MirrorTableResolver.php:~880` cited `TL_telegram_v227.tl`, a path absent from this repo. **M4** unused `Model` import in `ResolvesMessagePeerScope.php:7`. **M5** `MirrorScopedKeyCorrectnessTest.php:52,120` cited "3,983 tests"; the suite is 4,002.

## What I need you to check hardest

1. **A TEST BUG WAS FIXED BY THE CONTROLLER, NOT BY AN AGENT.** The expectation in `RelationIntegrityTest` was built as `['peer_type' => $child->{$source}, 'peer_id' => $child->{$source.'_id'}]` where `$source` was a single prefix (`'message_peer_type'`), so `$source.'_id'` produced the NON-EXISTENT attribute `message_peer_type_id` and the expectation was `null`. It was changed to a two-leg map read as `$child->{$source[0]}` / `$child->{$source[1]}`. **Verify this made the assertion STRONGER, not weaker** — the fixture deliberately sets the two peer pairs to DIFFERENT values (`peer_type/peer_id => 9/8888` vs `message_peer_type/message_peer_id => 3/-1001234567890`) precisely so that reading the wrong one produces a wrong VALUE. Confirm the test would still fail if `TfMessageMedia::message()` reverted to the payload-peer legs.
2. **C1's cross-dialog-survival test must exist and be a real gate.** Prove it goes RED if `tf_messages_media` is put back into `MESSAGE_CHILD_TABLES`.
3. **C2's relation-resolution test must exist** and must resolve `$media->message` against a real seeded row, not merely inspect the relation object's where-clauses (inspecting the wheres is what let C2 through).
4. **C3's index must actually be in the DDL**, correctly ordered after the primary key, with the comment now true. A comment that still describes a missing index is the failure class this project keeps paying for.
5. **A full-suite run showed ONE failure**: `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:148` — "2.0225369930267334 is less than 2.0", a wall-clock bound. It passes standalone (I ran it twice) and `git diff --name-only 234b1c8b..HEAD | grep src/Core` returns NONE. Adjudicate: is it genuinely unrelated to this diff, or is there any path by which widening these keys could affect socket read timing? If you think it is related, say so and say what to do.
6. Constraints: zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/` — `src/Teleframe/**` is strictly zero-regex and this diff touches it. No weakened assertions. No credential/session/`access_hash`/DB password. Dial pins still 34 with 34 migration files (an existing migration was edited, none added).

## PARKED — do not re-raise
`MessageSearchIndexer::index()/forget()` defaulting `$peerType`/`$peerId` to 0 against NOT NULL columns: disclosed in the docblock, every in-repo caller passes the pair, and tightening a public default is a signature decision beyond this task's mandate. Also parked: the `80.98%` / "136 dialogs" figures have no in-tree artifact — they came from the brief; leave the attribution alone.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT edit anything.

If something lives in unchanged code and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it.

OUTPUT FORMAT:
A table: finding | ADDRESSED / NOT ADDRESSED / PARTIAL | evidence with file:line.
Then NEW BREAKAGE IN THIS FIX DIFF: each labelled Critical / Important / Minor, or "none".
Then your adjudication of points 1-6 above.
Be concise and specific. No praise padding.

I'll start by reading the three inputs and the diff.

I have everything I need.

## Verdicts

| Finding | Verdict | Evidence |
|---|---|---|
| **C1** `tf_messages_media` double-delete on wrong columns | **PARTIAL** | `SafeDelete.php:76` removed from `MESSAGE_CHILD_TABLES`; false comment corrected (`:60-71`, `:203-212`); explicit prefixed delete at `:214`. **But the required test does not exist.** `git diff 234b1c8b..e8ed1875 -- tests/ \| grep '^+.*function test'` returns exactly ONE method — `RelationIntegrityTest::test_the_media_relation_resolves_to_its_seeded_message`. `DeleteUpdateRemovesTheMessageTest` and `SafeDeleteTest` gained **no** test. |
| **C2** media relation pinned payload peer | **ADDRESSED** | `TfMessageMedia.php:113` → `pinMessagePeerScopeBelongsTo()`; new method `ResolvesMessagePeerScope.php:172-176` pins `tf_messages.peer_type/peer_id` from `$this->message_peer_*`. Test made per-child (`RelationIntegrityTest.php:124-127` `BELONGS_TO_PEER_SOURCE`). Relation-resolution test added `:339-411` against real seeded rows. |
| **C3** deleted `tf_message_search_message_idx` | **ADDRESSED** | `2026_09_29_000300_...php:142` `$table->index(['account_id','peer_type','peer_id','id'], 'tf_message_search_message_idx')`, after `->primary()` at `:123`. Comment now describes an object that exists. |
| **I1** false 1264 `valueClue` measurement | **ADDRESSED** | `MirrorTableResolver.php:411-437`. Correct: constant is `[1265,1364,1366,1406]` (`MirrorFactWriter.php:284`), `throw $e` at `:470`, 1264 not added. |
| **I2** three stacked/orphaned docblocks | **ADDRESSED** | `MirrorTableResolver.php:391-441` now one `/**`…`*/` (verified: exactly one `/**` and one `*/` in 380–445). `MirrorScopedKeyCorrectnessTest.php:208-217` merged, stale `@return` gone. `DeleteUpdateRemovesTheMessageTest.php:401-419` merged. |
| **I3** stale key-shape comments | **PARTIAL** | `TfMessageSearch.php:13-26`, `MessageSearchIndexer.php:42`, `UpdateIngestor.php:646-650` all corrected. **But two stale shapes survive in files this diff edited**: `TfMessageSearch.php:65` still says "address rows by (account_id, token, id)" and `SafeDelete.php:49` still says "keyed (account_id, token, id)" — the PK is `(account_id, token, peer_type, peer_id, id)`. |
| **I4** report omitted the `MirrorIngesterSeamTest` assertion inversion | **NOT ADDRESSED** | `grep -n "MirrorIngesterSeamTest\|assertion inversion" task-2.2-report.md` → no match. The report's §7 deviation list (lines 256-281) is unchanged and does not mention it. The inversion is real and live at `tests/Ingest/MirrorIngesterSeamTest.php:202-232`. |
| **M1** TL citation off by three | **ADDRESSED** | `MessagePeerHalfIsDerivedFromTheWireTest.php:29-30` now `:121`/`:122`; verified `api_full.tl:121` = `message#7600b9d3`, `:122` = `messageService#7a800e0a`. `MirrorScopedKeyCorrectnessTest.php:84` also corrected. No `:124` citation remains in `src/` or `tests/`. |
| **M2** `DeleteUpdateRemovesTheMessageTest.php:507` upsert on `(account_id,id)` | **ADDRESSED** | `:515-527` builds `$where` from the real peer-scoped columns incl. the `message_*` prefix. |
| **M3** `TL_telegram_v227.tl` path | **ADDRESSED** | `MirrorTableResolver.php:867` now cites `src/Schema/schema/sources/api_full.tl:73-75`; verified those three lines are `peerUser`/`peerChat`/`peerChannel`. Zero `TL_telegram_v227.tl` left in that file. |
| **M4** unused `Model` import | **ADDRESSED** | `ResolvesMessagePeerScope.php` — import removed; remaining `Model` occurrences are prose inside the docblock (`:77`,`:79`,`:82`), not code. phpstan clean. |
| **M5** "3,983 tests" | **ADDRESSED** | Both sites reworded to "the whole suite" / "every test in the suite" (`MirrorScopedKeyCorrectnessTest.php:45`, `:120`). No `3,983`/`3983` remains in any touched file. |

## NEW BREAKAGE IN THIS FIX DIFF

**Important — `RelationIntegrityTest.php:118-120` claims a guard that does not exist.**
> "`test_...` additionally asserts BOTH are real attributes of the child before they are read, so a misspelling fails loudly instead of quietly becoming `null`."

`grep -c "assertArrayHasKey\|getAttributes()\|hasAttribute"` over the file = **0**. There is no such assertion. This is the exact defect the finding was about — a docblock asserting a protection the code does not have — reintroduced verbatim one commit after it was fixed. The `null`-quiet-failure hole the comment describes is still open: a misspelling in `BELONGS_TO_PEER_SOURCE` yields `$legs` expecting `null` and fails with a confusing message rather than "this attribute does not exist". **Fix:** either add the guard (`self::assertArrayHasKey($source[1], $child->getAttributes(), ...)`) or delete the sentence.

**Minor — dead assignment `RelationIntegrityTest.php:253`.** `[$typeAttr, $idAttr] = self::BELONGS_TO_PEER_SOURCE[$childClass];` — both variables are never read (`:277` re-reads the constant into `$source`). Verified: `typeAttr`/`idAttr` appear exactly once repo-wide. Harmless at runtime, but it is the fossil of the guard that was never written, which is why the false comment above reads as plausible.

**Minor — I3 residue (see table).** `TfMessageSearch.php:65` and `SafeDelete.php:49`.

No weakened assertions found. No credential/session material (`scan-credentials.php` exit 0). Zero regex in all eight touched `src/` files (the one `preg_split` hit in `MessageSearchIndexer.php:90` is pre-existing prose and not in the diff). Dial pins hold: `CURATED_DIAL_COUNT = 34`, 34 migration files, none added.

## Adjudication of points 1–6

**1 — Stronger, not weaker. Confirmed.** The fix replaced the concat `$source.'_id'` with an explicit two-leg map (`BELONGS_TO_PEER_SOURCE`, `:124-127`), and the fixture deliberately diverges the two pairs: `peer_type/peer_id => 9/8888` vs `message_peer_type/message_peer_id => 3/-1001234567890` (`:257-260`). I traced the revert: if `TfMessageMedia::message()` went back to `pinPeerScopeBelongsTo()`, `pinnedLegs()` would return `['peer_type' => 9, 'peer_id' => 8888]` against an expectation of `['peer_type' => 3, 'peer_id' => -1001234567890]` → **`assertSame` fails**. It is genuinely value-sensitive, not name-sensitive. The `shortLegs()` split preserves the original name assertion (`:279-283`) while the new `:284-297` adds the value assertion on top — strictly additive. Correctly diagnosed as a test bug, correctly fixed.

**2 — The C1 cross-dialog-survival test does NOT exist, and nothing else in the suite would catch the regression.** I searched exhaustively: no test anywhere seeds message5 in two dialogs where Y's media payload carries X's peer. Every `tf_messages_media` seed in the repo leaves the payload peer at 0 (`RelationIntegrityTest:363-370`, `:417-425`; `MessageMirrorTest:212-218`; `MirrorFactWriterParentFirstOrderingTest:534-540`). Nor would the existing delete tests catch it — `DeleteUpdateRemovesTheMessageTest` seeds one dialog per test, so the wrong-column delete and the right-column delete hit the same single row and are indistinguishable. **Concretely: putting `tf_messages_media` back into `MESSAGE_CHILD_TABLES` leaves the suite green.** This is the same "green test pinning nothing" failure class as C2. Note the fixture at `:506-514` even *claims* to make "the C1 cross-dialog survival test meaningful" — a test that was never written. Required: seed media for message 5 in dialog X and dialog Y with Y's `peer_type/peer_id` = X's peer, delete from X, assert Y's media survives.

**3 — C2's relation-resolution test exists and is a real gate.** `RelationIntegrityTest.php:339-411` inserts two real `tf_messages` rows and two real `tf_messages_media` rows, then resolves `$media->message` through Eloquent (`:373`) and asserts `peer_id === -1001234567890` plus the row's own text (`:384`). This is resolution against the database, not wheres inspection — the exact gap that let C2 through. It would go RED on revert (the old code pins `peer_type = 0`, and no message is stored at 0/0). The negative arm at `:404-411` also rules out a bare-`id` fallback. Good.

**4 — C3's index is real and correctly ordered.** `2026_09_29_000300:142`, four legs in the order the writers address them, declared after `->primary()` at `:123`. I read the whole comment block (`:108-142`) — every claim in it now describes an object the migration actually builds, including the honest note that the index was briefly deleted and why.

**5 — The `StreamSocketReadTimeoutTest` failure is unrelated. Unrelated, with no path.** The test asserts `elapsed < 2.0` on a forked child reading a socket pair (`StreamSocketReadTimeoutTest.php:147-152`), measured with `microtime(true)` taken before `pcntl_fork` (`:362`). It is a pure wall-clock bound under full-suite load — observed 2.0225s is 1.1% over a 2.0s budget, which is a scheduler artifact, not a behavioural signal. I confirmed no `src/Core` path is touched by the diff, and there is no mechanism by which widening index keys changes socket read latency: nothing in this diff adds a syscall, a DNS lookup, or a connection. I ran it standalone twice-equivalent (7/7 OK, twice). Correctly deferred by the implementer. My only addition: this belongs on the list as its own task — a wall-clock assertion in a correctness suite is the wrong instrument, and it will flake again under any load, independent of this work.

**6 — Constraints hold, except the one new Important above.** No regex in the eight touched `src/` files. No assertion weakened — the `RelationIntegrityTest` change is purely additive over the original. `scan-credentials.php` exits 0 (2 receipted baseline exposures, pre-existing). 34/34 dial pins, no migration added. The one violation is the false docblock at `RelationIntegrityTest.php:118-120`, which claims a guard that does not exist.

**Bottom line:** ship-blocking = none. One Important (the false guard claim — same failure class as the finding being fixed) and C1's missing gate, which is the more serious of the two because the C1 code fix is currently unpinned and will silently regress.
