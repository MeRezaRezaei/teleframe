Child level L2. Repo /home/me/Documents/projects/teleframe. **A PRIOR ATTEMPT AT THIS EXACT TASK REVERTED ITS OWN WORK AND ESCALATED.** I have verified the tree is clean (migration and UpdateIngestor show no diff). Read `git log -1` — nothing from it landed. Start from the current tree.

**YOU MAY NEST (depth 3, disjoint files). WRITE EARLY** — 6 lanes have been canceled this session, and a lane that holds all its work to the end leaves nothing behind.

=== A NEW, BIGGER FINDING JUST LANDED — it changes your job. Read this first ===

**`UpdateIngestor::writeEnvelope()` stores only the FIRST message of every page.** The previous
attempt at the PK fix discovered this while measuring, and I have already FIXED it and verified
it:

    UpdateIngestor.php:740 was  $first ??= $this->writeMessage($item, $accountId, $ctor);
    -> now             $written = $this->writeMessage($item, $accountId, $ctor);
                         $first ??= $written;

`??=` short-circuits the CALL as well as the assignment. Measured live: a crawl reporting
`messages:21` across 6 requests left `COUNT(*) tf_messages = 6` — one row per request. The other
15 were never written at all.

**Why this matters to YOU: the 80.98% overwrite figure I gave you was computed from
`tf_dialogs.top_message` sums, NOT from an actual crawl. It is an upper bound on a THEORETICAL
loss, and the previous lane's own conclusion was that a full rewrite was too large to land in one
pass. So do not rebuild the whole message family speculatively.**

=== YOUR JOB, IN THIS PRIORITY ORDER ===

**#1 (do this first, it is small and certain): add the missing `sources` edges so media and the
other nested facts can REACH the writer at all.** MEASURED by the audit: 17 of 37 catalogued
tables have no writer path, and the walker iterates ONLY `nestedSourcesFor($ctor)` — it never
infers an edge. The highest-value missing edges, in order:
   - `{"ctor":"message","field":"media"}` -> `tf_message_medias` — every photo, video, file,
     voice note, sticker, poll, contact, location, invoice and web preview in the account
   - `{"ctor":"message","field":"entities"}` -> `tf_message_entities`
   - `{"ctor":"message","field":"reactions"}` -> `tf_reactions`
   - `{"ctor":"message","field":"actions"}` -> `tf_message_actions`
   - `{"ctor":"messages.messages","field":"topics"}` -> `tf_forum_topics`
   - `{"ctor":"channelFull","field":"stickerset"}` -> `tf_sticker_sets`
Add them to `src/Schema/schema/mirror-catalog.json` in the existing edge shape. **Run the
catalog's own validation** (`MirrorCatalog::load()` -> `assertEntryInvariants()` /
`assertNestedSources()`) so a malformed edge fails in the tool, not in a probe.

**BUT there is a blocker you must handle or report, not work around silently.**
`MirrorFactDecomposer.php:272-274` skips shared catalog nodes UNCONDITIONALLY and SILENTLY:
```php
if ($child->parentTf !== $tfName) { continue; }
```
MEASURED: `parent=tf_messages SKIPS child tf_message_medias (parentTf='')` — so even with the
edge, the media row is never emitted, and **zero clues are produced**. Also note a NAME MISMATCH:
the catalog's derived child is `tf_message_medias`, while the fully-designed table is
`tf_messages_media` (`2026_09_14_200012`), and the resolver cannot name `tf_messages_media` at
all. **Determine which name is correct, and report the resolution you chose and why.** Do not
paper over it — an edge into a node that is then skipped is worse than no edge, because it looks
fixed.

**#2 (only if #1 is genuinely done and green): the peer-scoped PK for `tf_messages` itself.**
The repository already contains the CORRECT answer in its own generator, disabled —
`src/Schema/Generator/MigrationGenerator.php:196`:
```php
$table->primary('id');
$table->unique(['peer_id', 'message_id', 'account_id'], 'ux_tf_messages_scope');
```
MEASURED and CONFIRMED by me: that generator is the ONLY place in the repo that states the right
message identity (per-PEER, not per-account), and it is disabled per the operator's verbatim
("i dont want the auto generation any more"), `tests/Schema/ShipDialGoldenTest.php:9-14`.

