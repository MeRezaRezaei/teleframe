You are a TASK REVIEWER for Task 2.2 of the NF5 mirror-correctness plan in /home/me/Documents/projects/teleframe. Give TWO verdicts: SPEC COMPLIANCE and TASK QUALITY. This is the largest and highest-blast-radius task in the plan, so read carefully and verify claims against the code rather than the report.

Your three inputs, all files:
1. The requirements (task brief): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-brief.md
2. The implementer's report — read the WHOLE file including the earlier dead lane's sections, then the "Takeover" section at the end: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md
3. The review package (1 commit, stat, full diff — 279 KB): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-b768b050..234b1c8b.diff

## What the task was

`tf_messages` and its ~36 child tables were keyed `(account_id, id)`. Telegram numbers messages PER CHAT — 136 of this account's dialogs contain a message numbered 1 — so a multi-peer crawl silently overwrote 80.98% of history with no clue. The deliverable was to make an already-present, already-RED gate GREEN: `tests/Store/MessagePeerScopedPrimaryKeyTest.php` (I verified it now reads OK, 7 tests / 156 assertions; it started at Tests:7 Assertions:12 Errors:1 Failures:2).

The phases were load-bearing: Phase A add the peer column to the children BEFORE widening the parent (a widened parent with unwidened children produces children whose `id` resolves to no parent row — worse than the uniform original state); Phase B align the write key and the search index (a table whose write key and primary key disagree is a defect even when each looks correct alone); Phase C the other table groups.

## SETTLED — verify but do not re-litigate

The controller relayed that the scope should be `peer_id` only, because a Task 2.1 reviewer read `message.peer_id` as a bare `long`. **That was wrong.** I verified against `src/Schema/schema/sources/api_full.tl` myself: line 121 declares `message#7600b9d3 ... peer_id:Peer`, and lines 73-75 declare `Peer` as a 3-way union (`peerUser#59511722`/`peerChat#36c6019a`/`peerChannel#a2a5371e`). The field is NAMED `peer_id` but its TYPE is `Peer`, and the inner constructor name is the discriminator. So `"scoped_by": ["peer_type","peer_id"]` is correct and `peer_type` is derivable. Confirm the code matches that and that `peer_type` is genuinely populated from the inner ctor on a real payload.

