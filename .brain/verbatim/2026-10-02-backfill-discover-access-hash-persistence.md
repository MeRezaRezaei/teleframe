Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY. You own:
  src/Laravel/Console/BackfillCommand.php
  tests/Console/  (add/adjust a test proving hashes land; match existing layout)
Touch NOTHING else.

=== THE DEFECT — traced by me, reproduced LIVE against the operator's real account ===

`--discover` WORKS on the wire. It prints real peers:

    discovered channel:1915503741 {3:1915503741, top_message:12424}
    discovered user:8329480050 {1:8329480050, top_message:103356}

**and persists NOTHING.** After the run `tf_channels=0, tf_users_access_hash=0,
tf_chats=0, tf_messages=0, tf_dialogs=0`.

**Root cause, `src/Laravel/Console/BackfillCommand.php:182-196`.** The discovery sink is:

```php
$discovery = new DialogDiscovery;
$discovered = $discovery->discover(
    fn (...) => $this->fetchDialogsPage(...),
    function (array $entry): void {
        $this->line(sprintf('discovered %s {%d:%d, top_message:%d}', ...));
    },
);
```

The sink closure ONLY prints. Every `access_hash` that `DialogDiscovery::accessHashIndex()`
computed (`src/Teleframe/Backfill/DialogDiscovery.php:126-143`) is discarded. The full raw
page — including the companion `users`/`chats` vectors that carry the hashes — IS available:
`UserAccountScope::getDialogsPage()` (`src/Core/Services/UserAccountScope.php:261-269`)
returns the whole decoded `messages.getDialogs` response.

**THE ASYMMETRY THAT MAKES THIS A BUG — history pages are ingested, dialogs pages are not.**
`src/Laravel/Providers/TeleframeServiceProvider.php:325-338` binds the batch writer so each
fetched history page lands via `UpdateIngestor::ingest(['_'=>'messages.messages','messages'=>…,
'chats'=>[],'users'=>[]], $accountId)`. The dialogs page never touches that seam.
`UpdateIngestor::ingestImpl()` (`src/Teleframe/Ingest/UpdateIngestor.php:308-326`) has a
GENERIC branch: any payload with a list under `messages` goes to `writeEnvelope()`. So the
seam already exists and is proven — `tests/Console/BackfillCollectionArgsTest.php:219`
asserts `tf_saved_dialogs must place` through it.

=== WHAT TO CHANGE ===

**Persist the discovered hashes, reusing the existing ingest seam — do not invent a writer.**

1. Route the raw `messages.getDialogs` page through the SAME `UpdateIngestor::ingest()` path
   the history pages use, so the dialogs/channels/users facts and their `access_hash` land in
   `tf_dialogs` / `tf_channels` / `tf_users_access_hash` / `tf_chats`. Look at how the
   existing `INGESTER_KEY` binding is shaped and reuse it rather than constructing an
   ingestor ad hoc. The shipped DDL already has the columns
   (`tf_channels.access_hash`, `tf_chats.access_hash`, `tf_users_access_hash.access_hash`).
2. The page's `users`/`chats` vectors must be passed through as `users`/`chats` on the
   envelope — that is where the hashes live. Passing `'chats'=>[], 'users'=>[]` (as the
   history binding does) would drop exactly the data this fix is for.
3. Keep `DialogDiscovery` doing what it is good at (peer shapes + top_message + flood-wait
   paging). You are fixing the SINK, not rewriting discovery.
4. `--discover` is documented as "Enumerate and print every dialog, then stop (no crawl, no
   writes)". **If you make it write, you must change that help text and its documented
   contract** — or keep `--discover` read-only and persist only under `--full`. Decide which,
   justify it, and make the help text match reality. Silently making a documented read-only
   command write would be its own defect.

=== A CONSTRAINT THAT MATTERS — do not break the printed output ===

`--discover`'s printed lines (`discovered channel:1915503741 {3:..., top_message:...}`) are
how a human (and the operator) sees what the account can reach, and the goals index records
that output as evidence. Keep it.

=== PROOF YOU OWED (verbatim output for each) ===

1. RED first — a test proving the hashes are NOT persisted before your change (assert
   `tf_channels`/`tf_users_access_hash` row count is 0 after a scripted getDialogs page that
   carries `users`/`chats` with hashes), then GREEN with your change (rows present, and the
   `access_hash` VALUE is the one the payload carried — assert the value, not just the count).
