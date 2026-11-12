L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Only read. Bound every command: `timeout -k 5 <secs> <cmd>` (10-40s for reads); exit 124 is a named failure to report, not a silent retry.

YOUR SUBSYSTEM: Ingest and the Redis Bus — `src/Teleframe/Ingest/` and `src/Teleframe/Bus/` in full (UpdateIngestor, UpdateDedup, PtsWatermark, UpdateRoutingCache, TtlJanitor, RedisStreamSink, IngestConsumer, RouteTable), plus any Ingest console commands under `src/Laravel/Console/`.

HUNT FOR REAL DEFECTS, in priority order:
1. Atomicity: `UpdateIngestor` writes many tables inside a transaction, and per the code a key's children are PURGED and REWRITTEN on every write (around `UpdateIngestor.php:818-821`). Find any window where a crash mid-rewrite leaves a partially purged key, and whether purge+rewrite is genuinely in one transaction.
2. Idempotency/replay: what happens if the SAME update is ingested twice, or out of order? `UpdateDedup` has a 1-hour TTL (`UpdateDedup.php:20`) — is there a correctness dependency on that dedup that outlives the TTL? Check the pts watermark (30 days, `PtsWatermark.php:16`) for a similar TTL-bounded correctness assumption.
3. Redis stream handling: consumer-group creation race (two consumers calling XGROUP CREATE simultaneously), ack after failure, pending-entry redelivery, the 50 000-entry trim (`RedisStreamSink.php:31`) interacting with unacked entries, and whether a trim can drop an update that was never consumed. Dead-letter stream (`IngestConsumer.php:89`) — can it grow unbounded or drop silently?
4. Error swallowing: rows that fail to store are degraded per-row via `VALUE_NOT_STORABLE_MYSQL_CODES` (`MirrorFactWriter.php:349`) — enumerate every MySQL error code treated as "skip the row" and say what data is silently lost for each. Is a length-overflow (1406/1265) among them? Should it be?
5. Key derivation: `tf_messages` is keyed `(account_id, peer_type, peer_id, id)` because Telegram numbers messages per chat (`UpdateIngestor.php:590-604`). Find any OTHER table or path still keyed on a non-unique subset.
6. Backpressure: any unbounded in-memory buffering while the DB is slow; any place a rejected/lost update is not counted anywhere.
7. Zero-regex violations: `preg_*()` in `src/Teleframe/**` is FORBIDDEN (phpstan disallowedFunctionCalls). Report ANY occurrence with file:line.

METHOD: for each candidate build a concrete failure scenario. Report only defects with a reachable trigger, not style. Try to REFUTE each suspicion by reading further; report as SUSPECTED with confidence + what you tried to refute.

You MAY nest subagents (children are L3, depth cap 5) to split Ingest vs Bus — explicitly encouraged.

RETURN a numbered findings list: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, one-sentence defect, concrete trigger, confidence + refutation attempt. Then a "RULES OUT" section for what you checked and found correct. Quote real code. Never invent a defect.

I'll start by mapping the subsystem files, then split into parallel lanes (Ingest vs Bus) per the nesting contract.

Zero-regex is clean (3 hits, all inside comments). Now fanning out two L3 children to split Ingest vs Bus, per the nesting contract.

While the two children work, I'll independently verify the brief's line-number leads so I can sanity-check their claims (no file overlap with their analysis).

Leads verified. One thing already stands out that I'll corroborate against the Bus child's report — `UpdateDedup`'s TTL is applied to the **whole hash key**, not per-field. Now collecting both children.

MCP layer timeout (expected on long waits). Re-arming with a single id and a shorter window.

Significant: `UpdateDedup` may have **no production call site at all**. Verifying that hard before I claim it.

Confirmed dead code: `UpdateDedup` has **zero** production callers — only its own test. Now collecting the children.

Both alive and working. Continuing to collect.

Both still running productively. Continuing to wait — I will not end my turn while either child is in flight.

Both are in their final write-up phase.

Ingest child complete. Collecting the Bus child.

While the Bus child finishes, I'll independently verify the CRITICAL claim from the Ingest child rather than pass it on faith.

CRITICAL confirmed at source. Collecting the Bus child.

Both children collected. Verifying the Bus child's CRITICAL claim independently before reporting it.

Both L3 children collected and I independently verified the two CRITICALs at source. Report follows.

---

# FINDINGS — Ingest + Bus

