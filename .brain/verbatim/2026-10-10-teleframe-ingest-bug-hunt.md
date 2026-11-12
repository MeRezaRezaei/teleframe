You are an L3 read-only bug-hunt lane (child level: L3) working in the repo /home/me/Documents/projects/teleframe on branch `main`. The worktree is DIRTY and ~25 other lanes are editing concurrently.

## ABSOLUTE RULES (violating any = failure)
- NEVER edit, create, stage, commit, revert, stash, or checkout ANY file. Read-only lane.
- NEVER run database migrations. NEVER run `php artisan teleframe:*`. NEVER write to a database.
- Only read files and run read-only shell inspection.
- BOUND every shell command: `timeout -k 5 <secs> <cmd>`. Use 10-40s for reads/searches.
  Exit code 124 is a NAMED FAILURE you must report explicitly — never silently retry and never hide it.
- Do not run `git add`, `git commit`, `git checkout`, `git stash`, `git restore`, `git reset`.

## YOUR SLICE: the Ingest half ONLY
Files (read them IN FULL, not excerpts):
- src/Teleframe/Ingest/UpdateIngestor.php  (1238 lines — read all of it)
- src/Teleframe/Ingest/PtsWatermark.php
- src/Teleframe/Ingest/TtlJanitor.php
- src/Teleframe/Ingest/UpdateRoutingCache.php
- src/Teleframe/Ingest/SafeDelete.php
- src/Teleframe/Ingest/IdentityLock.php
- src/Teleframe/Ingest/RouteIdempotency.php
- src/Teleframe/Schema/Mirror/MirrorFactWriter.php (1652 lines) — the value-degradation path
Also consult related files when the code points at them: src/Teleframe/Ingest/MirrorUpdateIngester.php,
src/Teleframe/Ingest/EntityAggregator.php, src/Teleframe/Ingest/PayloadWalker.php, src/Teleframe/Ingest/SelfOriginatedClassifier.php,
and any Ingest-related console commands under src/Laravel/Console/ (look for ingest, gate, tstore, backfill).

NOTE: the line numbers given below are LEADS from the caller, not verified facts. VERIFY each one yourself before
reporting anything about it — the tree is dirty and other lanes may have shifted lines. Quote the real code you read.

## WHAT TO HUNT (in this priority order)

1. ATOMICITY. Per the caller's lead, around `UpdateIngestor.php:818-821` a key's children are PURGED and REWRITTEN on
   every write. Verify this and find:
   - the exact transaction boundary: does purge + rewrite genuinely happen inside ONE DB transaction? Look for
     DB::transaction / beginTransaction / commit / rollBack and check the actual nesting — a purge done outside the
     transaction (or in a separate connection) is the defect.
   - any window where a crash/exception mid-rewrite leaves a partially purged key (children gone, parent present,
     or vice versa).
   - whether ANY statement between purge and rewrite is non-transactional (e.g. a cache write, a Redis op, a model
     event, an afterCommit hook) that could leave the two stores inconsistent.
   - whether the transaction is nested/entered more than once (savepoint semantics on MySQL vs Postgres).

2. IDEMPOTENCY / REPLAY. What happens if the SAME update is ingested twice, or two updates arrive OUT OF ORDER (pts
   going backwards)? Specifically:
   - `UpdateDedup` has a 1-hour TTL (lead: src/Teleframe/Bus/UpdateDedup.php:20). Is there any correctness
     dependency on that dedup that OUTLIVES the 1-hour TTL? i.e. does some invariant silently depend on dedup
     suppressing a repeat that will no longer be suppressed after an hour?
   - `PtsWatermark` (lead: src/Teleframe/Ingest/PtsWatermark.php:16) has a ~30 day retention. Find every place a
     correctness decision is made by COMPARING against the watermark, and ask: what happens when the watermark row
     is ABSENT (expired, or never written)? Does the code distinguish "no watermark yet" from "watermark is old"?
     If it conflates them, a >30-day-old account silently gets the wrong behaviour. Prove the trigger concretely.

