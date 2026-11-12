You are an IMPLEMENTER for FIX ROUND 2/5 on Task 2.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is `e8ed1875`, working tree CLEAN, phpstan level 5 clean, `tests/Console tests/Ingest tests/Schema` = 635 tests / 20279 assertions / 0 errors.

Round 1 closed 9 of 13 findings. Four remain, and they share one theme: **something is asserted in prose that the code does not do.** That is the failure class this project has paid for repeatedly in this very plan.

Read the report: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md

## 1. C1's cross-dialog-survival test DOES NOT EXIST — and the fix is unpinned

Round 1 correctly fixed `SafeDelete.php`: `tf_messages_media` was removed from `MESSAGE_CHILD_TABLES` (`:76`), the false comment was corrected (`:60-71`, `:203-212`), and the prefixed delete at `:214` covers it. **But no test proves it.**

The reviewer searched exhaustively: no test anywhere seeds message 5 in two dialogs where dialog Y's media payload carries dialog X's peer. Every `tf_messages_media` seed in the repo leaves the payload peer at 0. And `DeleteUpdateRemovesTheMessageTest` seeds ONE dialog per test, so the wrong-column delete and the right-column delete hit the same single row and are indistinguishable.

**Concretely: putting `tf_messages_media` back into `MESSAGE_CHILD_TABLES` leaves the suite green.** Note also that `DeleteUpdateRemovesTheMessageTest.php:506-514` even *claims* to make "the C1 cross-dialog survival test meaningful" — a test that was never written. Correct that claim too.

Write it: seed message 5 in dialog X AND in dialog Y, where Y's media payload peer (`peer_type`/`peer_id`) is set to X's peer. Delete message 5 from X. Assert **Y's media row SURVIVES**. Then prove it goes RED by putting `tf_messages_media` back into `MESSAGE_CHILD_TABLES`, run, and restore. State in your report exactly how you proved it.

The bug being pinned: when the table was in the list, the peer-scoped delete applied the MESSAGE's peer to the media table's OWN payload-peer columns (which default to 0), so deleting message 5 in dialog X also deleted message 5's media in every other dialog whose media payload happened to carry that peer — the exact cross-dialog damage the file's own comment claimed to prevent.

## 2. A docblock claims a guard that does not exist

`tests/Mirror/RelationIntegrityTest.php:118-120` says the test "additionally asserts BOTH are real attributes of the child before they are read, so a misspelling fails loudly instead of quietly becoming `null`". `grep` for `assertArrayHasKey` / `getAttributes()` / `hasAttribute` in that file returns **0**. The guard does not exist, so the quiet-`null` hole the comment describes is still open — and this is the very defect C2's original test bug was.

Fix it properly: write the guard the comment promises. Assert both attributes exist on the child before reading them, e.g. `self::assertArrayHasKey($source[1], $child->getAttributes(), ...)` — so a misspelling in `BELONGS_TO_PEER_SOURCE` fails with "this attribute does not exist" instead of a confusing `null` mismatch.

## 3. The dead assignment at :253 is that guard's fossil — do not just delete it

`RelationIntegrityTest.php:253`: `[$typeAttr, $idAttr] = self::BELONGS_TO_PEER_SOURCE[$childClass];` — both variables are assigned and never read (`:277` re-reads the constant into `$source`). It is the fossil of the guard that was never written, which is exactly why the false comment above reads as plausible. Writing the guard in item 2 should consume these two variables; if it does not, delete the line rather than leaving a dead assignment behind.

## 4. I3 residue — two stale key shapes in files this diff already edited

- `src/Teleframe/Mirror/Models/TfMessageSearch.php:65` still says "address rows by (account_id, token, id)"
- `src/Teleframe/Ingest/SafeDelete.php:49` still says "keyed (account_id, token, id)"

The real primary key is `(account_id, token, peer_type, peer_id, id)`.

## 5. I4 — the report still omits a live assertion inversion

`grep -n "MirrorIngesterSeamTest\|assertion inversion"` in `task-2.2-report.md` returns no match. The inversion is real and live at `tests/Ingest/MirrorIngesterSeamTest.php:202-232`: the test previously asserted the row **STORES** at 0/0 and now asserts it does **not** store. That is defensible and in the loud direction — it follows from `peerFlagColumns()` now flagging `peer_id`, so an unresolvable `inputPeerUser` emits a clue instead of inventing a peer — but it changes an existing assertion's MEANING and belongs in the deviation list with its reason.

## Do NOT "fix" these — parked with a ruling

- `MessageSearchIndexer::index()/forget()` defaulting `$peerType`/`$peerId` to 0 against NOT NULL columns: disclosed in the docblock, every in-repo caller passes the pair, and tightening a public default is a signature decision beyond this task's mandate.
- The `80.98%` / "136 dialogs" figures have no in-tree artifact — they came from the brief. Leave the attribution alone rather than inventing provenance.
- `StreamSocketReadTimeoutTest.php:148`'s wall-clock bound (`elapsed < 2.0`) tripped at 2.02s under full-suite load and passes standalone. Confirmed unrelated with no mechanism. It belongs on the list as its own task — a wall-clock assertion in a correctness suite is the wrong instrument — but it is NOT this task's to fix.