## 1. CRITICAL — `pendingTotal()` reads the wrong XPENDING slot, so crash-reclaim is a permanent no-op
`src/Teleframe/Bus/IngestConsumer.php:593-604` (gate at `:327-330`)

```php
$row = $summary[array_key_last($summary)] ?? null;
$count = $row['pending'] ?? $row[1] ?? 0;
```

Real XPENDING summary is `[count, min, max, {consumer: n}]`. `array_key_last` selects the **consumers map** (index 3), never the count (index 0). The docblock's claimed shape (`['name'=>'total','pending'=>N]`) is an artefact of the test double at `tests/Support/ArrayRedis.php:295`, which fabricates a `total` row no driver emits.

**Trigger:** any consumer dies between XREADGROUP and XACK. Its tail sits pending under a consumer name nothing will reuse (`defaultConsumerName()` mints host+pid+counter per process, `:161-178`). `pending === 0` → `return []` before `xautoclaim()` is ever called, forever. **70k of 120k entries permanently lost in the child's repro, zero dead-letters.** `docs/bus.md:48-53` claims this works against real Redis.

**Confidence: HIGH (proven by execution).** Refutation attempted: read predis's own `XPENDING::parseResponse`, `LaravelRedisAdapter::xpending():91-104` (passes through untouched), grepped for any alternate reclaim (`XCLAIM`/`DELCONSUMER`/`SETID`) — none exists. The two "crash recovery" tests pass *only* because the double lies.

## 2. CRITICAL — every standalone update writes key `(account_id,0,0)`, and the purge **deletes** the previous one's children
`src/Teleframe/Ingest/UpdateIngestor.php:523`, `:830-835`, `:1125-1133`

```php
return $this->writeUpdate($payload, $accountId, $ctor);   // :523 — $seq=0, $position=0
...
DB::table('tf_updates')->updateOrInsert($key, $row); // :830
$this->deleteUpdateChildren($key);                        // :834
```

`tf_updates` PK is `(account_id, seq, position)`. So `tf_updates` holds **exactly one row per account**, and each new update purges all 14 child tables of the one before it.

**Trigger:** `ingest(updateNewMessage…, 7)` then `ingest(updateUserTyping…, 7)` → key `(7,0,0)` both times → the `updateNewMessage` fact row and every one of its children are destroyed.

**Confidence: HIGH.** Refutation attempted: read `ingest()`/`ingestBatch()` (transaction does not prevent *successive* ingests sharing a key); searched the class for a `$seq === 0` guard — none; read `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php` — every multi-update assertion uses a container with explicit seq, so no test ever exercises two standalone updates. The repo documents the *collision* itself at `UpdateDispatcher.php:448-452`; the purge is the unreported half.

## 3. HIGH — `updates.getDifference` has no `seq`, so every gap-recovery page overwrites and purges the last
`src/Teleframe/Ingest/UpdateIngestor.php:1037` — `$seq = (int) ($payload['seq'] ?? 0);`

Verified against the shipped scheme: `updates.difference#f49ca0` (`schema/sources/TL_telegram_v227.tl:478`) has **no** `seq` member. Two `getDifference` calls → same `(account_id, 0, position)` keys → page 1 destroyed by page 2. Also: `difference`'s `new_messages` vector is never walked, so messages from gap recovery are silently dropped. **Confidence: HIGH**, no guard found.

## 4. HIGH — `MAXLEN ~50000` trims never-delivered entries; no lag guard anywhere
`src/Teleframe/Bus/RedisStreamSink.php:31,51`

Unconditional approximate trim on every XADD, with no comparison to the group's `last-delivered-id` (XINFO appears only in `DoctorCommand`, a diagnostic never consulted before a trim). Repro: consumer stopped for a deploy window, 120k produced, 50k survive, **70k gone, no dead-letter, no counter**. Worse, entries already pending-but-unacked were deleted from the stream and are unrecoverable through *any* path (compound with #1 — XAUTOCLAIM is dead, and the own-pending re-read returns nothing). With `Daemon::TICK_SECONDS = 30`, a 30-second backlog on a busy multi-account deployment is enough. **Confidence: HIGH (proven by execution).**

## 5. HIGH — a throwing `onRouted` handler wedges the entire group
`src/Teleframe/Bus/IngestConsumer.php:451-462`