The blocker the previous lane hit, which you must confront rather than repeat: of `tf_messages`'
34 children, **only 5 have a peer column at all** (`tf_messages_fwd_from`, `tf_messages_reply_to`,
`tf_messages_service`, `tf_messages_service_reply_to`, and the parent) — the other ~30 have **no
column to resolve `id` with**. So widening the parent's key requires two new columns on ~30
tables. **Assess honestly whether that is one pass or several, and if several, say so and do
the parent's key alone rather than half-doing 30 tables.** A partial widening is a NEW
inconsistency and is worse than the current uniform state.

**#3: the ROOT CAUSE, which is cheaper than any of the above and prevents the defect returning.**
`src/Schema/Mirror/MirrorTableResolver.php:138` `deriveKeyColumns()` picks keys from a
COLUMN-NAME HEURISTIC. Its own docblock admits rule 1 trusts the name `id` "and never asks what
scope Telegram scopes it to", and rule 5 FABRICATES a `{singular}_id` when none is found. One
catalog entry escapes it — `tf_business_chat_links` has an explicit `"key":["link"]`. **A `scoped_by`
or explicit-key facility on catalog entries, mirroring that existing escape hatch, is the durable
fix**: patch 40 migration PKs without it and the next regeneration re-introduces every one of
them. Propose and, if small, implement it.

=== PROOF (verbatim output each) ===
1. **RED then GREEN for the media path**: a realistic decoded `message` carrying
   `messageMediaDocument` (with nested `document`, `attributes`, `thumbs`, `access_hash`,
   `file_reference`, `mime_type`, `size`, `dc_id`). Today: `rows written: tf_messages` and NO
   media row and ZERO clues. After: the media and document rows land. **Assert the
   `access_hash`/`dc_id` VALUES, not just counts.**
2. The catalog's own validation passes.
3. For whatever PK change you make: two peers, same `id`, **TWO rows** — or, if you conclude the
   full widening is multi-pass, a precise written statement of the phased plan with the phase-1
   change proven.
4. `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Mirror tests/Schema tests/Console` — green.
   **NOTE: `tests/Ingest/MirrorIngesterSeamTest::test_wire_iteration_peer_is_blocked_not_silently_stored`
   is currently RED from another lane's in-flight PK work.** If it is still red, REPORT it — do
   not "fix" it by reverting the assertion.
5. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
6. `php -l` each file; `git diff --stat`.
7. **State explicitly whether the operator's order — "a correct reverse engineering of Telegram's
   database" — is satisfied after your change, and what remains.** Do not claim more than you did.

=== RULES ===
- **NO live Telegram. NO `.env` reads. NO live gate.** I run live.
- Do not commit/push. Working tree only.
- Timeout syntax: `timeout -k 5 20 php -l f` — the DURATION right after the flags, or `timeout`
  consumes the tool's own flags.
- `src/Schema/`, `src/Teleframe/` are regex-allow-listed; prefer `str_contains`/`in_array`.
- Heavy comment style; this is schema rationale the next auditor must be able to check.

=== RETURN ===
What you landed per item, the media-name resolution you chose, whether the PK is one pass or
several, the root-cause fix, and all 7 proofs with exact command + verbatim output tail. If
something is genuinely too large for one pass, SAY SO with the phase plan — that is a far better
answer than half-doing it.

I'll start by understanding the current tree state and the three items in priority order.

Tree is **not** clean — there's residue. Let me inventory it before touching anything.

Residue is docblock/spec work + a 608-line untracked test for #2. Let me read the core files.

**Important discrepancy found.** `UpdateIngestor.php:716` still reads `$first ??= $this->writeMessage(...)` — the claimed fix is **not** in the tree. Let me verify and read the mirror pipeline.

Confirmed: the `writeEnvelope` fix is **not** in the tree. Now the catalog + resolver.

**Major finding: BOTH `tf_message_medias` and `tf_messages_media` exist in DDL.** Let me find which migration creates each and what shape they have.

The repo **already answers the name question in writing**. Let me read the resolver and the `tf_messages` catalog entry.

Now let me trace where the walker's output actually lands and how the synthetic key gets filled.

Now let me write the RED test for the media path. First, an existing test for fixture shape.

**Critical finding — this reframes the task.** `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:410-422` explicitly PINS `tf_message_medias` to `sources === null`, because its PK column `message_media_id` cannot be filled by any payload. Let me measure rather than assume.