## Constraints that bind this task

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Core/**` and `src/Teleframe/**` are strictly zero-regex. This commit touches `src/Teleframe/**` (UpdateIngestor, SafeDelete, MessageSearchIndexer, Mirror/Models/*), so that tree must stay regex-free. Check every changed file under `src/Teleframe/` and `src/Teleframe/Mirror/`.
- **Never weaken an assertion; never fix a test to match the code.** Where a test encoded a defect, correct the FIXTURE and keep/raise the assertion strength. The prior lane correctly found the gate's expected array was written in magnitude order (-500, -100123, -100999) which no ascending sort produces, and corrected the fixture while keeping all three expectations — verify that correction was not a quiet weakening.
- **`ShippedStoreSchema` leaves SQLite's `PRAGMA foreign_keys` OFF.** Any test depending on FK enforcement or on a NOT-NULL-without-default column MUST assert the pragma is on. This exact gap let three real defects ship green. Check the new tests.
- **A comment carrying a wrong measurement is a defect**, not style. This project has paid repeatedly for exactly that. Spot-check the numbers in the new comments/docblocks against the code.
- **Dial ratchet:** two pins guard the curated-migration count — `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Both are 34 with 34 migration files on disk, because existing migrations were EDITED IN PLACE rather than a new one added. Verify that is what happened, and that no pin was deleted or loosened.
- Never print a session value, `access_hash`, or DB password.
- The new trait `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php` is untracked-then-committed; check it is namespaced correctly and does not widen an attack surface or swallow errors.

## The implementer declared these OUTSTANDING — adjudicate each hard

It reports the messages group done (from the residue), the `position` widening done, admin_log done (absence recorded + newly pinned), and these NOT done:
1. `tf_dialog_filters_{pinned,include,exclude}_peers` — "derivable, needs resolver change + a purge"
2. `tf_bot_infos` + children — "derivable via flagged `user_id`"
3. `tf_todo_lists` / `tf_forum_topics` — "scope absent from the type; widening would write 0/0"

For each: is the stated reason SOUND and correctly evidenced? In particular, "scope absent from the type" is the same reasoning that unfixes `tf_admin_log_events` in the plan — verify it against the actual TL rather than accepting it. And a group left un-widened is a live silent-overwrite defect, so judge whether leaving it is right, and whether it is at least MEASURED and PINNED rather than merely noted. Note the plan's own guidance that `tf_admin_log_events` must stay out of `MirrorResultPolicy::DEFAULT_METHODS` with the reason recorded — check that was honoured.

## Also assess

The implementer corrected its own first draft on Phase C: it measured that re-keying the dialog-filter peer sets is necessary but NOT sufficient, because a peer key stops the duplicate but not the stale row (`updateOrInsert` never deletes), and that the brief's own Step 3 case ("two rows survive a reordering") PASSES a slot key and is therefore too weak to distinguish them. Verify both claims and that the replacement test actually distinguishes a slot key from a peer key.

Also: is the new `MessagePeerHalfIsDerivedFromTheWireTest` a real gate — does it drive a wire-shaped payload and assert peer VALUES, and would it fail if the derivation broke? And does anything still key a message-family row on `(account_id, id)`?

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT fix anything.

If a requirement lives in unchanged code or spans tasks and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it.

OUTPUT FORMAT:
SPEC: ✅ or ❌, per-requirement list (met / missing / extra / outstanding).
QUALITY: Approved or Changes Requested, findings each labelled Critical / Important / Minor with file:line and a concrete fix.
Be concise and specific. No praise padding.

I'll start by reading the three input files.

Verified everything against the code. Here are the two verdicts.

---

# SPEC: ❌ (deliverable met; 1 Critical correctness defect inside the delivered phases, 4 groups of Phase C outstanding)

**Per-requirement**

| # | Requirement | Verdict |
|---|---|---|
| 1 | Gate `MessagePeerScopedPrimaryKeyTest` GREEN | **met** — verified `7 tests / 156 assertions`; full suite `4002 / 44075, 16 skipped, exit 0`; phpstan `No errors` (was 77); `tests/Pg` `11/146`; `scan-credentials` exit 0; `standalone-smoke` pass |
| 2 | Phase A — child columns before parent widening, atomic | **met** — 36 `primary()` decls in `200010`, every one peer-scoped; no `tf_messages*` table anywhere still keyed `(account_id,id)` (verified by enumeration of all 135 surviving `account_id,id` PKs — all users/chats/channels/docs/photos/web_pages/sticker_sets/stars_*/gifts/inline_results, none message-family). `message_peer_*` prefix on `tf_messages_media` is correctly documented and used consistently in DDL + FK |
| 3 | NOT NULL, no `->default(0)` on the new peer columns | **met** — all new columns are bare NOT NULL; the only `->default(0)` peer pair in these migrations is `tf_messages_media`'s pre-existing *payload-own* columns |
| 4 | Phase B — `UpdateIngestor` write key = real PK | **met** — `UpdateIngestor.php:397-403` four-column `updateOrInsert`; re-read at `:437-440` also peer-scoped |
| 5 | Phase B — search index key aligned | **met but defective** — `MessageSearchIndexer::index/forget/forgetMany` peer-scoped; `MirrorFactWriter.php:833-842` passes peer. **See QUALITY C3** (the DDL's supporting index was deleted while the comment says it was kept) |
| 6 | `position` TinyInt → Integer at all sites | **met** — `MirrorTableResolver.php:442, 450, 519` |
| 7 | Step 3 new `MirrorScopedKeyCorrectnessTest` | **met** — `11/82`. The replacement case **does** distinguish slot from peer key: `[-1002,-1002]` vs `[-1002,-1001]`, plus `assertCount(count(array_unique(...)))` and `assertNotSame`. I re-derived the `[A]→[A,B]→[B]` trace by hand: slot key overwrites pos 0 and leaves pos 1 ⇒ B twice, A gone. The report's claim that the brief's reorder case passes a slot key is **correct** |
| 8 | Admin-log left out of `DEFAULT_METHODS`, reason recorded | **met and hardened** — `MirrorResultPolicy.php:78-101` docblock + `test_the_admin_log_method_is_not_admitted` (with a positive control on `messages.getDialogs`) |
| 9 | Dial ratchet 34/34, no pin deleted or loosened | **met** — `MySqlDialPortabilityTest.php:134` and `ShipDialGoldenTest.php:135` untouched by this commit; 34 files on disk |
| 10 | Zero-regex in `src/Teleframe/**` | **met** — no `preg_*` in any changed `src/Teleframe` file (one comment mention only) |
| 11 | Pragma asserted where FK / NOT-NULL is depended on | **met** — `RelationIntegrityTest.php:96` sets it; `MirrorFactWriterParentFirstOrderingTest.php:338,439` set and `:449` asserts it. No new test depends on FK enforcement without it |
| 12 | Trait namespaced, no widened surface, no swallowed errors | **met** — `ResolvesMessagePeerScope.php:5` correct FQCN, two `private` methods, no try/catch |
| 13 | Phase C group 1 `tf_dialog_filters_*_peers` | **outstanding, correctly** — TL verified: `dialogFilter#aa472651` carries all three `Vector<InputPeer>`. Deferred reason sound; **measured and pinned** by two arms that go red on the fix |
| 14 | Phase C group 2 `tf_todo_lists` + children | **outstanding, sound** — `todoList#49b92a26` verified: `flags:# … title:TextWithEntities list:Vector<TodoItem>`, no id/peer/chat. Pinned by a TL-reading arm |
| 15 | Phase C group 4 `tf_admin_log_events` | **met** (deferral honoured + now pinned) |
| 16 | Phase C group 5 `tf_bot_infos` + children | **outstanding — weakest deferral.** `botInfo#4d8a0299` verified: no `id`, `user_id:flags.0?long` present. "Derivable" is not a reason to defer; the plan's own priority-5 row said the identity already exists. Pinned by `test_bot_info_carries_a_flagged_user_id_and_no_id`, so not merely noted |
| 17 | Phase C group 6 `tf_forum_topics` | **outstanding, sound** — `forumTopic#fcdad815` verified (`id:int` + `peer:Peer` = author). The implementer's TL correction is **verified correct**: `api_full.tl:2660` is `messages.getForumTopics#3ba47bff … peer:InputPeer`, not `channels.getForumTopics`/`channel:InputChannel` as the brief said |

**SETTLED question — confirmed.** `api_full.tl:121` declares `message#7600b9d3 … peer_id:Peer`; `:73-75` declare the 3-way union. `"scoped_by": ["peer_type","peer_id"]` is correct and `peer_type` is genuinely derived: `PeerShapeTool.php:57-59` maps the inner `_` ctor to 1/2/3, and the 3 data-provider arms assert exact values per constructor. **The code matches the ruling.** (Citations say `:124`/`:125` — wrong by 3; see Q5.)

**Is `MessagePeerHalfIsDerivedFromTheWireTest` a real gate?** Yes. Wire-shaped `message` and `messageService` payloads → `UpdateIngestor::ingest()` → shipped migration dir → exact `(peer_type, peer_id)` values asserted including sign. A hard-coded `peer_type` fails 2 of 3 arms; an abs()-ing writer fails the sign; it found the `?? null` defect on first run. Gap: it asserts no child row, and `IngestTestCase` leaves FKs off, so it would not catch a child landing at a different peer than its parent.

---

# QUALITY: Changes Requested

### Critical

**C1 — `src/Teleframe/Ingest/SafeDelete.php:190-194`: `tf_messages_media` is deleted twice, the first time on the wrong columns.**
It is in `MESSAGE_CHILD_TABLES` (`:75`), so line 191 applies the *message's* peer to the media table's **own payload-peer** columns (`peer_type`/`peer_id`, which are `->default(0)` and belong to a peer inside the MessageMedia union), then line 194 deletes it again correctly on `message_peer_*`. A peer-scoped delete of message 5 in dialog X therefore also deletes the media rows of message 5 in **every other dialog** whose media payload happens to carry that peer — precisely the cross-dialog damage the comment at `:141-155` says it prevents, and the comment at `:187-189` ("the child tables are keyed by the SAME peer-scoped key as the parents") is false for this one table.
**Fix:** delete `'tf_messages_media'` from `MESSAGE_CHILD_TABLES` (line 194 already covers it), or `continue` past it in the loop.

**C2 — `src/Teleframe/Mirror/Models/TfMessageMedia.php:81-84`: `message()` joins on the wrong peer columns, and a test pins the wrong answer.**
It calls `pinPeerScopeBelongsTo()`, which pins `peer_type`/`peer_id` — on this table those are the media's payload peer, not the enclosing message's scope. The FK declares `message_peer_type`/`message_peer_id` (`2026_09_14_299999:81-85`), and `TfMessage::media()` correctly uses the prefixed pair. So `$media->message` resolves to nothing for any real media row (payload peer defaults to 0). Worse, `tests/Mirror/RelationIntegrityTest.php:216-220` asserts `pinnedLegs === ['peer_type','peer_id']` for **both** `TfMessageMedia` and `TfMessageEntity` — green-lighting the defect — while its own comment at `:227-231` states the media legs are the prefixed pair. No test resolves `$media->message` against a real row.
**Fix:** give the media model a `pinMessagePeerScopeBelongsTo()` (or inline `message_peer_*` wheres) and make the test's expected legs per-child (`TfMessageMedia => ['message_peer_type','message_peer_id']`, `TfMessageEntity => ['peer_type','peer_id']`) instead of one constant. Add a test that actually resolves `$media->message` on a seeded row.

**C3 — `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:126-130`: the comment describes an index that no longer exists.**
The diff deleted `$table->index(['account_id','id'], 'tf_message_search_message_idx')` and never re-added it; only `$table->primary(...)` at `:123` remains (verified: zero occurrences of the index name repo-wide). The comment nonetheless says "this second index is load-bearing and is kept" and "it is WIDENED rather than left narrow". Consequence beyond the false comment: `index()`/`forget()` delete on `WHERE account_id AND peer_type AND peer_id AND id` with no supporting index — a full scan of the largest derived table on every message write and every delete.
**Fix:** re-add `$table->index(['account_id','peer_type','peer_id','id'], 'tf_message_search_message_idx');` after the comment.

### Important

**I1 — `src/Schema/Mirror/MirrorTableResolver.php:405-406` carries a wrong measurement.** "`MirrorFactWriter` classifies 1264 as a VALUE fault and turns it into a `valueClue`" is **false**: `MirrorFactWriter.php:284` is `VALUE_NOT_STORABLE_MYSQL_CODES = [1265, 1364, 1366, 1406]`, and `:472` is `else { throw $e; }`. A strict-mode `position` overflow re-**raises**; the whole "the message row places, its 128th entity does not, symptom is one ledger line" narrative is wrong. Fix the sentence (or add 1264 to the constant as a separate, deliberate change).

**I2 — three stacked docblocks introduced by this commit, each orphaning the block above** — the exact defect the implementer's own §2d fixed in `RelationIntegrityTest`:
- `src/Schema/Mirror/MirrorTableResolver.php:413-421` — the entire "WHY `position` IS INTEGER AND NOT TINYINT" rationale is orphaned; `resolveVectorFromType()` keeps only the docblock below it.
- `tests/Schema/MirrorScopedKeyCorrectnessTest.php:213-214` — orphaned block carrying a stale `@return array{0: list<string>}` from a deleted data provider.
- `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:407-414` — orphaned FIXTURE CORRECTION block; `mirrorTheMessage()` keeps only the peer docblock.
**Fix:** merge each pair into one block.

**I3 — stale key-shape comments the commit did not update** (same class as I1):
- `src/Teleframe/Mirror/Models/TfMessageSearch.php:13-14` ("joins … by `(account_id, id)`"), `:16` ("upserts `(account_id, token, id)`"), `:23-26` ("KEY: the DDL primary key is COMPOSITE `(account_id, token, id)` … with a secondary `(account_id, id)` index for the `forget()` path (`:94`)") — PK is now `(account_id, token, peer_type, peer_id, id)` and there is no secondary index.
- `src/Teleframe/Ingest/MessageSearchIndexer.php:42` — "tf_message_search is `(account_id, id, token)` rows".
- `src/Teleframe/Ingest/UpdateIngestor.php:646-647` — the purge "is scoped to `tf_messages*` and `tf_message_search`, keyed `(account_id, id)`".

**I4 — report accuracy.** §7 claims to enumerate "every deviation" but omits the **assertion inversion** in `tests/Ingest/MirrorIngesterSeamTest.php:209-232`: it previously asserted the row **stores** at 0/0 and now asserts it does **not** store. The inversion is defensible and in the loud direction (it follows from `peerFlagColumns()` now flagging `peer_id`, so an unresolvable `inputPeerUser` emits a clue instead of inventing a peer), but it changes an existing assertion's meaning and belongs in the list.

### Minor

- **M1** — TL citation off by three. `api_full.tl:121` = `message#7600b9d3`, `:122` = `messageService#7a800e0a` (`:73-75` for `Peer` is correct). Wrong at `tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php:36`, `tests/Schema/MirrorScopedKeyCorrectnessTest.php:82`, and report §3/§6. The `MirrorScopedKeyDeclarationTest` TL reader matches by **name**, so the gate itself is unaffected — only the citation.
- **M2** — `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:507` still `updateOrInsert`s on `['account_id','id']` while every table it seeds is keyed `(account_id, peer_type, peer_id, id, …)`. Harmless with one peer per fixture, but it is the write-key/PK mismatch Phase B exists to kill; a second seeded peer would silently update the wrong row.
- **M3** — `src/Schema/Mirror/MirrorTableResolver.php:~880` cites `TL_telegram_v227.tl:73-75`, a path that does not exist in this repo. The implementer flags that exact hazard in §8 (`SchemaArtifacts.php:34`) and then cites the missing file three hundred lines later.
- **M4** — `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php:7` imports `Illuminate\Database\Eloquent\Model`, never used.
- **M5** — `tests/Schema/MirrorScopedKeyCorrectnessTest.php:52,120` cite "3,983 tests"; the suite is 4,002.
- **M6** — `MessageSearchIndexer::index()/forget()` default `$peerType`/`$peerId` to 0 while the columns are NOT NULL with no default. The docblock discloses it and every in-repo caller passes the pair, so acceptable — but a third-party caller silently writes a 0/0 row against no message, which is the corruption this task exists to end.

### Verdict on the three outstanding groups

All three deferrals are **sound and evidenced** against the actual TL, and none is merely *noted* — every one has a TL-reading arm that goes red if the type changes, and group 1 additionally has two DDL-reading arms. The implementer's own correction of the brief (`messages.getForumTopics#3ba47bff peer:InputPeer`) is verified correct. The one I would push back on is **group 5 (`tf_bot_infos`)**: "derivable" is not a blocker, the flagged `user_id` caveat is solvable, and it is the one group with real derivable value left on the table. It is not blocking for this task.

⚠️ **Cannot verify from diff:** the `80.98%` overwrite figure and the "136 dialogs hold a message numbered 1" measurement have no artifact in the tree — they are inherited from the brief and repeated verbatim into new docblocks (`ResolvesMessagePeerScope.php:18-20`, `TfMessage.php:36-38`, `UpdateIngestor.php:398-404`). I also did not verify the ~36-child breadth per-table against the TL constructor for each; I verified it structurally (no `tf_messages*` PK lacks the peer halves).