## Constraints

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` is strictly zero-regex, and items 4 touches that tree.
- **Never weaken an assertion.** Item 2 makes one stronger.
- **`ShippedStoreSchema` leaves SQLite's `PRAGMA foreign_keys` OFF.** Your new C1 test touches FK-declared tables — assert the pragma is on if you depend on enforcement.
- **Comment density with a CORRECT measurement is a REQUIREMENT.** Every item above is an instance of it.
- Dial ratchet: both pins 34, 34 migration files. You add no migration.
- Never print a session value, `access_hash`, or DB password.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 900 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit as a NEW commit on top of `e8ed1875` — do not amend.
- Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.
- Do NOT touch `src/Schema/Mirror/MirrorNestedSourceWalker.php` — Task 3.1 owns it.

## Tests you must run and report

- `timeout -k 10 300 vendor/bin/phpunit tests/Ingest/DeleteUpdateRemovesTheMessageTest.php` — must stay green
- `timeout -k 10 300 vendor/bin/phpunit tests/Mirror/RelationIntegrityTest.php`
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 0 errors
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`
- `timeout -k 5 120 php bin/standalone-smoke.php`

APPEND a "Round 2 fix" section to the SAME report: per item, what changed with file:line, the covering test, the command, its output. For item 1, state explicitly how you proved the new test goes RED.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-item addressed/open. Under 15 lines.

I'll start by reading the report and the relevant files.

Now let me look at the delete test file.

Now I'll make the edits. Item 4 first (both stale key shapes):

Now consume those two variables in the assertion below and remove the redundant re-read:

Now the helpers, and the `peer` parameter on `ingestDelete`:

Now correct the two false/stale claims in that same file (items 1 and the stale key shape in its provenance block):

Green (9 tests, 97 assertions). Now prove the new test goes RED by re-introducing the bug:

Exactly one test in 928 catches it — the new one. Restore the fix:

Now prove the item-2 guard fires (misspelled attribute → loud failure, not a null mismatch):

Exactly the diagnosis: pre-guard produced the confusing `'peer_id' => null` diff. Now the required suites:

Ratchet holds (34 pin / 34 files, covered by `tests/Schema`). Now the report section:

The report is gitignored by repo convention (as round 1's was). Let me verify my cited line numbers are accurate before committing:

Now correcting the cited line numbers in the report to the measured ones:

**status: COMPLETE** — commit `65825ece` (new commit on `e8ed1875`, nothing amended).

**tests:** `DeleteUpdateRemovesTheMessageTest` 9/97 OK · `RelationIntegrityTest` 14/121 OK · `tests/Console tests/Ingest tests/Schema` 636 tests / 20295 assertions / **0 errors** (was 635/20279; delta = the 1 new test + 16 assertions) · phpstan level 5 **[OK] No errors** · `standalone-smoke.php` exit 0. Dial ratchet unmoved: pin 34 / 34 files.

**per item:**
1. **addressed.** `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:325-412`. Proved RED by re-inserting `'tf_messages_media'` as the first entry of `MESSAGE_CHILD_TABLES` (`:82-83`) and re-running: 1 failure of 9 in the file, and widened to `tests/Ingest tests/Mirror tests/Store` → **exactly 1 failure of 928, the new test** (i.e. before it existed: zero). Restored from a pre-edit copy, confirmed 0 occurrences in child-list position. Asserts `PRAGMA foreign_key_list(tf_messages_media)` is empty so no cascade can be credited.
2. **addressed.** `RelationIntegrityTest.php:266-302` — `assertArrayHasKey` for both attributes on `$child->getAttributes()` before the relation is built at `:304`. Measured proof it strengthens: same typo → HEAD gives `'peer_id' => null` array mismatch; with the guard it gives "array has the key" naming the model's six real attributes.
3. **addressed.** The guard consumes `$typeAttr`/`$idAttr`; the redundant re-read into `$source` was deleted (`grep -c '\$source\['` = 0). No dead assignment left.
4. **addressed**, with the brief's shape itself corrected: real key is `(account_id, token, peer_type, peer_id, id)` (`..._tf_message_search_table.php:123`), token immediately after `account_id` so the message's peer-scoped key is not a prefix. Fixed at `TfMessageSearch.php:61-79`, `SafeDelete.php:48-56`, plus a **third** stale copy found in the same class (`DeleteUpdateRemovesTheMessageTest.php:57-60`). Docblocks only, no regex, no behaviour change.
5. **addressed.** The inversion at `MirrorIngesterSeamTest.php:202-232` is now deviation #8 in the appended Round 2 section, with the reason and the loud-direction argument.

Also corrected: `seedEveryChildTable`'s comment (`:650-664`), which claimed the C1 test was meaningful "for a full round" before it existed.

**open / parked (ruling carried forward, untouched):** `MessageSearchIndexer` 0-default public signature; the `80.98%` / "136 dialogs" attribution; `StreamSocketReadTimeoutTest.php:148` wall-clock bound (its own task). Report appended at `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md` (gitignored by repo convention, as round 1's was).