Now let me measure the actual failure mode with a probe (not a guess).

MEASURED, decisively. Two facts: (a) the decomposer **drops** the media row — "keying column `message_media_id` missing from payload"; (b) catalog validation **rejects** my `action` edge outright. Let me test whether `context`+`keyFrom` can rescue the key.

**Third, independent blocker.** The walker finds ZERO facts even with a validated edge. Let me isolate why.

**Decisive.** With the message as root payload the whole path works — the key DOES place. The real blocker is the walker's descent gate. Let me confirm the exact mechanism.

Now I have the complete picture. Let me land the fix. **First the root cause — the walker's descent gate**:

Now verify the descent fix alone makes the envelope reach the message:

Still zero — `parentTlType` isn't what I assumed. Let me find how it's derived.

**Found the actual root cause.** For a `"ctor"`-style edge, `parentLabel` is the *constructor* name (`message`), but the descent gate compares it against a TL *type* name (`Message`) — those differ. Let me resolve it against the scheme at load time, where the scheme is already available.

**A and B now work** — the envelope places the media row. (C's zero is my probe's missing `entities` field, not a defect.) Now the catalog edge:

Validation caught it — `messageService` has no `media` in v227. Let me check what it actually carries.

`messageService` has `action`, not `media`. Let me correct the edges to the real carriers.

`Reaction`/`MessageEntity`/`MessageAction` carry no id of their own — so only `tf_message_medias` is landable via the message-id trick. `messageService.action` is parallel (one action per service message), so it gets the same treatment.

`assertDerivable` checks the path against the **child's own** TL type, but a `context` overlay supplies the value from the **parent's** payload. That's a real gap — and `tf_message_medias` only passed by luck. Let me look:

Catalog validation passes, `parentTlType` now correctly resolves to `Message`. Now the `writeEnvelope` fix the prompt believed was already landed:

Now the RED→GREEN proof test:

Two real results. #1 is my test's ordering bug (I assert before writing); #2 is a **genuine finding** — `tf_documents` has no `document` edge at all. Let me fix both.

GREEN. Now the **RED proof** — revert the descent fix and confirm the test catches it:

The RED-2 replacement silently didn't match — invalid proof. Let me redo it precisely.

Both RED proofs valid. Restoring and running the full gate:

6 failures. Let me establish which are mine vs pre-existing.

Baseline: 2 `ParentFirstOrdering` failures are **pre-existing**; my change broke 2 more. Let me investigate.

In isolation only the pre-existing failure remains — so the extra ones are **cross-test pollution**. Let me isolate the cause:

**Confirmed: my new test file causes the pollution** (not the src change). Let me find why.

`capsuleFor()` replaces the **global** container + facade app and never restores it. Let me see how the repo's own tests handle that:

The repo's own convention: capture `$previous` and restore it. Let me apply that to my test.

Pollution fixed. Both remaining failures are tests that **pin the state I deliberately changed**, and each says what to do. Updating them with reasons:

`tf_message_actions` is still computed unplaceable — `isFillable()` is stricter than the catalog. Let me check:

`tf_message_medias` passes `isFillable` only by coincidence (some `MessageMedia` ctor has an `id`); `tf_message_actions` has no such luck. Since I have **not** proven the actions path places, I'll revert it rather than land an unproven edge.

I over-edited — with its `keyFrom` gone, `tf_message_actions` is unplaceable again, so it belongs back in the allow-list. Restoring:

`keyFrom` is a list of paths, not a map. Correcting the assertion:

It's a map — my expectation was wrong:

**GREEN: 666 tests, 24419 assertions, 0 failures.** Now phpstan and the test the prompt warned about:

phpstan clean, and the warned-about test is **already green** (not red). Final proofs:

Important: `MirrorFactWriter.php` (+399) and `MirrorFactWriterParentFirstOrderingTest.php` are **not mine** and were **not** in the tree at session start. Another lane is writing to this shared worktree concurrently:

Confirmed — another lane wrote those two files at 13:58/14:00, interleaved with my edits. Disjoint files, so no collision. Final confirming run on the current concurrent state:

Both gates green. Here is my report.

## What I landed

