Child level L2. Repo /home/me/Documents/projects/teleframe. You are a GOAL-EXTRACTION lane.

DO NOT NEST. Work solo. READ-HEAVY, then report. You own NO files — you produce a REPORT.
Do not edit anything. Do not commit, do not push.

=== THE QUESTION ===

The operator's single loudest unresolved complaint, verbatim from the goals index
(`.brain/verbatim-goals.md`, "Cycle — History is NOT in MySQL"):

> "think insted of nust talking the full history of telegram suposed to be ingetsted in mysql"

The proven-broken state, as recorded:
- `php artisan teleframe:backfill --account=... --peer=<id>` ends `{messages:0,
  status:dead, reason:fetch_failed}` for EVERY peer.
- `BackfillWorker::process()` catches bare `Throwable` (BackfillWorker.php:117) and records
  only `fetch_failed`, so the real error is invisible.
- `UserAccountScope::normalizePeer()` (UserAccountScope.php:569) is a NO-OP — `return $peer;`
  — so a bare numeric peer reaches the wire with NO `access_hash` and Telegram rejects it.
- `messages.getSavedDialogs` reports `inserted:100` and persists NOTHING. "That counter is
  the most misleading line in the output: it looks like ingest worked."
- Goal acceptance: `SELECT COUNT(*) FROM tf_messages` is non-zero after a bounded backfill,
  with rows whose `message_id` matches ids Telegram actually returned.

Your job: determine, by READING THE CODE (not by running live), exactly which of these is
still true TODAY, and produce the precise, minimal fix list.

=== SPECIFIC QUESTIONS TO SETTLE ===

1. **`normalizePeer()`** — read `UserAccountScope::normalizePeer()` now. Is it still
   `return $peer;`? If so, what is the correct behaviour: does the class have an
   `access_hash` it could be resolving, or must the CALLER supply it? Trace every caller of
   `normalizePeer()` and of `getHistory()`. `DialogDiscovery` reportedly builds
   `['_'=>'inputPeerChannel','channel_id'=>…,'access_hash'=>…]` correctly — so the shape
   exists somewhere. Find where the hash is available and where it is dropped.

2. **The swallowed error** — read `BackfillWorker::process()` around line 117. Confirm the
   bare `Throwable` catch. Determine what the REAL underlying error is likely to be for each
   entry point, and what the MINIMAL honest fix is: at minimum the caught exception's
   message must reach the cursor ledger / return value. Do not design a rewrite; design the
   smallest change that makes the failure legible.

3. **The lying `inserted:100` counter** — find where `getSavedDialogs` reports `inserted`
   and trace whether that number counts rows DECOMPOSED or rows PERSISTED. This is the most
   deceptive line in the output. Identify the exact variable and whether it can be 100 while
   zero rows land. Propose how the counter should be defined so it cannot lie again — and
   check whether an existing test pins the current (wrong) semantics, because changing it may
   break a test that has crystallised the bug.

4. **Does the happy path actually work?** Read `messages.getHistory` and the write path
   (`UpdateIngestor::writeMessage`, `MirrorFactDecomposer`, `MirrorFactWriter`). The record
   claims `messages.getHistory` returned 5 real messages correctly but they did not LAND.
   Trace precisely where a fetched message stops before reaching `tf_messages`. This is the
   crux: is it the peer/access_hash, the decomposer, the writer's PK guard, or a
   transaction rollback? Name the exact line where a message is dropped.

