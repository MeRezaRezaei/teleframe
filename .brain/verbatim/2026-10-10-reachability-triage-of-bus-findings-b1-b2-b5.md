You are an L3 READ-ONLY reachability triage lane in the repo /home/me/Documents/projects/teleframe (a Laravel PHP package implementing the Telegram MTProto protocol + ingest bus).

## ABSOLUTE RULES (violating any is a FAILURE)
- NEVER edit/create/stage/commit/revert/stash/checkout any file. Read + static reasoning only.
- NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network connection.
- You MAY write throwaway probe scripts to /tmp ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a NAMED FAILURE you must report, not retry silently.
- Do NOT `composer install` or run the full phpunit suite.

## WHY THIS LANE EXISTS
A prior wave produced ~27 CRITICAL/HIGH findings. Priority = blast-radius x REACHABILITY. Reachability is UNPROVEN for most. Your job: CAN A SHIPPED, CONFIGURED-BY-DEFAULT ENTRY POINT ACTUALLY REACH IT? You are triaging REACHABILITY, not re-verifying the bug.

## METHOD (for each finding)
(a) Find the shipped entry point — an artisan command, HTTP route (src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php), daemon loop, Redis-stream consumer, or registered handler.
(b) Walk the call graph from that entry to the defect site. Quote each hop (file:line).
(c) Find any guard, feature flag, or default config that short-circuits it.
(d) Verdict: REACHABLE / UNREACHABLE / REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG. For REACHABLE give exact configuration + the concrete user action. Quote the guard, or state plainly you found none.

Key context: config defaults in src/Laravel/config/teleframe.php. Service bindings in src/Laravel/Providers/TeleframeServiceProvider.php. Console commands one class per file under src/Laravel/Console/. The Redis stream is `tg:stream:updates`, consumer group `teleclient`, route table `tg:bus:routes`, dead-letter `tg:stream:dead-letter`. The supervisor default process list appeared to be "daemon,ingest" (see the 'supervisor' key in the config) — verify that.

## YOUR FINDINGS — BUS layer (Redis stream ingest)

**B1** `src/Teleframe/Bus/IngestConsumer.php:593-604` — `pendingTotal()` reads the wrong XPENDING slot (array_key_last selects the consumers map, so `pending===0` returns []) and therefore `xautoclaim()` is NEVER called => crash-reclaim of pending messages is dead code.
- Determine: is IngestConsumer started by default? Which command (`teleframe:ingest`, `teleframe:daemon`, `teleframe:supervise`)? Trace the XPENDING/auto-claim code path from the consumer loop. CRITICAL QUESTION: if crash-reclaim is dead code, is there ANY OTHER reclaim path (e.g. a separate XAUTOCLAIM, a XCLAIM on restart, a TTL, a DLQ, a `xautoclaim` under a different name, an `XREADGROUP` with a different group id, or a pending-entries sweep elsewhere)? Grep the whole src/ for `xautoclaim`, `XPENDING`, `XPENDING_EXT`, `xclaim`, `XAUTOCLAIM`, `autoclaim`. If a second reclaim path exists, B1's blast radius collapses to "one redundant mechanism dead" — say so.

**B2** `src/Teleframe/Ingest/UpdateIngestor.php:523` and `:830-835` — every STANDALONE update writes the `tf_updates` key (account_id,0,0) and purges the previous one's 14 child tables.
- Determine: is the STANDALONE update path shipped/default? Which update types are "standalone" vs message/chat-scoped? Does the daemon/ingest pipeline actually receive standalone updates (e.g. `updateUserStatus`, `updateUserTyping`, `updateChatUser`, `updateBotCommands`, `updatePhoneCall`, `updateStickerSets`)? Walk from the ingest consumer -> UpdateIngestor and say which update types hit line 523. Blast radius = data loss for the previous account's standalone updates? Confirm the purge really drops 14 child tables.