3. ERROR SWALLOWING / SILENT DATA LOSS. `MirrorFactWriter.php` (lead: line ~349) degrades rows per-row via a constant
   like `VALUE_NOT_STORABLE_MYSQL_CODES`. Enumerate EVERY MySQL error code in that list, and for each one state
   precisely what data is silently lost. Is a length-overflow (1406 Data too long / 1265 Data truncated for column)
   among them? Should it be? A length overflow means a REAL value was truncated or the row vanished — argue
   whether silently skipping it is correct or is data loss with no counter, no log, no metric.
   Also find: is a skipped row counted ANYWHERE (a counter, a metric, a log line, a dead-letter, an event)? If a row
   is dropped and nothing records it, that is a HIGH finding — the caller specifically asked for this.

4. KEY DERIVATION. `tf_messages` is keyed `(account_id, peer_type, peer_id, id)` because Telegram numbers messages
   per chat (lead: UpdateIngestor.php:590-604 — VERIFY it). Find any OTHER table or write path that is keyed on a
   NON-UNIQUE SUBSET — i.e. a unique index or upsert that omits a column Telegram actually scopes by, so two
   different entities collide onto one row. Check every upsert/insertOnConflict/updateOrCreate/firstOrCreate in
   UpdateIngestor.php and MirrorFactWriter.php and the migrations in src/Laravel/Migrations/ that define the unique
   indexes for these tables. Report any index whose column set is narrower than the natural key.

5. BACKPRESSURE. Any unbounded in-memory buffering while the DB is slow (arrays/collections that grow per update
   with no cap and no flush). Any place a REJECTED or LOST update is not counted anywhere.

## METHOD (required)
- For each candidate defect, build a CONCRETE failure scenario: a specific sequence of operations that triggers it.
- TRY TO REFUTE each suspicion by reading further — look for a guard, an early return, a transaction wrapper, a
  caller-side check, or a test that shows it is handled. Read the relevant tests under tests/Ingest/ and tests/ if
  they exist; a test that asserts the safe behaviour is a refutation, and you MUST report it.
- Report ONLY defects with a reachable trigger. Do not report style, naming, or "consider refactoring".
- NEVER invent a defect. If you are not sure, label it SUSPECTED and state your confidence and exactly what you
  tried to refute. A wrong "CRITICAL" is far worse than an honest "MEDIUM, could not refute".

