L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. NARROW SCOPE — price exactly THREE questions. Be fast and decisive; do not explore beyond them.

CONTEXT: two prior waves found these defects. An earlier options lane died before delivering. The full finding ledger is at `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md` — read ONLY the "LANE 2: Ingest+Bus (f3b4e2dd)" section (~20 lines) plus any specific line the questions below name. Do not read the whole 509-line ledger.

FINDINGS TO PRICE:
- **B2** `src/Teleframe/Ingest/UpdateIngestor.php:523,830-835` — every standalone update (no seq/position in the payload) writes `tf_updates` with key `(account_id, 0, 0)` and UNCONDITIONALLY purges the previous one's 14 child tables (`:834`). Triggered by ordinary traffic (a contact goes online). Only ONE standalone update survives per account at any moment.
- **B1** `src/Teleframe/Bus/IngestConsumer.php:593-604` — `pendingTotal()` reads `array_key_last($summary)`, which on a real XPENDING reply `[count,min,max,{consumer:n}]` is the CONSUMERS MAP, never the count. So it returns 0 → `return []` at :328 → `reclaimStalePending()` / `xautoclaim()` NEVER RUNS. The buggy fallback returns 0 for 0 AND 1 consumer, so reclaim fails PRECISELY in the single-crashed-process case.
- **B5** `src/Teleframe/Bus/IngestConsumer.php:451-461` — the routed branch is OUTSIDE the try/catch that feeds `strike()`; `xadd` at :452 precedes the risk, `ack` at :460 does not. So a throwing `onRouted` (proven to throw — UpdateDispatcher.php:174 logs, dead-letters, then `throw $e`) escapes `handleEntry` → escapes the `consumeOnce()` foreach at :300-304 → the REMAINING ENTRIES ACROSS ALL THREE BATCHES ARE NEVER READ, and the entry is never acked or dead-lettered. It becomes a permanent hot crash-restart loop.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB, never open a network connection. READ-ONLY. Only read + bounded probes in /tmp. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report. Do NOT run the test suite.

QUESTION 1 — B2. What SHOULD the key be? Enumerate the real Telegram standalone update types that arrive without `seq`/`position` in the payload. Read `src/Schema/schema/sources/api_full.tl` (layer 227) — find the `updates.difference` constructor and list which members are present on a standalone update. Then state, for each standalone type, what a correct collision-free deterministic key looks like. Then compare: (a) a deterministic hash of the payload, (b) a monotonic per-account sequence the engine assigns, (c) do not write standalone updates to `tf_updates` at all — give them their own table or skip the fact row and keep only the child rows. For each: what breaks if the SAME update legitimately arrives twice? Which is correct given the docs state `tf_messages` is the truth and `tf_updates` is the update-fact spine?