The routed branch has **no try/catch**, unlike the default branch (`:479-503`) which has bounded 3-strike retry → dead-letter. `UpdateDispatcher::dispatch()` rethrows by design (`Update.php:176`). Repro: 3 cycles, `DL=0` forever, PEL unchanged, **and the entry re-forwarded to the target stream every cycle** — plus the rest of the batch (a healthy `updateNewMessage`) never processed. **Confidence: HIGH.**

## 6. HIGH — `UpdateIngestor` gets no logger, so degraded rows vanish uncounted
`src/Laravel/Providers/TeleframeServiceProvider.php:120-122` + `UpdateIngestor.php:1234-1237`

`$this->logger?->notice($message)` is a no-op because the provider never passes a logger — **but it does correctly bind `LoggerInterface` at `:158`/`:293`**. On the mirror bus path clues *are* recorded (`MirrorIngesterFactory:176-186`, in a `finally`, outside the transaction). On the documented public entry points (`docs/ingest.md:26`, `Teleclient::ingest()`, `IngestResponse`) and the consumer's fallback (`:471`) they evaporate. **Confidence: HIGH** — grepped every `new UpdateIngestor`.

## 7. MEDIUM — expired pts watermark is indistinguishable from "unknown", so the ingest gate green-lights on an empty fetch
`PtsWatermark.php:18,29-35` + `MtprotoChunkFetcher.php:45-48`

30-day TTL expiry → `get()` returns `null` → `$priorState['pts'] ?? $state['pts']` falls back to the **current** pts → `getDifference` returns `updates.differenceEmpty` → `IngestGateCommand:257-261` prints **`Integrity OK`** having verified zero facts, then re-persists the watermark. Trigger: run the gate, wait 31 days. **Confidence: MEDIUM-HIGH**; the only near-refutation is a cosmetic em-dash at `:119` that nothing gates on.

## 8. MEDIUM — `deadLetter()` failure is uncontained; `RouteTable` has no removal API; routed `false` is discarded
- `IngestConsumer.php:434-446,570-578` — DL XADD has no try/catch; on Redis `maxmemory` the throw escapes `consumeOnce()`, entry never acked, **whole batch behind it never processed, forever**.
- `RouteTable.php:41-44` — public methods are `__construct, all, set, match, matchIn`; **no forget/remove**. A stale route forwards + acks an update to a stream nobody reads: `{"processed":1,"forwarded":1}`, `DL=0`, gone.
- `IngestConsumer.php:456` — `onRouted`'s `bool` return is discarded, so a "not now" refusal is acked as success. Not reachable today (`HandlerSink` always returns true) but `DaemonCommand:307` already builds a `: bool` closure.
- `IngestConsumer.php:89` — DL is bounded at 10 000 (refuting "unbounded"), but carries the same unguarded trim, so a mass-failure incident evicts the oldest entries — the ones nearest root cause.

## 9. MEDIUM — `UpdateDedup` is dead code
`src/Teleframe/Bus/UpdateDedup.php:18-49`. **Repo-wide grep (excluding `graphify-out/`): exactly two references — itself and `tests/Bus/UpdateDedupTest.php`.** Zero production callers. **This directly answers the brief's TTL question: no correctness can depend on it, because nothing calls it.** Its docblock's claim to prevent stream-redelivery duplicates is false. Also non-atomic (`HGET` then `HSET`+`EXPIRE` round-trips, not `SET NX`) had it been wired naively. Replay convergence instead rides on `upsert()` on the real PK — **on the mirror path only**; the legacy `Teleclient::ingest()` path has no such guarantee and would double-fire `onStored`, whose listeners the class itself calls "not idempotent". **Confidence: HIGH** (grep exhaustive).

## 10. MEDIUM — `MessagesDeleted` fires inside the transaction while `UpdateStored` is correctly deferred
`UpdateIngestor.php:872` → `SafeDelete.php:246-252`. A later payload in the same batch fails → rollback restores the messages, but every `MessagesDeleted` listener already ran. Currently **zero in-repo listeners**, so blast radius is nil today; the asymmetry with `UpdateStored` (deferred, `:443-448`) is real. Report-not-suppress.

## 11. LOW — `UpdateDedup::mark()` sets the TTL on the whole hash, not per field
`UpdateDedup.php:41-42`. Dead code today, but if wired: the sliding TTL means a busy account's hash never expires and grows without bound — defeating the class's own stated memory rationale.

---