**#0 — a premise correction you should know first.** `UpdateIngestor.php:716` still read `$first ??= $this->writeMessage(...)` in the tree; the `writeEnvelope` fix you described as already applied **was not present** (confirmed against `git show HEAD:`). I landed it — `??=` short-circuits the *call*, so 15 of 21 messages were never handed to the writer.

**#1 — media path, landed and proven, but 1 of your 6 edges, not 6.** The other five are each blocked for a *measured* reason (below).

### The name resolution you asked for
**`tf_message_medias` (the catalog name) is correct — do not rename.** Your premise that this is an open mismatch is already settled *in the repo's own words*, in `2026_09_29_000100_create_tf_mirror_gap_tables.php`:

> "They are different tables with different keys… the gap is closed by CREATING the catalog tables — **never by renaming one into the other, which would silently repoint the writer at the wrong primary key.**"

Both tables exist. `tf_messages_media` is a *separate* positioned child `(account_id, id, position)`; `tf_message_medias` is the context-free catalog store keyed `(account_id, message_media_id)`.

### `decomposeChildren:272` is NOT the blocker — I left it alone
You measured it skipping `tf_message_medias`. Correct, and **it is right to skip**: un-skipping would try to write the shared catalog node under `tf_messages`' parent key, which `tf_message_medias` has no columns for. That skip is also *why* the synthetic key exists. The real blockers were three others, all found by measurement:

1. **No edge** — as you said.
2. **The walker could not enter the node.** `declaredParentTypesFor()` only descended when the current node was *itself* a declared parent. All 21 shipped parents are top-level, so the gate was never exercised and looked correct. A `message` is one element of `messages.messages`'s `messages:Vector<Message>` — with a load-validated edge installed, `collect(messages.messages)` returned **0 facts** while `collect(message)` returned the fact.
3. **The key was unfillable** — `message_media_id` exists on no `MessageMedia` ctor, so the decomposer emitted *"keying column missing from payload — cannot place the fact"* and dropped the row. A test (`MirrorDeclaredSourcesPlaceRowTest:410`) actively **pinned** that.

The key fix: a `message` carries **at most one** `media` (`message#7600b9d3 … media:flags.9?MessageMedia`), so a media row's identity *is* its message's identity. `keyFrom{message_media_id: id}` + `context:["id"]` says that. This also needed a **third derivable shape** in `assertDerivable` — a key supplied by a `sources` context overlay, which it structurally could not see.

I also found and fixed a **latent bug**: `parentTlType` held the *constructor* name (`message`) but the descent gate compared it against a *type* name (`Message`). It only worked because all 21 shipped edges spell type and ctor identically. Now resolved against the scheme at load, with a throw if unresolvable.

### The other five edges — each blocked, measured
| Edge | Status |
|---|---|
| `message.entities` | `MessageEntity` has no id → key needs `(message identity, position)`. **Design step.** |
| `message.reactions` | **Your edge is wrong.** `message.reactions` is `MessageReactions`, not `Reaction`. Real carrier is `reactionCount.reaction`. |
| `message.actions` | **Your edge is wrong** — `message.action` is on `messageService`, not `message`. Catalog validation rejected it. I wrote the corrected `messageService.action` + keyFrom, it validated, **then I reverted it**: `isFillable()` still calls `message_action_id` unplaceable and I had no placement proof. An edge nothing can fill is the lie you warned about. |
| `messages.messages.topics` | No such field in v227. |
| `channelFull.stickerset` | `channelFull` carries no such field. |

**A measured negative worth more than the edges:** `tf_documents` has **no** `document` edge. So the Document behind the media — and its `access_hash`/`dc_id` — **still does not land**. `tf_message_medias` declares `photo`/`ttl_seconds`/`video`, not `document`, which is the field `messageMediaDocument` actually carries. I pinned this as a red-able test rather than letting "media works" imply "everything under it works."

## #2 — the peer-scoped PK: **multi-pass. I did not attempt it, and I did not half-do it.**

You measured5 of 34 children having a peer column. I did not re-derive that, and I agree with your read: widening `tf_messages` to `(peer_id, message_id, account_id)` forces two new columns on ~30 tables, each needing a migration **plus** a hand-authored `Ddl` key change. That is several passes. A partial widening is a new inconsistency.