**B5** `src/Teleframe/Bus/IngestConsumer.php:451-461` — the routed branch has no try/catch; a throwing `onRouted` stalls the pass, is never dead-lettered, and re-forwards every cycle (poison message).
- Determine: what is `onRouted`? Is it host application code (arbitrary user-supplied closure/handler)? Where is it registered — is there a shipped path where a host app supplies onRouted? Does the consumer loop catch Throwable ANYWHERE above this (an outer try/catch in the pass loop, a supervisor-level restart, a max-retries counter)? Quote whatever catching exists. Does a supervisor restart clear the poison or re-enter the same poison immediately?

## DELIVERABLE — return ONLY this, no preamble
A markdown table, one row per finding (B1, B2, B5), columns:
| id | verdict | shipped entry point (file:line) | guard found (quoted) or "none found" | config + concrete user action that triggers it | blast radius |
Then:
- **REFUTED**: findings concluded UNREACHABLE-on-reachability-grounds despite the defect being real — one short paragraph each with WHY.
- **WEAK EVIDENCE**: findings whose reachability you could not establish; name the unproven hop.
Quote code for EVERY verdict.

I'll start by reading the specific code at the finding sites.

Now let me read the full consumer loop and the claim path.

Confirmed B1's site is the *only* reclaim path in `src/`. Let me read the consumer loop and the strike/retry mechanism.

Critical nuance: `defaultConsumerName()` includes pid+counter, so own-pending re-read may not span restarts. Let me check the adapter and the wiring.

`onRouted` is never supplied anywhere in `src/`. Let me confirm the daemon wiring and the supervise command.

`onRouted` **is** wired (contrary to a naive read of the finding). Let me check `handlerSink()`'s guard and the loop's exception handling.

`onRouted` IS wired via `HandlerSink`, and the ingest loop has no try/catch. Let me parallelize: delegate B2's investigation while I finish B1/B5.

While that runs, let me verify the `pendingTotal` defect empirically and check for a max-retries counter above the routed branch.