# RULES OUT

- **Zero-regex: CLEAN.** Repo-wide `grep -rn 'preg_' src/Teleframe/` = 3 hits, **all inside comments** (`MessageSearchIndexer.php:92`, `PeerTarget.php:32`, `WarmLedger.php:171`). No violation to report.
- **Purge + rewrite IS in one transaction.** `ingest():443`, `ingestBatch():461` both wrap `DB::transaction`; `ingestImpl()` is private with no other caller; `updateOrInsert`/purge/rewrite all use `DB::table()` on the default connection; `MirrorFactWriter` gets that same connection (`:711`). No nested transaction, no savepoint anomaly. **No crash window mid-purge** — the purge is atomic. (Findings 2/3 are key-collision defects, not atomicity defects.)
- **`tf_messages` key derivation is CORRECT.** `UpdateIngestor.php:615-620` upserts on the full `(account_id, peer_type, peer_id, id)`, matching the DDL; `SafeDelete`'s predicate (`:194-198`) is peer-scoped too. The known `(account_id,id)` over-write was fixed 2026-10-03.
- **Error-code enumeration: length overflow IS covered, deliberately.** `VALUE_NOT_STORABLE_MYSQL_CODES = [1265, 1364, 1366, 1406]` (`MirrorFactWriter.php:351`), matched on `errorInfo[1]` with an `is_int` guard (`:1586`), plus PG SQLSTATE `22001` (`:374,1592`). Both **1406 (Data too long)** and **1265 (Data truncated for column)** are present. Should it be? Yes — and note the direction: a 1406 skips the *whole statement* rather than storing a truncated value.1364 = "field doesn't have a default", 1366 = invalid value for column (e.g. enum). The **counting** is the real gap, and only on the `UpdateIngestor` path (finding 6).
- **A degraded row is never counted as `inserted`.** `$inserted++` (`:719`) sits above the catch (`:721`). Correct — it protects `MirrorUpdateIngester.php:86`.
- **Consumer-group creation race: correctly handled.** `ensureGroup()` (`:218-241`) catches `\Throwable` and treats BUSYGROUP as success; `Connection::command()` rethrows the original, so both predis and phpredis exceptions reach it. Both callers gate on the boolean. Pinned by `BusProductionDrainTest.php:132-161`.
- **No ack-before-durable-write on the default path.** Every branch traced: decode-fail → DL then ack; ingest throws → **no ack**, left pending; cap reached → **DL first, then clearStrike, then ack**; success → ack. All correct ordering.
- **Reclaim *design* is sound — only its gate is broken.** XAUTOCLAIM argv is correct on both drivers; `array_diff_key()` de-dup prevents double-handling; consumer-name fix prevents self-readback. Only `pendingTotal()` fails.
- **Dead-letter does not swallow.** No try/catch means a failed DL write throws rather than vanishing. Bounded at 10 000.
- **Routing cold-start is correct.** Empty/absent `tg:bus:routes` → `matchIn() === null` → default durable path. No drop.
- **`UpdateDedup` namespacing would be correct** — `tg:dedup:{accountId}`, per-account, asserted by test. Cross-account suppression is impossible.
- **No unbounded buffering** in either half. `MessageSearchIndexer` caps at `MAX_TOKENS = 2048` and logs truncation; `consumeOnce()` materialises ≤3 fixed batches of `BATCH = 10`; `TtlJanitor`'s sweep list is empty by design.
- **Purge table list is complete** — 14 tables vs 17 created; the 3 extras were deliberately folded onto the parent by `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php`.
- **No command timed out** in any lane (exit 124: none).

---

**Two structural notes worth your attention.** First, findings 1 and 4 compound: XAUTOCLAIM is dead *and* the trim deletes pending entries, so crash recovery is non-functional on both axes — the class docblock at `:50-58` advertises resilience that does not occur against real Redis. The root cause of #1 is a **test-double fidelity gap**, not a coding slip: any fix must correct `ArrayRedis::xpending()` to emit the real shape *first*, so the three tests that currently pin the lie fail and pin the fix instead.

Second, both L3 children independently reached the same conclusion that `UpdateDedup` is unwired — and `.brain/verbatim-goals.md:3502` appears to record the same, so it may already be tracked. Lane was read-only throughout: nothing edited, staged, committed, stashed or checked out; no migrations, no `php artisan teleframe:*`, no DB or Redis writes.