2. The test must use a REALISTIC decoded `messages.getDialogs` page shape — read
   `DialogDiscoveryTest` / `BackfillCollectionArgsTest` for the house shape, and confirm
   your page actually contains the `users`/`chats` companion vectors your fix depends on.
   If your fixture omits them, the test proves nothing.
3. A test that `--discover`'s documented read-only contract still holds, OR that you changed
   it deliberately — whichever you chose, pin it.
4. `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill` — green. If any
   existing test asserted "discovery writes nothing", that test is now WRONG (it encoded the
   bug) — say so explicitly and update it deliberately rather than making your fix fit it.
5. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
6. `php -l` on each file; `git status --short`; `git diff --stat`.
7. **State plainly whether this alone can make `SELECT COUNT(*) FROM tf_messages` non-zero.**
   My reading is NO — this fix populates the HASH tables (which unblocks `--peer`), but
   `tf_messages` needs the history pages themselves to be ingested, which may be a second
   defect. Do not claim the acceptance criterion is met. If you find it IS enough, prove it.

=== RULES ===
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** Everything
  provable with in-memory sqlite fakes via `vendor/bin/phpunit`.
- Do not commit. Do not push. Leave changes in the working tree.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- `src/Laravel/` is regex-allowed but prefer plain string functions, matching the file.
- The operator has ONE real Telegram account and has explicitly asked for restraint. Any
  change you make will be exercised against it, so prefer the smallest correct change.

=== RETURN ===
What you changed per file, the `--discover` read-only decision and its justification, and
each of the 7 proofs with exact command + verbatim output tail. Answer #7 directly and
honestly.

I'll start by reading the relevant files to understand the current implementation.

Now I understand the shape. Let me write the test first (RED), probing what actually lands.

Now the RED run — before any source change:

RED proven. Now the fix:

Now the persister method, next to `fetchDialogsPage`:

Probe reveals something important. Let me check the shipped `tf_chats` constructor column:

Now update the help text and class docblock to match the new reality:

Let me prove the constructor gate actually bites (revert it, expect RED):

The existing `--discover` test's **name** now contradicts its own assertions. Updating it deliberately:

Now the gates:

Two files I never edited are dirty — a concurrent agent is working in this shared worktree. Let me establish the facts:

Correcting my docblock so it states the truth regardless of the other lane's admission:

All gates green. Here is the report.

## What changed, per file

**`src/Laravel/Console/BackfillCommand.php`** — three edits:

1. **`--discover`/`--full` sink now persists** (`handle()`, ~L195). The `$fetch` callable the `DialogDiscovery` walk pages with went from an arrow-fn returning the page to a closure that fetches, hands the page to `$persistPage`, then returns it *unchanged*. The print-sink closure is byte-identical — the printed lines and the whole paging/flood-wait behaviour are untouched.
2. **New `dialogsPagePersister(int $accountId): callable`** (~L968). Builds `MirrorIngesterFactory::buildResultRoute()` **once per run** (it parses the shipped TL scheme + catalog; discovery can walk thousands of pages) and returns a sink that routes each decoded page under `$accountId`. It skips `dialogsNotModified` and any other ctor (no declared facts → a call that provably writes nothing), warns-and-continues on a write throw (same rule the profile/collection fetches already follow), and prints one `stored dialogs page account=N {facts:M}` line plus the existing FK/unmapped clues.
3. **`mirrorPeerLookup()`'s basic-group branch is now constructor-gated** (L383). **This was forced by the fix, not optional.** The old code read *any* `tf_chats` row as "this is a basic group" — safe only because nothing ever wrote that table. A persisted dialogs page puts channels there too (`tf_chats` admits `chat`, `chatEmpty`, `chatForbidden`, `channel`, `channelForbidden`), so a `constructor = 'channel'` row would have been answered `inputPeerChat`: a megogroup sent as a basic group, `CHAT_ID_INVALID`, a wrong-peer request bought with budgeted requests. Only `chat` (`chat#41fbf7e5`) resolves; every other constructor stays the honest refusal.

**`tests/Console/BackfillDiscoveryPersistTest.php`** (new, 4 tests) and **`tests/Console/DiscoveryScope.php`** (new) — see proofs.

**`tests/Console/BackfillCommandTest.php`** — one test renamed, deliberately, with the reasoning in its docblock. See proof #4.