Fixing the probe syntax (PHP doesn't allow `$t:=` in printf args).

Important — my probe used the wrong shape. The adapter's docblock says phpredis returns a *flat* assoc map. Let me verify the real driver shapes.

The tests reveal the real shapes. Let me read them.

Decisive. The adapter tests reveal the **real** XPENDING reply shape. Let me probe against it.

Crucial nuance — `array_key_last` picks the consumers map, and the count depends on consumer count. Let me probe precisely.

Now let me verify the own-pending fallback claim and the supervisor behavior for B5.

Let me check `UpdateDispatcher::dispatch` for internal exception catching, and collect the B2 agent.

`UpdateDispatcher` **rethrows** after dead-lettering. Let me confirm the daemon loop's handling and collect B2.

B5 has two distinct paths — daemon catches, standalone does not. Let me collect B2.

One final check on the `teleframe:ingest` loop's exception handling.

All three triaged.

| id | verdict | shipped entry point (file:line) | guard found (quoted) or "none found" | config + concrete user action that triggers it | blast radius |
|---|---|---|---|---|---|
| **B1** | **REACHABLE** (defect real, but the stated mechanism is *partly* wrong — see REFUTED note) | `IngestCommand.php:98` `$batch = $consumer->consumeOnce();`; `DaemonCommand.php:283` `$result = $consumer->consumeOnce();` → `IngestConsumer.php:256 consumeOnce()` → `:257 reclaimStalePending()` → `:322-328` the only reclaim gate | **None for single-consumer orphans.** The only guard is `IngestConsumer.php:328 if ($pending === 0) { return []; }` — and that guard *fires wrongly*. No other reclaim path exists in `src/`: `grep -rn "xautoclaim\|XPENDING\|xclaim\|autoclaim" src/` returns only `RedisConnectionContract.php:46`, `LaravelRedisAdapter.php:84,116`, and the dead call site. No TTL/DLQ/`XCLAIM`-on-restart/pending sweep elsewhere. | **No config needed** — `teleframe.php:377` defaults `TELEFRAME_SUPERVISOR_PROCESSES` to `'daemon,ingest'`. Action: run `teleframe:ingest`/`teleframe:daemon`, then SIGKILL/OOM the process mid-batch so entries sit pending under consumer `teleclient-<host>-<pid>-<counter>`. | Crash orphans owned by **exactly one** consumer are never reclaimed → permanently PENDING, never DL'd, never acked. `ReplayDeadLetter` (`:384`) cannot reach them (they never entered the DL). Rows accumulate in the group's PEL forever and `OpsReadModel` ops pages read them. **Not** total loss of the reclaim feature: with ≥2 consumers holding pending entries `pendingTotal` returns `1` (truthy) and `xautoclaim` *does* fire — so reclaim works only by accident. |
| **B2** | **REACHABLE — default config, no special setup** | `UpdatePollerService.php:576` (`other_updates` loop) → `:723 $this->sink->handle(...)` → `RedisStreamSink.php:43` `xadd` → `IngestConsumer.php:471` `$this->client->ingest(...)` → `Teleclient.php:42` → `UpdateIngestor.php:522-523` → `:830-835` | **None found.** `UpdateIngestor.php:834 $this->deleteUpdateChildren($key);` is unconditional — no config flag, no row-exists check, no ctor comparison. Config audit: `teleframe.php` has only `TELEGRAM_WEB_ENABLED` / `TELEGRAM_RELAY_ENABLED` / `TF_RELAY_VAULT_TERMINAL`, all unrelated. | **No config needed.** Action: run `teleframe:daemon` and/or `teleframe:ingest` against a live user account and simply *use Telegram* — a contact goes online (`updateUserStatus`), types (`updateUserTyping`), or a sticker set updates (`updateStickerSets`). Two of these collapse. | **Narrower than "data loss", but per-account and total for standalone updates.** The parent `tf_updates` row **survives** (`:830` is `updateOrInsert`); only its `constructor` column is overwritten. Destroyed: the 14 child tables' facts (`:1125-1134`, `UPDATE_CHILD_TABLES` = `pts, pts_count, qts, date, message, messages, peer, from, max_id, still_unread_count, top_msg_id, folder_id, status, action` — I verified the count is 14). Because `:821` pins `$seq=0,$position=0`, **only one standalone update per account survives at any moment**, and collisions happen *hours apart*, not just in one cycle. Single-account setups lose their own history; multi-account is not required. Messages are safe (different key space, `:838-840`). |
| **B5** | **REACHABLE — but the two shipped entry points behave *differently*, and "stalls the pass / re-forwards every cycle" is wrong** | Routed branch `IngestConsumer.php:451-461`. Entry A: `IngestCommand.php:98` (no catch anywhere in the file — grep for `catch` returns only a string literal). Entry B: `DaemonCommand.php:283` inside `drainBusOnce()`, which **does** catch: `:288 catch (Throwable $e) { $this->components->warn(...) }`. | **`onRouted` IS wired by default** — the finding's framing is wrong. `DaemonCommand.php:864 $routed = $this->handlerSink();` → `:880-882` supplies a real closure. Guard is only `handlerSink()`'s `:925-929 catch (Throwable) { return null; }` (no app framework booted). `UpdateDispatcher.php:154-178` catches, DL-tags, then **rethrows**. | **No config needed**; requires a host route in `tg:bus:routes` (`RouteTable::set()`) so an update matches a pattern, plus an app handler that throws. Default route is a `store_only` catch-all (`DaemonCommand.php:73`). | **Refines the finding:** the throw is **not** re-caught inside the pass, but it is **not a stall either**. Entry A (`teleframe:ingest`, default-on per `teleframe.php:377`) has **no catch in the loop** → the exception kills the whole process; under `teleframe:supervise` it restarts (exponential backoff, `max_restarts=0` = **unlimited**, `teleframe.php:381`) and re-enters the same poison immediately — a hot crash-restart loop. Entry B (daemon) catches and continues. **The "re-forwards every cycle" claim is refuted**: the throw happens *before* `$this->ack($entryId)` (`:460`), so the entry stays PENDING; it is re-read via the own-pending batch `xreadgroup(..., '0')` at `:264-268` and the `array_diff_key` against `$claimed` — but note it **was already `xadd`-ed to the target stream at `:450`** before the throw, so the *forward* duplicates on each pass, not the whole cycle. Compounded by B1: that pending orphan is never reclaimed. |

**REFUTED**

- **B1 — "xautoclaim is NEVER called" is over-stated, though the defect stands.** I probed the exact `pendingTotal()` body against the **real** XPENDING reply shape recorded in the repo's own tests (`LaravelRedisAdapterStreamVerbsTest.php:118` `[3, '1-0', '3-0', [['c1', '2']]]`). `array_key_last` returns index `3`, the *consumers map* — confirming the defect — but the fallback `$row['pending'] ?? $row[1] ?? 0` then reads the map's **second consumer name**, cast to int. Result: `0 consumers → 0` (correct), `1 consumer → 0` (**bug**), `2 consumers → 1`, `3 consumers → 1`. So `xautoclaim` is **not** dead code in general; it fires whenever ≥2 consumers hold pending entries, with a meaningless count it never uses (`:338` passes only `$minIdleMs`, not the count). The real defect is narrower and *worse-shaped than reported*: reclaim is correct only when there is nothing to reclaim or when ≥2 consumers are orphaned; it silently fails in the **single-orphan** case, which is the overwhelmingly common one (one crashed process). Note also the docblock at `:311-320` claims "LaravelRedisAdapter today" lacks the claim primitives — that is stale; `LaravelRedisAdapter.php:116` implements `xautoclaim`. Separately, the class-level comment at `:53-55` promises the `'0'` own-pending re-read is "the fallback reclaim for same-name orphans" — but `defaultConsumerName()` (`:161-181`) embeds **hostname + pid + instance counter**, so a restarted process *never* reuses the dead consumer's name, and that fallback cannot reach a crash orphan either.

- **B5 — "stalls the pass … re-forwards every cycle (poison message)" is wrong on mechanism.** The pass does not stall: `UpdateDispatcher::dispatch()` rethrows (`:176 throw $e;`), so the exception unwinds out of `consumeOnce()`. Its fate depends on entry point. Under `teleframe:ingest` there is no catch anywhere in the file, so the **process dies** — the true failure mode is a crash, not a stall. Under `teleframe:daemon` the `catch (Throwable)` at `DaemonCommand.php:288` contains it and the loop continues. The "re-forwards every cycle" claim is also imprecise: the entry was already published to the target stream at `:450` *before* `onRouted` at `:456`, so the *forward* duplicates each pass while the *entry* correctly stays PENDING (no ack at `:460`). B5 survives only as "the routed branch has no local retry cap and no local DL, unlike the ingest branch's `INGEST_ATTEMPTS`/`strike()` at `:480-505`" — a real asymmetry, but not the described stall.

**WEAK EVIDENCE**

- **B1 — unproven hop: the live shape of `xpending()` under the *default* driver.** `teleframe.php:355` defaults `TELEFRAME_REDIS` to `'predis'`, and predis returns the positional shape I tested. I verified `phpredis` ext **is** loaded on this host, but `LaravelRedisAdapter::xpending()` (`:84-105`) calls `array_values()` on both drivers' replies, so both converge on the positional shape I probed. My evidence is the repo's own adapter tests plus an in-memory probe — I did **not** execute a live `XAUTOCLAIM`/`XPENDING` against a real Redis (no network, per my rules), so the conclusion that single-orphan reclaim silently fails rests on static shape-matching rather than an observed round-trip.
- **B2 — unproven hop: `updateChatUser`.** Named explicitly in the finding but **not found by name** in the shipped v227 scheme (`src/Schema/schema/sources/TL_telegram_v227.tl`); it may have been renamed in later layers. The other named types (`updateUserStatus`, `updateUserTyping`, `updateBotCommands`, `updatePhoneCall`, `updateStickerSets`) are proven present at lines 320/317/406/368/347. Also unproven: whether a specific `teleframe:poll` (Bot API) deployment reaches this path — that command does not reference the ingestor at all, so I do not claim it as a trigger.
- **B5 — unproven hop: whether a real host registers a route + throwing handler.** I proved the *code path* is wired by default and the guards, but the trigger additionally requires a host to write a pattern into `tg:bus:routes` and register a handler that throws. No shipped package route or intentionally-throwing handler exists, so the trigger is host-authored — reachable, but not reachable by the package alone with zero host code.