QUESTION 2 — B1. Enumerate the options: (a) fix `pendingTotal()` to read index 0 of the summary (and the extended form's count slot); (b) switch to a reclamation strategy that does not depend on XPENDING shape at all (e.g. re-read from a stored last-id, or XAUTOCLAIM with min-idle-time only); (c) both. Verify against the real driver: read `vendor/laravel/framework/src/Illuminate/Redis/Connections/PhpRedisConnection.php` and the predis command classes for XPENDING. **A prior lane measured that on a real Redis 8.0.5 the current `xautoclaim` argv comes out as `["s","g","c1","0","0-0","COUNT","COUNT"]` => `ERR COUNT must be > 0` — so the malformed-argv bug is INDEPENDENT of the wrong-slot bug. Both must be fixed together or the fix turns a silent no-op into a hard exception.** Confirm or refute that from the source, then price fixing both.

QUESTION 3 — B5. Options: (a) move the routed branch INSIDE the existing try/catch so it gets strike accounting, a cap, and a dead-letter; (b) ack-then-forward (at-most-once) instead of forward-then-ack; (c) wrap the whole per-entry body so one poison entry cannot abort the batch, and continue the foreach. Which is correct given the bus contract is at-least-once and the entry is already in the PEL? Note that `teleframe:ingest` has no catch anywhere (DaemonCommand.php:288 catches), so today this is a crash-restart loop, not a stall.

FOR EACH QUESTION: give 2+ concrete options including status quo; VERIFY feasibility by quoting the actual source lines; state cost (files/lines, migration needed?, coordinated deploy?, what breaks half-done); state WHAT IT MAKES WORSE; give a recommendation plus the early signal that would prove it wrong; and state which options MUST ship together.

RETURN: a compact brief, one section per question, in that format. Mark UNVERIFIED claims explicitly. Do not invent an API.

I'll start by reading the specified ledger section and the three source regions.

## Q1 — B2: standalone updates collapse to key `(account_id,0,0)` and purge their predecessor

### The verified shape of the defect

`src/Teleframe/Ingest/UpdateIngestor.php:523` routes any `update*` ctor to `writeUpdate()`, whose signature defaults `$seq = 0, $position = 0` (`:822`). `:830-835` then does, in one transaction:

```php
$key = ['account_id' => $accountId, 'seq' => $seq, 'position' => $position];
DB::table('tf_updates')->updateOrInsert($key, $row);
$this->deleteUpdateChildren($key);   // 14 tables, WHERE account_id/seq/position
$this->writeUpdateChildren($payload, $key);
```

DDL (`src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php:40-47`): `$table->integer('seq')`, `$table->smallInteger('position')`, `NOT NULL`, `primary(['account_id','seq','position'])`. No unique index beyond the PK, no `seq===0` guard anywhere in the class (confirmed by the class-wide absence; `deleteUpdateChildren` at the end of the class filters on the same three columns).

### The container path is fine — that is why tests pass

`writeUpdateContainer()` (`:1033-1063`) threads `$seq = (int)($payload['seq'] ?? 0)` and an incrementing `$position` per member, so every member of a multi-update container gets a distinct key. Standalone writes never pass either argument.

### Which updates actually arrive standalone

`api_full.tl:314-373` — **160 `Update` constructors; 145 carry no `pts`, 146 no `pts_count`, and none carries `seq` or `position`** (`seq`/`position` are engine-invented names, not TL members). Only the container (`updates.State`, `:478`) has `seq`. The three `updates.Difference` members (`:477-480`) also have **no `seq`** — `updates.difference#f49ca0` is `new_messages / new_encrypted_messages / other_updates / chats / users / state`, so every `getDifference` page also lands on `(account_id,0,0)` and destroys the previous page's fact row and all 14 children. Ledger H3 says the same at `UpdateIngestor.php:1037`.

Grouping the 160 by what a deterministic key could be built from:

| Group | Example ctors (`api_full.tl` line) | Distinguishing material |
|---|---|---|
| **Self-identifying** | `updateMessageID#4e90bfd6 id+random_id` (:315), `updateBotCallbackQuery` (:352), `updateMessagePoll poll_id` (:357), `updateBotPrecheckoutQuery query_id` | a Telegram-assigned unique id |
| **Object-identifying** | `updateNewMessage message:Message` (:314), `updateNewChannelMessage` (:340), `updateChannel channel_id` (:339), `updateChatParticipantAdd/Remove/Admin` (:327-328,:344) | `message.id`, `channel_id`, `user_id`, `version` |
| **pts-bearing only** | `updateDeleteMessages` (:316), `updateWebPage` (:336), `updateReadHistoryInbox` (:334), `updateFolderPeers` (:370) | `pts` + `pts_count` — monotonic per account, but shared across ctors |
| **State-shaped** | `updateUserStatus user_id+status` (:320), `updateReadMessagesContents messages[]` (:337), `updateNotifySettings peer` (:330), `updateDraftMessage` (:355) | `user_id`, `max_id`, `version` — **repeats legitimately** (online→offline→online) |
| **Field-less / non-idempotent** | `updateUserTyping user_id+SendMessageAction` (:317), `updateChatUserTyping` (:318), `updateChatParticipants` (:319), `updatePhoneCall` (:368) | `SendMessageAction` is field-less for18 of 21 ctors (`api_full.tl:548-568`) — `sendMessageTypingAction#16bf744e`, `sendMessageCancelAction`, `speakingInGroupCallAction` carry **zero members** |
| **Wholly empty** | `updateSavedGifs` (:348), `updateRecentStickers` (:349), `updateConfig` (:350), `updatePtsChanged` (:351), `updateReadFeaturedStickers` (:354), `updateFavedStickers` (:360), `updateContactsReset` (:362) | **no members at all** |

The last two rows are the whole argument: `updateUserTyping` from the same user is **byte-identical** on every occurrence, and seven ctors carry no payload whatsoever. No content-derived key exists for them.

### Options

**(a) Deterministic payload hash.** `seq = crc/hash(payload)` or a `payload_hash` column.
- Breaks on *legitimate* duplicate arrival: user types → cancels → types again. Byte-identical payloads collapse, second event is silently discarded. Same for a repeated `updateUserStatus(online)` after an `offline` arrives and the state reverts. For the 7 empty ctors it is worse than collapse — it becomes a permanent singleton.
- Breaks on *at-least-once redelivery* in the opposite direction? No — it makes redelivery idempotent, which is its one genuine win, and it preserves today's `(0,0)` idempotence property.
- Requires: migration (new `payload_hash` column) if stored, or no migration if folded into `seq`. `seq` is `integer` — a 64-bit crc truncates.

**(b) Monotonic per-account sequence the engine allocates.**
- Collision-free by construction, including for the empty and field-less ctors. Kills the purge: a new key matches zero children, so `:834` becomes14 no-op DELETEs (a real cost — 14 DELETE statements per standalone update).
- **What it makes worse: replay idempotence.** Today a bus redelivery of the same entry upserts the same `(account_id,0,0)` row and converges. With a fresh monotonic seq per arrival, every replay mints a *new* fact row. `MirrorFactWriter` convergence rides on the real PK, so a redelivered update becomes N duplicate `tf_updates` rows with N sets of children. This is the strongest argument against the bare form of (b).
- Allocation must be atomic across processes. Cheapest safe route: Redis `INCR` on a per-account counter. Gaps are harmless (uniqueness, not contiguity, is what is needed) and it avoids adding a hot DB row to a transaction that is already open at `ingest():443`. A DB-side counter row would serialise all ingest for one account.

**(c) Do not write a `tf_updates` fact row for standalone updates — keep only the children, or give them their own table.**
- The "own table" half is a straight loss against the stated contract: `docs/handlers.md:370` and `docs/usage/integration.md:844` name the DB row as the source of truth, and `tf_updates` *is* that spine. A separate table splits the spine and forces every reader to union two shapes.
- The "skip the fact row, keep children" half is worse: all 14 child tables are FK'd to `(account_id,seq,position)` on `tf_updates` (migration `:40-47` and the `2026_10_10_000100` fold), so orphan children either cannot be written or violate the constraint. It also destroys the handler-pipeline root: `handleEntry()` branches on `$root !== null` before firing `onStored` (`IngestConsumer.php:483-487`), so a null root silently skips `UpdateStored` for that entry.
- It does eliminate the purge, and it is the only option needing no migration. That is the trade.

**Recommendation: (b) with (a)'s idempotence grafted on** — allocate a monotonic per-account seq, and make the allocation content-addressed by checking a new `payload_hash` column (unique index on `(account_id, payload_hash)`) *before* allocating. If the hash already exists, return the existing row (idempotent replay); otherwise allocate the next seq and insert. This is the only option that is simultaneously collision-free, replay-idempotent, and order-stable.

**Cost.** Files: `src/Teleframe/Ingest/UpdateIngestor.php` (`ingestImpl` ~:522, `writeUpdate` ~:822, `writeUpdateContainer` ~:1033, `deleteUpdateChildren`), `src/Laravel/Models/TfUpdate.php` (`childKey()`, currently `(account_id, seq, position)`), **one new migration** (column + unique index, plus `down()`), and the `UpdateIngestor` tests. **Migration required: yes.** Coordinated deploy: **yes** — old code and new code disagree about whether `seq` is engine- or Telegram-derived; a mixed fleet writes two different key spaces into the same table. Nothing breaks half-done *silently*, but a partial deploy interleaves `(0,0)` rows with monotonic rows.

**Early signal that would prove it wrong:** after the fix, `SELECT COUNT(*) FROM tf_updates WHERE seq = 0` must stop growing **and** `GROUP BY account_id` must show more than one row per account. If `seq=0` rows keep appearing, a container-less write path was missed. If count-per-account stays at 1, the allocation is not actually monotonic (a Redis counter that resets on eviction would do exactly this).

---

## Q2 — B1: `pendingTotal()` reads the wrong slot, and the `xautoclaim` argv is independently malformed

Both claims in the brief are **CONFIRMED from source**, and they are indeed independent. Neither is a live-Redis observation.

### Bug 1 — wrong slot. CONFIRMED.

`IngestConsumer.php:593-604`:

```php
$row = $summary[array_key_last($summary)] ?? null;
if (! is_array($row)) { return 0; }
$count = $row['pending'] ?? $row[1] ?? 0;
```

`LaravelRedisAdapter::xpending()` (`:80-104`) calls `$this->connection->command('xpending', [$stream, $group])`, strips a `'message'` key, then `array_values()`. The real reply is `[count, min, max, {consumer:n}]`.

- **predis** — `vendor/predis/predis/src/Command/Redis/XPENDING.php:parseResponse()` returns literally `[$pending, $minId, $maxId, $parsedConsumers]`. Index 0 is the count; index 3 is the consumers map.
- Executed probe on the real predis-parsed shape `[70000, "…-0", "…-999", ["host-1:1234" => 70000]]`: `array_key_last` = `3`, the value *is* an array, so execution reaches `$row['pending'] ?? $row[1] ?? 0` — both miss (the consumers map is keyed by consumer *name*), yielding **0**. On `[0, null, null, []]` the same path yields **0**. Identical return for 0 and for 70000: the discriminator is exactly the case that matters.

So `reclaimStalePending()` returns `[]` at `:328` **before** `xautoclaim()` at `:338` is ever reached, on both drivers. Combined with `defaultConsumerName()` minting a per-process name (`:161-178`), reclaim fails precisely when one process has died.

The root cause is test-double infidelity, exactly as ledger C1 states: `tests/Support/ArrayRedis.php:283-296` fabricates a `['name' => 'total', 'pending' => N]` row that **no driver emits**. Any fix must correct the double first, or the three tests that pin the lie stay green.

### Bug 2 — malformed argv. CONFIRMED, and independent.

`LaravelRedisAdapter.php:116-124`:

```php
$this->connection->command('xautoclaim',
    [$stream, $group, $consumer, (string) $minIdleMs, $start, 'COUNT', (string) $count]);
```

The literal `'COUNT'` is redundant with each driver's own handling, and each handles it differently:

- **predis** — `vendor/predis/predis/src/Command/Redis/XAUTOCLAIM.php::setArguments()` splices the first 5 args, then `array_push($processed, 'COUNT', $arguments[0])` where `$arguments[0]` is now the caller's `'COUNT'`. Executed probe on the exact call: argv = **`["s","g","c1","0","0-0","COUNT","COUNT"]`** — byte-identical to the measurement quoted in the brief. This is a Redis syntax error at parse time.
- **phpredis** — `xautoclaim` is *not* in `PhpRedisConnection`'s `$commands` list (`:55-82` contains `xpending` but no `xautoclaim`), so it falls through `__call` → `parent::__call(strtolower($method), $parameters)` (`:683-685`) → `$this->client->xautoclaim(...$parameters)`. `Redis::xautoclaim` is confirmed present on the installed ext-redis 6.3.0. The 6th positional parameter is `$count`; the string `'COUNT'` casts to `0` (probe-verified), which is why the observed failure is `ERR COUNT must be > 0` rather than a syntax error.

**One-line fix for both drivers: delete the literal `'COUNT'` from the argv.** Six positional args is the correct shape for each: predis's class then inserts `COUNT` itself; phpredis receives `count = "10"`.

### Options

**(a) Fix `pendingTotal()` to read index 0** (`$count = $summary[0] ?? 0`, plus a guard for the extended form's count slot, which per `XPENDING.php::setArguments` is a separate positional layout reached only when start/end/count are all passed — not on this code path).
- ~6 lines in `IngestConsumer.php`, **no migration**, no coordinated deploy. On its own it is **actively dangerous**: it converts today's silent no-op into a live `xautoclaim` call that throws every cycle.
- What it makes worse on its own: reclaim starts firing and immediately hits bug 2.

**(b) Shape-independent reclamation** — store a last-consumed-id in PSR-16 and `XRANGE` forward, or call `XAUTOCLAIM` unconditionally without consulting XPENDING first.
- Removes the dependency on XPENDING shape entirely. But unconditional XAUTOCLAIM alone still needs bug 2 fixed, and it costs a Redis round trip on every idle pass.
- The stored-last-id variant is genuinely redundant with what `consumeOnce()` already does at `:274-284` (it reads both `>` for new and `0` for own-pending), and the own-pending read only covers *this* consumer's name — the orphan case is precisely what is missing, so a stable consumer name would also close it. That is the cheapest structural fix of all: **persist the consumer name** so the orphan is the same consumer and `XREADGROUP ... STREAMS key 0` re-delivers it with no XPENDING and no XAUTOCLAIM at all. Cost: ~10 lines + a PSR-16 key. Caveat: it only reclaims the *most recent* consumer name, so two successive crashes still strand the older tail.

**(c) Both** — fix the slot **and** the argv, in the same change, plus the test double.
- This is the only option that leaves the code working. Cost: `IngestConsumer.php` (~6 lines), `LaravelRedisAdapter.php` (1 line), `tests/Support/ArrayRedis.php:283-296` (rewrite `xpending()` to emit `[count, min, max, consumers]` — this is the step that makes the three currently-green tests fail, which is the point), and `ArrayRedis::xautoclaim()` to accept the 6-arg form. **No migration. No coordinated deploy needed** — but **the two source fixes MUST ship together**; shipping the slot fix alone converts a silent no-op into a hard per-cycle exception, and shipping the argv fix alone changes nothing observable because the gate still returns early.

**Recommendation: (c), plus the stable consumer name from (b) as a separate follow-up.** Order within the change: correct `ArrayRedis::xpending()` first, watch the three pinning tests go red, then fix `pendingTotal()` and the argv.

**Early signal that would prove it wrong:** with the double corrected, a test that seeds one pending entry under a foreign consumer name and asserts `xautoclaim` was called with `[stream, group, consumer, "60000", "0-0", "10"]` — exactly six elements. If the recorded argv has seven, the `'COUNT'` literal is still there. Second signal: the real-Redis integration test must assert the reclaim returns a **non-empty** entry list; a test that only asserts "no exception" passes today and after a broken fix.

**Adjacent, priced separately and out of scope:** `RedisStreamSink.php:31,51` trims the stream to `MAXLEN ~50000` on **every** XADD with no comparison to the group's last-delivered-id. That deletes pending-but-unacked entries and makes fixing B1 only partly effective. It is the other half of ledger H4 and should be its own goal, not a rider on this one.

---

## Q3 — B5: the routed branch sits outside the try/catch, so one poison entry aborts the batch

### Verified

`IngestConsumer.php:433-465`, the routed branch, entirely outside any `try`:

```php
$target = RouteTable::matchIn($routes, $entry['update']);   // :450 — unguarded
if ($target !== null) {
    $this->redis->xadd($target, '*', $fields, [...]);        // :452 — unguarded
    if ($this->onRouted !== null) {
        ($this->onRouted)($entry['update'], (int) $entry['account_id']);  // :457 — unguarded, throws
    }
    $forwarded++; // :459
    $this->ack($entryId);                                    // :460 — never reached
    return true;
}
```

The default branch below it (`:467-503`) *is* wrapped, and on cap reached it dead-letters **before** acking (`:495-500`). The decode-failure poison path (`:435-444`) DLs then acks.

The throw is proven: `UpdateDispatcher.php:174` calls the dead-letter seam and then `throw $e;` — the rethrow is deliberate and documented at `:167-172`.

The blast radius: `handleEntry` is called from the `foreach ($batch as …)` at `:300-304`, itself nested in `foreach ($batches as …)` at `:287`. Nothing between the throw and that loop catches. The entries remaining **in this batch and in both later batches** are never read. The offending entry stays in the PEL forever — never acked, never dead-lettered, no strike recorded. It is re-delivered by `XREADGROUP ... 0` on every cycle, throws every cycle, and re-blocks the same entries every cycle. `teleframe:ingest` has no catch of its own (`DaemonCommand.php:288` is the daemon's catch), so this is a hot crash-restart loop, not a stall. Ledger H5 reproduces the cycle and notes the entry is additionally re-forwarded to the target stream on every pass, duplicating rows on the target side.

### Options

**(a) Move the routed branch inside the existing try/catch.**
- ~4 lines of indentation plus relocating `:450-464` into the block that already has `strike()` / cap / `deadLetter()`.
- **This alone fixes both halves**: the catch absorbs the throw, so the remaining entries keep flowing, and after the cap the entry is dead-lettered and acked instead of looping forever.
- **No migration, no coordinated deploy.** Stage-safe — a half-applied version (catch added, ack moved) is still strictly better than today.
- What it makes worse: the routed path now **shares the strike counter and the cap with the default path**. A handler that is merely slow-but-working, or a target stream that is briefly unwritable, now consumes the 3-strike budget and can be dead-lettered. Today it would have thrown. That is the intended trade (bounded failure over unbounded loop) but it is a real behaviour change and should be stated in the changelog.
- Second, smaller wart: `onRouted`'s `bool` return is discarded at `:457`, so a legitimate "not now" refusal is acked as success (ledger M8c, unreachable today because `HandlerSink` always returns true — but `DaemonCommand.php:307` already builds a `: bool` closure). Folding the branch into the catch is the natural moment to honour it.

**(b) Ack-then-forward (at-most-once).**
- **Wrong for this contract, and I recommend against it.** The entry is already in the PEL, which is precisely the at-least-once bookkeeping the bus is built on; acking first discards the only durable record of un-handled work. If `xadd` to the target or `onRouted` then fails, the update is gone — silently, with DL=0 and PEL=0, which is *worse* than the current bug because it loses data instead of looping on it.
- It would also reorder `:452`/`:460`, so a crash between them no longer double-processes. That is a real gain, but it is bought with a data-loss window and does not address the abort.

**(c) Wrap the whole per-entry body so one poison entry cannot abort the batch, and continue the foreach.**
- ~10 lines: an outer `try/catch (\Throwable)` in the `foreach` at `:300-304` that logs and `continue`s.
- Covers the throws (a) does not: `RouteTable::matchIn()` itself, the `xadd` at `:452`, `deadLetter()` at `:577` (unguarded — ledger M8a: on Redis `maxmemory` it throws and kills the batch the same way), and `clearStrike`/`ack`.
- **Does not work alone.** The entry is never acked, so it is redelivered every cycle and re-throws every cycle — you convert a batch-abort crash loop into a silent per-entry redelivery loop with no dead-letter and an ever-growing PEL. (c) is a net, not a fix.

**Recommendation: (a) + (c), and they are not interchangeable — both must ship together.** (a) supplies accounting, the cap, the dead-letter and the termination; (c) supplies containment for the throw sites (a) cannot see. Shipping (a) alone leaves `deadLetter()` and `matchIn()` as live batch-killers; shipping (c) alone trades a loud loop for a quiet one.

**Cost.** `src/Teleframe/Bus/IngestConsumer.php` only — the `handleEntry` body and the `consumeOnce()` foreach. **~15 lines, one file, no migration, no coordinated deploy, not stage-sensitive** (every intermediate state is an improvement).

**Early signal that would prove it wrong:** a test that seeds three batches where batch 1 position 0 routes to a throwing `onRouted`, then asserts (i) the healthy `updateNewMessage` in batch 1 position 1 and both entries in batches 2 and 3 were all ingested, and (ii) after the retry cap the poison entry appears **once** on `tg:stream:dead-letter` with `reason=ingest-failed` and is absent from the PEL. If the healthy entries are missing, containment failed; if the poison entry is in the PEL after the cap, accounting failed. Note that (i) alone is a weak test — it passes under (a) without (c) and passes under (c) without (a).

---

### Coupling summary — what must ship together

| Must ship together | Why |
|---|---|
| **Q2a + Q2b** (`pendingTotal` index 0 + drop the `'COUNT'` literal in `LaravelRedisAdapter::xautoclaim`) | Slot fix alone turns a silent no-op into a per-cycle exception; argv fix alone is unobservable because the gate returns early |
| **Q2b + `ArrayRedis::xpending()` rewrite** | The test double is what hid bug 1; leaving it fabricates the `total` row and keeps the lie green |
| **Q3a + Q3c** | Accounting without containment leaves `deadLetter()`/`matchIn()` as batch-killers; containment without accounting turns a loud loop into a quiet one with no DL and a growing PEL |
| **Q1b + its migration** (new `payload_hash` column + unique index) | Code without the index has no idempotence check to run; index without code is dead weight |

### Marked UNVERIFIED

- The **exact** Redis error string on each driver. The argv malformation is source-verified; `ERR COUNT must be > 0` (phpredis) versus a parse-time syntax error (predis) is inferred from the two argument handlers and was not executed against a live server — network use was out of scope for this lane.
- **phpredis's exact `xpending()` array keys** (`pending`/`minid`/`maxid`/`consumers` versus the `'message'` variant the adapter strips). UNVERIFIED against the extension. Immaterial to the fix: `array_values()` preserves positional order, and the predis shape is proven by `XPENDING.php::parseResponse()`. Slot 0 is the count on both.
- Whether the deployed `REDIS_CLIENT` is phpredis or predis. Both argv defects are source-confirmed, so the fix set is the same either way, but the *observable* symptom differs.
- No defect was reproduced by execution against a live Redis or database; every finding above is read from source, with two argument-shaping behaviours confirmed by executing the vendor's own `setArguments` logic and the `(int)'COUNT'` cast in isolation.