## One correction to the brief, stated plainly

**The premise that `UpdateIngestor::ingest()` would carry the `users`/`chats` vectors is false.** Its generic branch (`UpdateIngestor.php:322`) fires on a list under `messages`, resolves to `writeEnvelope()`, and `writeEnvelope()` (`:700-725`) iterates that list writing **message rows only** — the string `users`/`chats` appears nowhere in that file. An envelope carrying only the companion vectors stores nothing. So I routed the page to the seam that actually owns those facts: the mirror result route, whose **declared catalog edges already are this page's** —

```
tf_dialogs <- messages.dialogs.dialogs
tf_chats   <- messages.dialogs.chats
tf_users   <- messages.dialogs.users    (access_hash is a 1:1 child → tf_users_access_hash)
```

No writer invented, no new file, `DialogDiscovery` untouched.

## The `--discover` read-only decision

**I changed it deliberately: `--discover` now writes.** Help text updated to match:

> `--discover : Enumerate and print every dialog, then stop — no crawl, no message read. The access_hashes each page carries ARE stored (tf_dialogs / tf_chats / tf_users_access_hash), so a later --peer=<id> can resolve`

Justification: the page is *already* fetched and decoded — persisting it spends **zero** extra requests (`dialogsPages === 1` is asserted). The half of the contract that mattered — *no crawl* — is preserved exactly and pinned. And keeping it read-only would leave the operator with no cheap path to the hash tables: `--full` is the unbounded crawl, while the refusal message at `:277` tells them to run `--discover` first and then refuses every id the run just printed. The half I removed was not a promise worth keeping; it was the bug wearing a promise's clothes.

## Proofs

**1. RED → GREEN** (`git checkout` on the src file only, new tests left in place):

```
$ timeout -k 10 900 vendor/bin/phpunit tests/Console/BackfillDiscoveryPersistTest.php
1) …::test_discover_persists_the_access_hashes_it_printed
the companion users vector of the dialogs page carries the user access_hash, and it must land
Failed asserting that 0 is identical to 1.
2) …::test_a_channel_row_is_not_mistaken_for_a_basic_group
precondition: the channel landed in tf_chats as a channel, which is the row the gate must read
-'channel'  +''
3) …::test_a_numeric_peer_becomes_crawlable_after_one_discover_run
Expected status code 0 but received 1.
FAILURES! Tests: 4, Assertions: 15, Failures: 3.
```

```
$ timeout -k 10 900 vendor/bin/phpunit tests/Console/BackfillDiscoveryPersistTest.php   # restored
....                                                                4 / 4 (100%)
OK (4 tests, 27 assertions)
```

The value is asserted, not just the count: `tf_users_access_hash.access_hash === '5512378901644'`, `account_id === 7`, `tf_dialogs.top_message === 12424`, `tf_users_first_name.first_name === 'Someone'`. A row with `access_hash = 0` would pass a count-only assertion and still leave every `--peer` refused.

**2. Realistic fixture, companions confirmed.** `DiscoveryScope::page()` is a full layer-227 `messages.dialogs` (api.tl:286): 3 dialogs (`peerChannel` 1915503741 top_message 12424, `peerUser` 8329480050 top_message 103356, `peerChat` 444000555) **plus** a `chats` vector carrying `['_'=>'channel', access_hash]` **and** `['_'=>'chat']` (a hashless basic group, so the constructor gate is pinned in both directions), **plus** a `users` vector with `access_hash`. The ids and printed lines are the operator's own recorded output. A probe run confirmed the vectors carry what the fix depends on: `tf_dialogs=3, tf_chats=1, tf_users=1, tf_users_access_hash=1, tf_messages=0`.

**3. Read-only contract pinned deliberately.** `test_discover_still_crawls_nothing` asserts both halves: `messages.getDialogs` **is** dialled, `messages.getHistory` is **not**, and `tf_messages === 0`. This test was already passing **before** my source change — it is the invariant I had to not break, and it still pins it.

**4. Full suite.**

```
$ timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill
...............................................................  63 / 110 ( 57%)
...............................................                 110 / 110 (100%)
OK (110 tests, 514 assertions)
```