5. **Rank the fixes** by (does it unblock the operator's acceptance criterion) ×
   (blast radius) × (cheapness). Name the ONE that should be done first and say why.

=== HARD CONSTRAINTS ===

- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate, artisan
  backfill, or anything that opens a socket.** The operator has real credentials and the
  repo's rule is that live gates are opt-in and never automated. This is a STATIC +
  fake-only analysis. `vendor/bin/phpunit` is fine (in-memory sqlite).
- Do not edit, commit, or push. Probes under `/tmp` only.
- Every command must carry a timeout: `timeout -k 5 <secs> <cmd>`.
- Repo hard rule: ZERO regex (`preg_*`) in `src/` outside `src/Laravel/`, `src/Schema/`,
  `src/Bot/`. Flag any recommended fix that would violate it.

=== RETURN ===

For each of the 5 questions: the answer, with `file:line` quotes as evidence, clearly
marked as MEASURED (read from code) or INFERRED. Then the ranked fix list and the single
first move. If a claim in the goals index turns out to be STALE (already fixed, or never
true), say so explicitly and show the code — stale ledger claims are themselves a finding
worth reporting.

I'll start by locating the relevant files and reading the exact code paths.

No files were edited. Report below.

---

# GOAL-EXTRACTION REPORT — "History is NOT in MySQL"

**Level:** L2 · **Mode:** read-only + fake-only test runs · **Repo:** `/home/me/Documents/projects/teleframe`
**Tree state:** `git status --short` → only `M docs/verbatim-goals.md` (pre-existing, not mine). HEAD `a490e5fe`.

---

## VERDICT SUMMARY| Ledger claim | Status today |
|---|---|
| `normalizePeer()` is a no-op | **TRUE** — `UserAccountScope.php:569-571`, unchanged |
| `BackfillWorker` bare `Throwable` catch → `fetch_failed` | **TRUE** — `BackfillWorker.php:117`, `:122`, unchanged |
| `--peer=<id>` sends a hashless peer | **TRUE** — `BackfillCommand.php:94`, `:112-115`, `:269` |
| `messages.getSavedDialogs` `inserted:100` "persists NOTHING" | **STALE / MISDIAGNOSED** — the 100 rows *do* land, in `tf_saved_dialogs`. It can **never** write `tf_messages` because the catalog declares **no** `sources` edge for `tf_messages`. |
| "getHistory returned 5 real messages but they did not LAND" | **NOT CODE-PROVABLE, and the ingest path is PROVEN WORKING** offline (`BackfillCommandTest` green). The claim as recorded is almost certainly a *manual probe* that never invoked the ingester. |
| Acceptance blocked | **TRUE, and blocked for exactly ONE reason: the hashless `--peer`.** |

---

## Q1 — `normalizePeer()`

**MEASURED — it is still a bare no-op, verbatim:**

```php
// src/Core/Services/UserAccountScope.php:569-571
protected function normalizePeer(int|string|array $peer): int|string|array
{
    return $peer;
}
```

**Callers of `normalizePeer()` (MEASURED, 9 sites, all inside `UserAccountScope`):**
`:86` `sendMessage`, `:107` `sendMedia`, `:130` `sendReaction`, `:148` `pinMessage`, `:164` `unpinAllMessages`, **`:181` `getHistory`**, `:204` `searchMessages`, `:228` `readHistory`, `:541-542` `forwardMessages`.

**Callers of `getHistory()` (MEASURED):** `BackfillCommand.php:648` (`fetchPage`), `AppRuntime.php:154`, `TelegramVault.php:800,821,858`, `TelegramStoreChannel.php:946,1054`, `tests/Laravel/TeleframeClientTest.php:83`. Every non-test caller builds the peer itself; **nobody passes a bare int in production code**.

### Where the hash exists, and where it is dropped

- **Exists in memory:** `DialogDiscovery::accessHashIndex()` — `DialogDiscovery.php:126-143` builds `[userId => access_hash]` and `[chatId => access_hash]` from the dialogs response's companion `users`/`chats` vectors. `entry()` then emits the correct shapes at `:165-174`:
  ```php
  PeerShapeTool::PEER_USER    => ['_' => 'inputPeerUser',  'user_id' => $id, 'access_hash' => $users[$id]],
  PeerShapeTool::PEER_CHANNEL => ['_' => 'inputPeerChannel','channel_id' => $id, 'access_hash' => $chats[$id]],
  ```
  and `:176-178` returns `null` — "no access_hash: getHistory would be rejected". **The hash is correctly handled here.**
- **Dropped here:** `BackfillCommand.php:269` — `$target = $inputPeers[$peer] ?? $peer;`. For `--peer=-1001234567890` there is no `$inputPeers` entry, so `$target` is the raw string. It flows `runQueue → $worker->process(...)` (`:274`) → `fetchPage()` (`:646`) → `$scope->getHistory()` (`:648`) → `normalizePeer()` (`:181`) → wire, bare.
- **Where the hash is available and unused — the cheapest resolution source (MEASURED):** the shipped mirror DDL already stores it:
  - `tf_channels.access_hash` — `src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php:63`
  - `tf_chats.access_hash` — `.../2026_09_14_200002_create_tf_chats_tables.php:89`
  - `tf_users_access_hash.access_hash` — `.../2026_09_14_200001_create_tf_users_tables.php:104`

**Answer to "resolve or refuse":** `UserAccountScope` holds only `MTProtoClient` + `SessionData` (`:30-33`) — **no peer cache, no access_hash.** It *could* resolve over the wire (`call()` → `contacts.resolveUsername` for `@user`, which the ledger proves works live), but for a **bare numeric id** the only zero-cost source is the mirror DB above. Recommendation: **refuse loudly at the command layer, resolve from the mirror DB, and do not put a network round-trip inside `normalizePeer()`** (it is `protected`, synchronous, on the send path of 9 methods — a hidden RPC there would be a blast-radius disaster).

**Test that pins current behaviour:** `tests/Laravel/Backfill/HistoryIngestContractTest.php:91` and `:122` **require the no-op to stay a no-op for array peers** (`assertSame(CHANNEL_PEER, $normalized)`). So the fix must be **additive for bare ids only** — touching array peers breaks2 green tests. `:185` is the *skipped* test that names the exact fix.

---

## Q2 — The swallowed error

**MEASURED, confirmed verbatim:**

```php
// src/Teleframe/Backfill/BackfillWorker.php:117-126
} catch (Throwable) {
    $requests++;
    $failStreak++;
    if ($failStreak >= self::MAX_ATTEMPTS) {
        return $this->result($messages, $requests, $offsetId, 'dead', 'fetch_failed');   // :122
    }
    continue;
}
```

**A SECOND, WORSE swallow that the ledger missed — MEASURED:**

```php
// src/Laravel/Providers/TeleframeServiceProvider.php:339-341
} catch (Throwable) {
    return ['stored' => 0]; // v1 report-only: a failing batch never kills the fetch loop
}
```

…whose return value is **discarded by the only caller**:

```php
// src/Laravel/Console/BackfillCommand.php:275-277
static function (array $batch) use ($ingester): void {
    $ingester($batch); // the default writer reports per batch; the worker only needs delivery
},
```

**INFERRED likely underlying errors per entry point:**
- `--peer=<bare id>` → `CHANNEL_INVALID` / `USER_ID_INVALID` (400). Typed and available: `EncryptedConnection.php:368` throws `RpcExceptionResolver::resolve(...)`, and `RpcErrorException::$rpcErrorMessage` carries the wire name (pinned live in `HistoryIngestContractTest.php:229-244`).
- `--full` → `StreamSocket: EOF while reading` (ledger `:3807`) — a *transport* failure, not an RPC one, so `getMessage()` alone may be the only carrier.
- Genuine RPC failure (flood/quota/migrated DC) → typed, distinguishable.

**MINIMAL honest fix (no rewrite):**
1. `BackfillWorker.php:117` → `catch (Throwable $e)`; `:122` reason becomes a folded string, e.g. `'fetch_failed: '.$this->describe($e)` where `describe()` returns `$e->rpcErrorMessage` when `$e instanceof RpcErrorException`, else `$e::class.': '.$e->getMessage()`. **No regex** (str_contains / instanceof only — compliant with the zero-regex rule).
2. `BackfillCommand.php:286-293` — the per-peer line already prints `messages/requests/offset_id/status`; add `reason` so the ledger row carries the diagnosis.
3. `TeleframeServiceProvider.php:339` — surface `stored: 0` + the message; and make `BackfillCommand.php:276` **read** the ingester's return and fold `stored` into the output. Today the number exists and is thrown away.

**⚠ TEST THAT CRYSTALLISES THE BUG — must be updated in the same change:**
```php
// tests/Backfill/BackfillWorkerTest.php:101
self::assertSame('fetch_failed', $result['reason']);
```
This pins the *constant*. It must become `assertStringStartsWith('fetch_failed', …)` or assert the folded message. Also `tests/Console/BackfillCommandTest.php:107` asserts the whole output line `'chat {messages:0, requests:5, offset_id:0, status:dead}'` — adding `reason` to that line **breaks it**.

---

## Q3 — The `inserted:100` counter

**MEASURED — the counter is NOT decomposed-vs-persisted. It counts rows actually placed.**

```php
// src/Schema/Mirror/MirrorFactWriter.php:179-182
try {
    $this->placeRow($db, $table, $row, $keys);
    $inserted++;
```
`placeRow()` (`:298-326`) does a real `updateOrInsert`/insert on the shipped PK, and `MirrorIngesterFactory.php:187` wraps the whole result in `$db->transaction(...)` that commits before returning. `MirrorResultIngester.php:93-94` sums `$written['inserted']`. **So `inserted` can never be 100 while zero rows land** — that part of the ledger claim is **FALSE**.

**MEASURED — the real deception, and it is worse than a lying counter.** I enumerated **every** `sources` edge in the shipped catalog:

```
tf_bot_infos   <- userFull.bot_info tf_quick_replies     <- updateQuickReplies.quick_replies
tf_bot_infos   <- chatFull.bot_info        tf_saved_dialogs     <- messages.savedDialogs.dialogs
tf_bot_infos   <- channelFull.bot_info     tf_saved_dialogs     <- messages.savedDialogsSlice.dialogs
tf_business_chat_links <- account.businessChatLinks.links
tf_channel_participants <- updateChannelParticipant.{new,prev}_participant
tf_dialog_filters <- updateDialogFilter.filter
tf_encrypted_chats <- updateEncryption.chat
tf_phone_calls <- updatePhoneCall.phone_call
tf_stars_subscriptions <- payments.starsStatus.subscriptions
tf_stars_transactions   <- payments.starsStatus.history
tf_saved_star_gifts     <- payments.savedStarGifts.gifts
tf_story_items <- updateStory.story   tf_themes <- updateTheme.theme
tf_wallpapers <- updatePeerWallpaper.wallpaper
```

**`tf_messages` is absent.** MEASURED from `src/Schema/schema/mirror-catalog.json` — the `tf_messages` entry has `ctors: [messageEmpty, message, messageService]`, `base`, `bools`, 30 `children`, and **no `sources` key at all**. Therefore `MirrorNestedSourceWalker` (`:74`, declared-sources only) can **never** yield a `tf_messages` fact from an RPC result. This is exactly what `BackfillCommand.php:416-420` already documents for the getHistory page — and the same truth applies to `getSavedDialogs`.

So the 100 rows land in **`tf_saved_dialogs`** (`collection_limit` = `COLLECTION_LIMIT` = 100, `BackfillCommand.php:90`, `:602`) — a **saved/bookmarks** table, not history. Proved by `tests/Console/BackfillCollectionArgsTest.php:219` (`tf_saved_dialogs must place`), which passes.

**The deception is that the line omits the table** and sits in the same stream as the history counters:
```php
// src/Laravel/Console/BackfillCommand.php:544-546
if ($written['mirrored'] && $written['inserted'] > 0) {
    $this->line(sprintf('mirror account=%d {method:%s, inserted:%d}', $accountId, $method, $written['inserted']));
}
```

**How the counter should be defined so it cannot lie again (minimal):** make it **table-scoped and history-scoped** — return `rowsByTable: array<string,int>` and print `inserted:tf_saved_dialogs=100`, plus print it under a distinct prefix (`mirror collections:`) so it can never be read as a history counter. A second, cheap guard: have `mirrorAccountCollections` print the row's table names too. **Zero regex required.**

**Tests pinning current semantics:** **none** for the output line — `grep -rn "inserted:" tests` returns only PHP-array *type annotations*, no `expectOutput` on that line. `SavedDialogsSlicePlacesRowTest` pins the *place* semantics correctly. So this fix is **free of test breakage**.

**Explicit staleness flag:** the ledger's *"persists NOTHING — no `tf_*` table gains a row"* is **demonstrably false** and should be corrected in `.brain/verbatim-goals.md`. The correct statement is: *it persists 100 rows into `tf_saved_dialogs` and can never reach `tf_messages`.* A false ledger entry here costs the next lane real time.

---

## Q4 — Does the happy path actually work? **YES. PROVEN.**

**MEASURED by running the suite (fake-only, sqlite `:memory:`, no network):**

```
$ timeout -k 5 300 vendor/bin/phpunit tests/Console/BackfillCommandTest.php \
 tests/Laravel/Backfill/HistoryIngestContractTest.php --no-coverage
Tests: 26, Assertions: 74, Skipped: 2        ← the 2 skips ARE the two known defects
$ timeout -k 5 300 vendor/bin/phpunit tests/Console/BackfillCollectionArgsTest.php tests/Backfill/
OK (36 tests, 165 assertions)
```

`tests/Console/BackfillCommandTest.php:76` asserts `SELECT COUNT(*) … tf_messages = 1` after a bounded backfill; `:170` asserts **2** rows via `--full`. The happy path lands.

**The write path, traced:**
1. `TeleframeServiceProvider.php:329-338` wraps the page as `['_'=>'messages.messages','messages'=>[…],'chats'=>[],'users'=>[]]` and calls `UpdateIngestor::ingest()`.
2. `UpdateIngestor::ingest()` `:253` → `DB::transaction(ingestImpl)`.
3. `ingestImpl` `:322-325` — `messages` is a list → **`writeEnvelope()`** `:700`.
4. `writeEnvelope` `:714-717` — per item, `_` ∈ `MESSAGE_CTORS` (`:102`) → **`writeMessage()`** `:350`.
5. `writeMessage` `:386` — **`DB::table('tf_messages')->updateOrInsert(['account_id'=>…,'id'=>…], $fill)`** ← **the exact line where a fetched message becomes durable.** `:398-401` then re-reads it and **throws** if absent — a self-check that cannot silently pass.

**Therefore the "returned 5, did not land" claim has NO code explanation on the ingest side.** INFERRED reading: those 5 messages came from an **ad-hoc direct `$scope->getHistory($peerWithHash, 5)` probe** — the ledger itself separates it from the backfill runs (`verbatim-goals.md:3789-3791` vs `:3794`), and **no recorded backfill run ever reported `messages > 0`**. Every recorded run ended `messages:0, status:dead, reason:fetch_failed` — i.e. **the ingester was never reached, because the fetch never succeeded.** The "did not land" half of that sentence is a misattribution of a Q1 failure to Q4.

**The one real live-only drop risk I found (INFERRED, not the reported cause):** `writeChildrenFromCatalog` `:466` → `MirrorFactWriter::write()`, which **re-raises any `QueryException` that is not FK / NOT NULL / unknown-column** (`:191-192`). Such a raise aborts `ingest()`'s transaction → rolls back the whole 100-message batch → provider `:339` swallows → `stored:0` discarded. Nothing observed confirms this fired, but it is the only path by which a *successful* fetch could silently write nothing. Cheap hardening: read the ingester's return value (fix Q2.3) — which makes this visible for free.

---

## Q5 — RANKED FIX LIST

Ranked by **(unblocks acceptance) × (blast radius) × (cheapness)**.

### 🥇 #1 — Resolve a bare `--peer=<id>` to a peer carrying `access_hash`, or refuse it loudly
- **File:** `src/Laravel/Console/BackfillCommand.php:112-115` (collector) and `:269` (`$target` resolution); optionally `src/Core/Services/UserAccountScope.php:569-571`.
- **Why first:** it is the **single** blocker on the acceptance criterion. `--full` already carries hashes (`BackfillCommand.php:153`), the read path is proven, and the write path is proven. Fix this one thing and `tf_messages` becomes non-zero. Every other fix only makes a *different* failure legible.
- **Blast radius:** one command file. Must be **additive for array peers** (`HistoryIngestContractTest.php:91,122` assert byte-identical pass-through) and must **not** add a network call inside `normalizePeer()`.
- **Cheapest honest form:** resolve from the shipped mirror (`tf_channels.access_hash` / `tf_chats.access_hash` / `tf_users_access_hash.access_hash`); if no hash is found, **fail with a named error before any request is spent** and tell the operator to use `--full`. Cost: ~0 requests.
- **Unblocks:** `HistoryIngestContractTest::test_a_bare_numeric_peer_never_reaches_the_wire_without_an_access_hash` (currently skipped) goes green.

### 🥈 #2 — Stop discarding the exception (worker) **and** the write result (provider + command)
- **Files:** `BackfillWorker.php:117,122`; `TeleframeServiceProvider.php:339`; `BackfillCommand.php:275-277` (+ output line `:286-293`).
- **Why second:** zero acceptance impact, but it is the difference between *"this problem is solved"* and *"the next problem is diagnosable in 5 minutes instead of 3 sessions."* Two swallows in two layers, one of them (`stored`) already computed and thrown away.
- **Blast radius:** must update `tests/Backfill/BackfillWorkerTest.php:101` and `tests/Console/BackfillCommandTest.php:107` in the same change (both pin current shape). **Zero regex.**

### 🥉 #3 — Make the mirror counter table-scoped and un-missable
- **File:** `src/Laravel/Console/BackfillCommand.php:544-546` (+ return shape at `MirrorResultIngester.php:99`, `MirrorIngesterFactory.php:250-255`).
- **Why third:** pure honesty, no acceptance impact, **zero test breakage** (no test pins that line). Cheap: print `rowsByTable` so `inserted:100` becomes `inserted:{tf_saved_dialogs:100}`.
- **Also:** correct the FALSE ledger claim in `.brain/verbatim-goals.md:3809-3811` — stale ledger entries are themselves a finding.

### 4 — Un-skip and re-arm the two contract tests
`HistoryIngestContractTest:185` and `:265` become green with #1 and #2 respectively. They are the repo's own executable specification; they should be the exit criterion, not a `composer verify` afterthought.

### 5 — Investigate `--full` dying in `StreamSocket: EOF while reading` (`verbatim-goals.md:3807`)
Real, unaddressed, and it blocks the *practical* path to full history. INFERRED transport-level; needs its own diagnosis lane. **Not** in scope for the fixes above.

---

## THE ONE FIRST MOVE

> **Resolve or refuse the bare `--peer` in `BackfillCommand.php:112-115` / `:269`, reading the hash from `tf_channels`/`tf_chats`/`tf_users_access_hash` and failing with a named reason when absent — then run `HistoryIngestContractTest`, whose `:185` skip exists precisely to certify this.**

It is the only item on the list that moves `SELECT COUNT(*) FROM tf_messages` off zero. The ingest path is already proven by green tests; #2 and #3 buy diagnosability, not rows.

---

## CONSTRAINTS HONOURED

- ✅ No live Telegram, no socket, no `.env` read, no artisan run.
- ✅ `vendor/bin/phpunit` only (sqlite `:memory:`), both runs behind `timeout -k 5 300`.
- ✅ **No file edited, nothing committed, nothing pushed.** No probes written to `/tmp` — the question was answerable entirely by reading plus two fake-only suites.
- ✅ **Zero-regex compliance:** every proposed fix uses `instanceof`, `str_contains`, `sprintf`, or array access. **None requires `preg_*`.** None touches `src/Core/` or `src/Teleframe/` with regex.
- ✅ Read-only throughout; all findings carry `file:line`.