## ALREADY RULED OUT (do not redo)
A repo-wide `grep -rn 'preg_' src/Teleframe/` found only 3 hits, all inside COMMENTS:
- src/Teleframe/Ingest/MessageSearchIndexer.php:92 (comment)
- src/Teleframe/Store/Backup/PeerTarget.php:32 (comment)
- src/Teleframe/Warm/WarmLedger.php:171 (comment)
So the zero-regex rule is currently CLEAN for src/Teleframe/**. You may spot-check but do not spend effort there.

## RETURN FORMAT (your final message — this is what the parent reads)
A numbered findings list. For each:
- SEVERITY: CRITICAL / HIGH / MEDIUM / LOW
- `file:line` (REAL line numbers you verified, using absolute paths under /home/me/Documents/projects/teleframe)
- ONE-Sentence defect statement
- Concrete trigger (the exact sequence that makes it happen)
- Confidence + EXACTLY what you tried to refute (which guard/test/caller you read)
Then a section titled "RULES OUT" listing what you checked and found CORRECT, with the file:line evidence.
Quote real code lines for every finding. If you find nothing real, say so plainly — an empty findings list with a
well-evidenced RULES OUT section is an acceptable and honest result. Do not pad.

I'll start by reading the core files in my slice.

Now the MirrorFactWriter — reading in full.

Now let me verify the key claim about lone updates landing on `(0,0)`.

I have enough verified evidence. Here is my report.

---

# FINDINGS

## 1. SEVERITY: CRITICAL
**`/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php:819-835`** (+ `:523`, `:1125-1134`; key at `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php:45`)

**Defect:** Every *standalone* (non-container) update is written to `tf_updates` primary key `(account_id, 0, 0)`, and `deleteUpdateChildren()` then **actively deletes all 14 child tables for that key**, so each new standalone update destroys the previous one's fact row *and* every child fact it wrote.

Verified code:
```php
// UpdateIngestor.php:819-835
private function writeUpdate(array $payload, int $accountId, string $ctor, int $seq = 0, int $position = 0): Model
{
    $key = ['account_id' => $accountId, 'seq' => $seq, 'position' => $position];
    ...
    DB::table('tf_updates')->updateOrInsert($key, $row);
    $this->deleteUpdateChildren($key);
    $this->writeUpdateChildren($payload, $key);
```
```php
// UpdateIngestor.php:523  (ingestImpl — the `str_starts_with($ctor,'update')` branch)
return $this->writeUpdate($payload, $accountId, $ctor);   // $seq=0, $position=0
```
```php
// 2026_09_14_200030_create_tf_updates_tables.php:45
$table->primary(['account_id', 'seq', 'position']);
```

**Concrete trigger:**
1. `$ingestor->ingest(['_'=>'updateNewMessage','message'=>['_'=>'message','id'=>1,'peer_id'=>[…]],'pts'=>100,'pts_count'=>1], 7)` → key `(7,0,0)`, writes `tf_updates_pts`, `tf_updates_pts_count`, `tf_updates_message`.
2. `$ingestor->ingest(['_'=>'updateUserTyping','peer_id'=>[…]], 7)` → key `(7,0,0)` again → `updateOrInsert` overwrites the `updateNewMessage` row, and `deleteUpdateChildren()` (UpdateIngestor.php:1127-1133) issues `DELETE FROM tf_updates_pts/pts_count/message/… WHERE account_id=7 AND seq=0 AND position=0`.
3. Result: `tf_updates` holds exactly one row per account, and its children hold only the most recent update's facts.

This is a strict superset of the plain "key too narrow" defect: the purge makes it *destructive*, not merely colliding. It is not speculative — the repo itself documents and measured the collision at `/home/me/Documents/projects/teleframe/src/Teleframe/Handler/UpdateDispatcher.php:448-452`:
> "the standalone (non-container) write path calls `UpdateIngestor::writeUpdate($payload, $accountId, $ctor)` with the default `$seq = 0, $position = 0` … so EVERY standalone update of a given (account, constructor) is stored at the SAME key `(account_id, 0, 0)`. Verified by execution: two distinct `updateUserStatus` events both yield `7-0-0`."

That comment stops at the *collision*; the purge at `UpdateIngestor.php:834` makes it a **deletion of the previous update's children**, which the comment does not mention.

**Confidence: HIGH.** Refutation attempts: (a) I read `ingest()` (`:443`) and `ingestBatch()` (`:461`) — both wrap in `DB::transaction`, but nothing in the transaction prevents two *successive* ingests sharing a key. (b) I checked the whole class for a guard on `$seq === 0` — none. (c) I read `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php` in full: every multi-update assertion uses a container with an explicit `seq` (900/901/902/950), so no test ever asserts two standalone updates coexist — the tests exercise only the container path, exactly as UpdateDispatcher.php:456-457 warns.

## 2. SEVERITY: HIGH
**`/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php:1037`**

**Defect:** The entire `updates.getDifference` family has **no top-level `seq` field**, so `$payload['seq'] ?? 0` yields `0` for every member of every difference page — successive gap-recovery pages write to, and purge, the same `(account_id, 0, position)` keys.

```php
// UpdateIngestor.php:1037
$seq = (int) ($payload['seq'] ?? 0);
```
Verified against the shipped scheme, `/home/me/Documents/projects/teleframe/schema/sources/TL_telegram_v227.tl:478`:
```
updates.difference#f49ca0 new_messages:Vector<Message> new_encrypted_messages:Vector<EncryptedMessage> other_updates:Vector<Update> chats:Vector<Chat> users:Vector<User> state:updates.State = updates.Difference;
```
No `seq` member. Same for `updates.differenceSlice` (:479), `updates.channelDifference` (:761). Only `updates#74ae4240` (:486) and `updatesCombined#725b04c3` (:485) carry a real `seq`.

**Concrete trigger:**
1. `updates.getDifference(pts=P)` → `updates.difference` with `other_updates = [A, B]` → rows `(7,0,0)`, `(7,0,1)`.
2. `updates.getDifference(pts=P')` → `other_updates = [C, D, E]` → rows `(7,0,0)`, `(7,0,1)`, `(7,0,2)`.
3. Steps 1's rows A and B are overwritten *and* their children purged by step 2's `deleteUpdateChildren`. `tf_updates` retains only the last page fetched.

Note `updates.difference`'s `new_messages:Vector<Message>` is also **never walked** by `writeUpdateContainer` — only `$payload[$field]` (`other_updates`) is read at `:1035` — so every message returned by `getDifference` is silently dropped on this path.

**Confidence: HIGH.** The class docblock at `UpdateIngestor.php:1024-1027` acknowledges the `seq === 0` behaviour ("so it reads as 0") but not its consequence. I found no guard, and no caller-side check.

## 3. SEVERITY: MEDIUM
**`/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/SafeDelete.php:247`** (reached from `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php:872`)

**Defect:** `MessagesDeleted` is dispatched **inside** the ingest transaction, unlike `UpdateStored` which is correctly deferred until after commit.

```php
// UpdateIngestor.php:443-448
$root = DB::transaction(fn (): ?Model => $this->ingestImpl($payload, $accountId, $ctor));
if ($root !== null) {
    $this->events?->dispatch(new UpdateStored($root, $accountId));   // AFTER commit — correct
}
```
```php
// UpdateIngestor.php:872 (inside writeUpdate, inside the transaction)
$this->applyDeleteSideEffect($payload, $accountId, $ctor);
   → SafeDelete::deleteMessages() → SafeDelete.php:246-252 if ($deleted > 0) { $this->events?->dispatch(new MessagesDeleted(...)); }  // BEFORE commit
```

**Concrete trigger:** `ingestBatch([updateDeleteMessages(valid, peer P, ids [5]), updateNewMessageForUnknownAccountId])`. Payload 1 purges message 5 and dispatches `MessagesDeleted`. Payload 2's `DB::table('tf_updates')->updateOrInsert(...)` at `:830` raises the FK to `telegram_accounts` → the whole transaction rolls back → message 5 is **restored**, but every `MessagesDeleted` listener has already run.

**Confidence: MEDIUM** (mechanism verified, blast radius currently narrow). I grepped for in-repo listeners of `MessagesDeleted` — there are **none** outside `SafeDelete` and `tests/Ingest/SafeDeleteTest.php`, so today the practical impact is zero inside this repo. It is still a public extension seam and the asymmetry with `UpdateStored` (deferred) vs `MessagesDeleted` (not) is a real inconsistency. I report it rather than suppress it because the class's own docblock at `UpdateIngestor.php:846-857` reasons explicitly about exactly this ordering hazard for the delete path.

## 4. SEVERITY: HIGH
**`/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php:120-122`** (+ `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php:1234-1237`, `:731-733`)

**Defect:** `UpdateIngestor` is constructed with **no logger**, so every clue — including `valueClues` from a MySQL `1406 Data too long` / `1265 Data truncated` — is discarded with no ledger row, no log line, no metric and no event.

```php
// TeleframeServiceProvider.php:120-122
$this->app->singleton(UpdateIngestor::class, static fn ($app): UpdateIngestor => new UpdateIngestor(
    events: $app->make(Dispatcher::class),      // logger: NOT passed
));
```
```php
// UpdateIngestor.php:1234-1237
private function clue(string $message): void
{
    $this->logger?->notice($message);   // no-op: $this->logger is null in production
}
```
The provider *does* correctly bind `LoggerInterface` (`:158`, `:293`) — it simply never hands it to this class.

**Concrete trigger:** `$client->ingest(['_'=>'message','id'=>9,'peer_id'=>['_'=>'peerUser','user_id'=>5],'message'=>str_repeat('é', 50000)], 7)` on a MySQL host whose `tf_messages.message` column is still `VARCHAR(n)`. `MirrorFactWriter::write()` catches driver code 1406 at `MirrorFactWriter.php:732-756`, returns it in `valueClues`, `UpdateIngestor::writeChildrenFromCatalog()` forwards it at `:731-733` into `clue()` — and it evaporates. `TfIngestClue::recordReport()` is **not** called anywhere on this path (callers are only `MirrorIngesterFactory.php:492`, `BackfillCommand.php:944`, `IngestGateCommand.php:110`).

**Confidence: HIGH.** This directly answers the caller's question "is a skipped row counted ANYWHERE": on the mirror bus path **yes** (`MirrorIngesterFactory::recordClues()` in a `finally`, outside the transaction, `MirrorIngesterFactory.php:176-186`); on the `Teleframe::ingest()` / `Teleclient::ingest()` / `Teleframe::ingestResponse()` path **no**. Those are the documented public entry points (`docs/ingest.md:26`, `docs/usage/app-framework.md:28`) and the `IngestConsumer` fallback branch (`IngestConsumer.php:471`). Refutation attempted: I grepped every `new UpdateIngestor` — only the provider and tests; no decorator injects a logger.

## 5. SEVERITY: MEDIUM
**`/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/PtsWatermark.php:29-35` + `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/MtprotoChunkFetcher.php:45-48`**

**Defect:** "watermark absent" (30-day TTL expiry, `PtsWatermark.php:18`) is conflated with "watermark unknown", and the fallback requests `getDifference` at the **current** pts — yielding an empty chunk — so `teleframe:ingest:gate` reports `Integrity OK` having verified zero facts.

```php
// PtsWatermark.php:31-35   (key expired or never written)
$raw = $this->redis->hgetall(self::stateKey($accountId));
if ($raw === [] || !isset($raw['pts'])) { return null; }
```
```php
// MtprotoChunkFetcher.php:45-48
$params = [
    'pts'  => $priorState['pts']  ?? $state['pts'],   // falls back to the CURRENT pts
    'date' => $priorState['date'] ?? $state['date'],
    'qts'  => $priorState['qts']  ?? $state['qts'],
];
```
`MirrorChunkSync.php:53-54` calls `getState()` first, so `$state['pts']` is the server's current value. Telegram then replies `updates.differenceEmpty` → 0 rows, 4 empty clue buckets → `IngestGateCommand.php:257-261` prints `Integrity OK — full schema is correct for this chunk; watermark persisted.` and returns `SUCCESS`, then re-persists the watermark at `:254`.

**Concrete trigger:** run `php artisan teleframe:ingest:gate 7`, then do not run it for 31 days for account 7. Redis expires `tg:pts:7` (`PtsWatermark.php:56`). Next run: `$prior === null` (`IngestGateCommand.php:94`), empty chunk, green verdict, watermark restored. The operator's own gate — the one whose stated purpose (`IngestGateCommand.php:25-31`) is "if we can ingest the big update the full schema is correct" — now proves nothing.

**Confidence: MEDIUM-HIGH on mechanism, MEDIUM on defect.** I checked for a refutation and found only a cosmetic one: the table row `['prior pts', $prior['pts'] ?? '—']` (`IngestGateCommand.php:119`) prints an em-dash, but it is not read by the exit condition and nothing gates on it. I found no test asserting a `null` watermark produces a non-empty fetch — `tests/Ingest/PtsWatermarkTest.php` covers only monotonicity and expiry of the channel map.

---

# RULES OUT (checked, found correct — with evidence)

**Purge + rewrite IS inside one transaction.** `ingest()` wraps `DB::transaction` at `UpdateIngestor.php:443`; `ingestBatch()` at `:461`; `ingestResponse()` delegates to `ingest()` at `:492`. `ingestImpl()` is `private` and has no other caller. `writeUpdate()`'s `updateOrInsert` (`:830`), `deleteUpdateChildren()` (`:834`) and `writeUpdateChildren()` (`:835`) all run on `DB::table()` — the same default connection the transaction was opened on. No savepoint anomaly: no nested `DB::transaction` inside `UpdateIngestor`.

**`MirrorFactWriter` runs on the transaction's connection too.** `UpdateIngestor.php:711` passes `DB::connection()`, matching `DB::transaction`'s default connection. `MirrorChunkSync.php:63` passes the same `$db` it opened `$db->transaction` on.

**`tf_messages` key derivation is correct.** `UpdateIngestor.php:615-620` upserts on `['account_id','peer_type','peer_id','id']`, matching the DDL and the comment's reasoning (`:601-614`). The re-read at `:639-643` carries the same peer pair. `SafeDelete`'s predicate (`SafeDelete.php:194-198`) is peer-scoped too.

**`tf_updates_*` purge list is COMPLETE.** `UPDATE_CHILD_TABLES` (`UpdateIngestor.php:178-193`) names 14 tables; the migration created 17. The three extras — `tf_updates_channel`, `tf_updates_chat`, `tf_updates_user` — are dropped by `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:245-246`, and their values are folded onto the parent as columns via `UPDATE_FOLDED_SCALARS` (`UpdateIngestor.php:297`). `tf_updates_from` is correctly retained and correctly purged. No stale-child leak here.

**No unbounded buffering.** `writeMessage`'s `$rows` is bounded by the catalog's child set per message; `MessageSearchIndexer::index()` builds `$rows` capped at `MAX_TOKENS = 2048` (`MessageSearchIndexer.php:230`) and logs on truncation (`:391-401`); `ingestBatch`'s `$roots` is bounded by the caller's iterable. `TtlJanitor`'s sweep list is empty by design (`TtlJanitor.php:24-29`), so it cannot run away.

**Value-degradation codes are precisely enumerated and length-overflow IS covered — deliberately.** `VALUE_NOT_STORABLE_MYSQL_CODES = [1265, 1364, 1366, 1406]` (`MirrorFactWriter.php:351`), matched on `errorInfo[1]` with a load-bearing `is_int` guard (`:1586`), plus Postgres SQLSTATE `22001` (`:374`, `:1592`). `1265 ER_WARN_DATA_OUT_OF_RANGE` ("Data truncated for column") and `1406 ER_DATA_TOO_LONG` are **both present** and the docblock at `:337-342` states why leaving either out re-arms the same defect. SQLite has no arm and cannot have one (`:363-370`). A 1406 is therefore *not* silently stored-truncated — the whole statement is skipped, which is the right direction.

**A value-degraded row is not counted as `inserted`.** `$inserted++` sits at `MirrorFactWriter.php:719`, inside the `try` and *above* the `catch` at `:721`, so a degraded row never reaches it. Correct, and it protects the one consumer that acts on it (`MirrorUpdateIngester.php:86`).

**Value-degraded rows DO reach the ledger on the mirror bus path.** `MirrorIngesterFactory.php:152-155` accumulates the report and `:176-186` writes it in a `finally`, outside the transaction, on the same connection. `hasClues()`/`recordClues()` are `MirrorIngesterFactory.php:487-509`. This is a proper RULES OUT — the gap is only on the `UpdateIngestor` path (finding 4).

**`UpdateDedup` is dead code — no correctness depends on it.** `UpdateDedup` (`src/Teleframe/Bus/UpdateDedup.php`) is referenced only by itself and `tests/Bus/UpdateDedupTest.php`. Nothing in the ingest path calls `seen()`/`mark()`. Therefore no invariant can silently depend on its 1-hour TTL. Replay convergence is carried instead by `upsert()` on the real primary key (`MirrorFactWriter.php:1435`) and `updateOrInsert` on the curated path — neither time-bounded.

**`tf_messages_service` is correctly excluded from `message`/search-index writes.** `UpdateIngestor.php:597-599` and `:628-630` both gate on `$table !== self::TF_MESSAGES_SERVICE`, with the failing symptom documented at `:585-596` and the gate test named at `:550`.

**The `??=` short-circuit class of bug is fixed.** `writeEnvelope()` (`:1105-1106`) and `writeUpdateContainer()` (`:1051-1052`) both call the writer unconditionally and only short-circuit the *assignment*, with the regression pinned by `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:472-495` (`test_every_container_member_is_written_not_only_the_first`).

**`PtsWatermark::touchChannel` is genuinely monotonic** (`PtsWatermark.php:67-69`, early return when the current value is `>= $pts`), asserted by `tests/Ingest/PtsWatermarkTest.php:42-47`.

**Nothing is lost on the delete side-effect path.** `SafeDelete::deleteMessages()` purges both parents, 38 children, `tf_messages_media` via its correctly-named prefixed columns (`:220`), and the search tokens via the writer's own inverse (`MessageSearchIndexer::forgetMany()`). A never-mirrored id is a deliberate no-op (`SafeDelete.php:180-184`, pinned by `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:195-204`).

**No new `preg_*` in the slice.** Spot-checked the eight assigned files plus `MirrorFactWriter.php`, `IngestConsumer.php`, `UpdatePollerService.php`, `MirrorIngesterFactory.php`, `UpdateDispatcher.php` — no hits outside the three comment lines already ruled out.

**No command timed out.** Every shell command was bounded with `timeout -k 5` (10–40 s); no exit 124 occurred.