**A pre-existing test encoded part of the bug, and I changed it on purpose.** `BackfillCommandTest::test_discover_only_enumerates_dialogs_without_writing` — the **name** asserted "no writes". Its *assertions* (`tf_messages === 0`, no history calls) were never wrong and still hold; it passed unmodified. But leaving a test named "without_writing" on a command that now writes is how the next reader "restores" the read-only behaviour as if it were a regression. Renamed to `test_discover_only_enumerates_dialogs_and_stores_no_history`, with the reasoning in the docblock, message assertion reworded to "`--discover` never writes a MESSAGE". I did **not** weaken anything to fit it.

Wider regression sweep, no collateral: `tests/Ingest tests/Mirror tests/Schema tests/Laravel` → `OK, but some tests were skipped! Tests: 980, Assertions: 25531, Skipped: 2` (2 pre-existing skips).

**5. PHPStan.**

```
$ timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
 [OK] No errors
```

**6. Lint / status / diff.**

```
$ php -l  (each of the 4 files)
No syntax errors detected in src/Laravel/Console/BackfillCommand.php
No syntax errors detected in tests/Console/BackfillDiscoveryPersistTest.php
No syntax errors detected in tests/Console/DiscoveryScope.php
No syntax errors detected in tests/Console/BackfillCommandTest.php

$ git status --short
 M src/Laravel/Console/BackfillCommand.php
 M src/Schema/schema/mirror-catalog.json
 M src/Teleframe/Ingest/MirrorResultPolicy.php
 M tests/Console/BackfillCommandTest.php
?? tests/Console/BackfillDiscoveryPersistTest.php
?? tests/Console/DiscoveryScope.php

$ git diff --stat
 src/Laravel/Console/BackfillCommand.php     | 181 ++++++++++++++++++++++++++--
 src/Schema/schema/mirror-catalog.json       |  30 +++++
 src/Teleframe/Ingest/MirrorResultPolicy.php  |   7 +-
 tests/Console/BackfillCommandTest.php       |  26 +++-
 4 files changed, 232 insertions(+), 12 deletions(-)
```

⚠️ **`mirror-catalog.json` and `MirrorResultPolicy.php` are NOT mine.** A concurrent lane wrote them at 23:23:36 / 23:23:46, before my first write at 23:31. I touched nothing outside my two owned files. Read them before committing: that lane has added the `messages.dialogs → dialogs/users/chats` `sources` edges and admitted `messages.getDialogs` into `MirrorResultPolicy::DEFAULT_METHODS` — **the same edges my fix depends on.** Both write the same rows through the same `MirrorFactWriter` on the same keys, so the overlap is idempotent, and I chose the **ungated** `buildResultRoute()` precisely so this command does not depend on another file's admission list — narrow `teleframe.mirror.result_methods`, or revert that lane, and `--discover` would go back to printing peers and storing nothing with no error anywhere. Two lanes landing on the same declaration is the coordination problem, not a reason to weaken either.

**7. Can this alone make `SELECT COUNT(*) FROM tf_messages` non-zero? NO — your reading is right, and I do not claim the criterion is met.**

`tf_messages` is written by the **crawl**, not by discovery: `fetchPage()` → `BackfillWorker` → `INGESTER_KEY` → the `messages.messages` envelope. My change adds a sink to the *discovery* fetch and touches neither. Proof in the suite: after a full `--discover`, `tf_messages === 0` (`test_discover_still_crawls_nothing`). Message rows arrive only via `--full` or `--peer` — the pre-existing `BackfillCommandTest::test_a_numeric_peer_is_resolved_from_the_shipped_mirror_hash_before_the_wire` proves the crawl path lands a row when a peer resolves.

**And a second, sharper gap you should know about before this is exercised against the real account:** my probe shows `tf_channels = 0` and `tf_chats.access_hash = 0` even after a successful persist. `mirror-catalog.json` has **no `tf_channels` entry at all**, and `tf_chats`'s entry declares no `access_hash` column — so **no shipped write path can populate either**. Consequence: a **negative** channel id (`--peer=-100…`, your `mirrorPeerLookup` first branch) stays refused, and a channel whose id arrives positive stays refused too (now honestly, via the constructor gate, instead of being mis-sent as `inputPeerChat`). What this fix demonstrably delivers is `tf_dialogs` + `tf_chats`/`tf_users` facts + **`tf_users_access_hash`, which unblocks positive `--peer=<id>`**. Closing `tf_channels.access_hash` needs a catalog entry — a generated artifact, outside my ownership, and a separate slice.

Not committed, not pushed. Working tree only. No live Telegram, no `.env`, no live gate.