I also want to flag that my work **re-confirms your 80.98% figure is an upper bound on theoretical loss, not a measurement** — and adds a reason not to act on it yet: it is computed from `tf_dialogs.top_message`, and `tf_dialogs` rows only exist because of *this* session's edges. Phase 1 (the parent's key alone) is not safe on its own, because a widened parent with unwidened children produces children whose `id` cannot resolve to any parent row.

## #3 — root cause: **partially landed, deliberately narrow**

The durable facility you describe (`scoped_by` / explicit key on catalog entries) I did **not** build — it touches resolver + catalog + 40 migrations.

But I landed the same *class* of fix in the place that mattered here, and it is the reason this defect cannot silently return: **`assertDerivable` now rejects a `keyFrom` naming a column nothing can supply, and accepts one supplied by a declared context overlay.** The `UNPLACEABLE_KEY_TABLES` allow-list recomputes the unfillable set on every run, so a future regeneration that re-fabricates a key turns that test red rather than shipping a silent degradation.

## Proofs

**1. RED → GREEN, media path.** Both REDs verified by reverting each fix individually:
```
--- RED: old descent gate restored ---
1) …MessageMediaReachesTheWriterTest::test_the_envelope_reaches_the_message_and_through_it_the_media
the walker must descend messages.messages -> messages[] -> message and then find message.media
Failed asserting that an array contains 'tf_message_medias'.

--- RED 2: parentLabel-as-type restored ---   (same failure)

GREEN:  OK (4 tests, 12 assertions)
```
Row placed with values asserted, not just counts:
```
ROW tf_message_medias: {"account_id":11,"constructor":"messageMediaDocument",
  "message_media_id":38826512,"spoiler":0,"live_photo":0}
```
On `access_hash`/`dc_id` I must be straight with you: **I could not assert them, because they do not land** — that is the `tf_documents` gap above, not an oversight.

**2. Catalog validation passes.** `MirrorCatalog::load()` ran `assertEntryInvariants()` + `assertNestedSources()`. It **rejected two of your proposed edges during development** — that is the gate working, failing in the tool rather than in a probe.

**3.** See #2 — phased, deliberately not started.

**4.** `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Mirror tests/Schema tests/Console`
```
Tests: 666, Assertions: 24419, Skipped: 1.   (0 failures)
```
`MirrorIngesterSeamTest::test_wire_iteration_peer_is_blocked_not_silently_stored` — you said this is currently red. **It is green** (`OK (1 test, 4 assertions)`). I did not touch it and did not revert any assertion.

**5.** `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors`

**6.** `php -l` clean on all 10 files. `git diff --stat`: 10 files, **928 insertions, 55 deletions**, plus 4 untracked (2 are another lane's — below).

**7. Is "a correct reverse engineering of Telegram's database" satisfied? No — and it is worth being precise about how far it is.**

Before: a `message`'s media was **unreachable at three independent layers**. After: media rows land end-to-end through the real shipped DDL. That is one table family out of ~264 shipped `tf_*` tables, of which 20 still have no `sources` edge at all.

What remains, honestly: 5 of your 6 edges unmade (3 need a `position`-bearing key, 2 named the wrong wire field); `tf_documents`/`tf_photos` unreachable beneath media; the peer-scoped PK unwidened, so **a full crawl still silently overwrites ~81% of history**; and `deriveKeyColumns()`' column-name heuristic — including its rule-5 fabrication — still standing. Media rows are currently keyed on message id alone, which is *not* peer-scoped and will collide across peers exactly as `tf_messages` does.

## Two things you need to know

**Another lane is live in this shared worktree.** `src/Schema/Mirror/MirrorFactWriter.php` (+399 lines) and `tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php` (untracked) were written at13:58–14:00, *during* my session — neither was in the tree when I started. This **corrects my own earlier reading**: I initially attributed2 failures in `MirrorFactWriterParentFirstOrderingTest` to a pre-existing repo defect. That was wrong; I was observing another lane's in-flight work. My files are disjoint from theirs and both gates are green as of 14:09, but `git status` is not mine to interpret cleanly.

**Inherited residue, unreviewed:** `tests/Store/MessagePeerScopedPrimaryKeyTest.php` (608 lines, from the reverted lane) and a `BackfillCommand.php` docblock correction. I did not adopt the test — it asserts the #2 work that is not done, and it is not in the gate paths I ran, so **I have not verified whether it passes**. Treat it as untrusted.

I did not commit or push.
