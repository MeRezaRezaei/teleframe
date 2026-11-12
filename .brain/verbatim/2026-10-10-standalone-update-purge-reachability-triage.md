You are a READ-ONLY reachability triage lane in the PHP/Laravel package repo /home/me/Documents/projects/teleframe (Telegram MTProto client + Redis ingest bus).

ABSOLUTE RULES:
- NEVER edit/create/stage/commit/revert any file. Read + static reasoning ONLY.
- NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network connection.
- You MAY write throwaway probe scripts to /tmp ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40.
- Do NOT run `composer install` or the full phpunit suite.

YOUR QUESTION — reachability triage for this reported defect (the defect itself is already verified; do NOT re-verify it, judge only whether a SHIPPED, DEFAULT-CONFIGURED entry point can actually reach it):

**B2** `src/Teleframe/Ingest/UpdateIngestor.php:523` and `:830-835` — every STANDALONE update writes the `tf_updates` key (account_id, 0, 0) and purges the previous one's 14 child tables.

The claim: because standalone updates share the single (account_id, 0, 0) `tf_updates` row, each new standalone update for an account deletes/purges the 14 child tables belonging to the previous standalone update of that same account => data loss.

WHAT TO DETERMINE — walk the actual code and quote file:line for EVERY hop:

1. Read `src/Teleframe/Ingest/UpdateIngestor.php` around lines 500-540 and 800-860. Establish exactly:
   - What condition selects the "standalone" path vs a message/chat-scoped path.
   - The exact literal used as the `tf_updates` key/tuple for a standalone update, and confirm it is (account_id, 0, 0) — i.e. the SAME tuple for every standalone update of a given account.
   - What the purge at ~830-835 actually deletes: quote the code. Confirm/refute that it drops 14 child tables. Count the child tables from the code itself (do not trust the number 14 in the finding).
   - Is the purge unconditional on every standalone update, or gated (e.g. only when the row already exists, or only when some config flag is on)?

2. REACHABILITY. Find the shipped entry points that feed updates into `UpdateIngestor`:
   - the `teleframe:ingest` console command (src/Laravel/Console/IngestCommand.php) and its loop
   - `teleframe:daemon` (src/Laravel/Console/DaemonCommand.php) and `teleframe:poll`
   - the Redis-stream consumer `src/Teleframe/Bus/IngestConsumer.php` (its `handleEntry` calls `$this->client->ingest(...)`) — trace `Teleclient::ingest()` down to `UpdateIngestor`.
   Quote each hop with file:line.

3. Determine which update TYPES actually reach the standalone path. Concretely: does the real Telegram/MTProto update stream deliver things like `updateUserStatus`, `updateUserTyping`, `updateChatUser`, `updateBotCommands`, `updatePhoneCall`, `updateStickerSets` in practice, and do those map to the standalone branch? Find the schema/constructor registry that decides this (look under src/Schema/Generated/ or src/Core/MTProto/TL/ and src/Teleframe/Ingest/). Be concrete: name the update classes/constructors that take the standalone branch, quoting where the branch condition is evaluated.

4. Find GUARDS: any feature flag, config key (check src/Laravel/config/teleframe.php defaults), or default-off behaviour that short-circuits the standalone path or the purge. Quote the guard, or plainly state none was found.

5. VERDICT: REACHABLE / UNREACHABLE / REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG. For REACHABLE give the exact configuration plus the concrete user action that triggers it. State the real blast radius precisely — is it really "data loss of the previous account's standalone updates", or is it narrower (e.g. only child rows are purged but the parent tf_updates row survives, or only for multi-account setups, or only when two standalone updates of the same account arrive in the same window)?

DELIVERABLE — return ONLY this, no preamble:
- A short ordered list of the call-path hops, each as `file:line — what it does`.
- The branch condition at UpdateIngestor that selects standalone, quoted verbatim with its line number.
- The purge code quoted verbatim with its line numbers, and your own count of the child tables it touches.
- The list of concrete update types that take the standalone branch (with evidence).
- The guard analysis (quoted guard, or "none found").
- Your verdict + exact config + concrete user action + precise blast radius.
Quote code for EVERY claim. Do not speculate — if you cannot establish something, say so explicitly and name the unproven hop.

I'll start by reading the core file and mapping the reachability path.

Line 523 is the `writeUpdate` dispatch. Let me read that method and the purge.

The purge at :834 is unconditional. Now let me count the child tables and read the key constants.

14 child tables confirmed. Now the critical question: what fills `seq` for real updates. Let me read `writeUpdateContainer` and the entry points in parallel.

Now let me trace the entry points and what payload shape actually reaches `ingest()`.

The key question is what shape `$entry['update']` has. Let me trace both the consumer and the publisher side.

The bus publishes one update per entry. Now — is each published update a bare `update*` object (standalone) or a container with `seq`? This is decisive.

Now the decisive hop: what the poll loop hands to the sink — a bare `update*` object or a container.

The decisive hop is `AccountWorker::run()` → what it passes to `$sink->handle()`. Let me read that.

Line 576 is decisive: each `other_updates` member is emitted individually. Let me read that region.

Confirmed the decisive hop. Now let me verify `ingest()` entry and hunt for guards in config.

No guard found. Let me confirm the practical update types in the layer-227 scheme and verify `other_updates` members carry no `seq`.

Confirmed: `other_updates:Vector<Update>` members are individual updates. Let me verify they carry no `seq` and check the constants.

Confirmed those ctors carry no `seq`. Let me verify the constants and the `tf_updates` unique key.

One last check: guards in config and whether `teleframe:poll` reaches the ingestor at all.

## 1. Call-path hops (ordered)

| Hop | What it does |
|---|---|
| `src/Laravel/Services/UpdatePollerService.php:468` | `updates.getDifference` call → `$diff` |
| `src/Laravel/Services/UpdatePollerService.php:483` / `:490` | routes `updates.difference` / `differenceSlice` into `streamUserPayload()` |
| `src/Laravel/Services/UpdatePollerService.php:576` | `foreach ($diff['other_updates'] ?? [] as $upd)` — **each member emitted as its OWN bare update object** |
| `src/Laravel/Services/UpdatePollerService.php:578` | `processUpdate($upd, …)` per member |
| `src/Laravel/Services/UpdatePollerService.php:723` | `$this->sink->handle($update, $source)` |
| `src/Teleframe/Bus/RedisStreamSink.php:43-51` | `xadd` one stream entry per update |
| `src/Teleframe/Ingest/../Bus/IngestConsumer.php:435` | `StreamSchema::decode($fields['update'])` |
| `src/Teleframe/Bus/IngestConsumer.php:471` | `$this->client->ingest($entry['update'], $entry['account_id'])` |
| `src/Teleframe/Teleclient.php:42` | `$this->ingestor->ingest($update, $accountId)` |
| `src/Teleframe/Ingest/UpdateIngestor.php:436` | `$ctor = (string) ($payload['_'] ?? '')` |
| `src/Teleframe/Ingest/UpdateIngestor.php:523` | `return $this->writeUpdate($payload, $accountId, $ctor);` |
| `src/Teleframe/Ingest/UpdateIngestor.php:830,834` | `updateOrInsert` + `deleteUpdateChildren($key)` |

Entry points driving that chain, all default-on:
- `src/Laravel/Console/DaemonCommand.php:475` builds `RedisStreamSink`, `:488` runs worker → `teleframe:daemon`. Default mode drains the bus: `DaemonCommand.php:542-545` (`$daemon->onLoop(fn => … $this->drainBusOnce())`).
- `src/Laravel/Console/IngestCommand.php:98` `$consumer->consumeOnce()` loop → `teleframe:ingest`.
- `src/Laravel/config/teleframe.php:377` supervisor default `'daemon,ingest'`.
- `teleframe:poll` does **not** reach the ingestor — grep for `Teleclient|ingest|Ingestor` in `PollCommand.php` returns nothing.

## 2. The branch condition (`:522`)

```php
522:        if (str_starts_with($ctor, 'update')) {
523:            return $this->writeUpdate($payload, $accountId, $ctor);
524:        }
```

Key literal, `UpdateIngestor.php:819-821`:
```php
819:    private function writeUpdate(array $payload, int $accountId, string $ctor, int $seq = 0, int $position = 0): Model
820:    {
821:        $key = ['account_id' => $accountId, 'seq' => $seq, 'position' => $position];
```
`$seq`/`$position` default to `0`/`0`. The container path that would thread a real `seq` (`:1037`, `:1051`) is **never taken** here, because `streamUserPayload` pre-splits the container upstream. So the key is `(account_id, 0, 0)` for every such update — **confirmed**.

## 3. The purge (`:830-835`, `:1125-1134`)

```php
830:        DB::table('tf_updates')->updateOrInsert($key, $row);
832:        // The FK parent now exists for the key, so the purge is safe: drop
833:        // the prior update's children, then write this ctor's facts fresh.
834:        $this->deleteUpdateChildren($key);
835:        $this->writeUpdateChildren($payload, $key);
```
```php
1125:    private function deleteUpdateChildren(array $key): void
1126:    {
1127:        foreach (self::UPDATE_CHILD_TABLES as $table) {
1128:            DB::table($table)
1129:                ->where('account_id', $key['account_id'])
1130:                ->where('seq', $key['seq'])
1131:                ->where('position', $key['position'])
1132:                ->delete();
1133:        }
1134:    }
```

**My own count of `UPDATE_CHILD_TABLES` (`:178-193`):14 entries** — `pts, pts_count, qts, date, message, messages, peer, from, max_id, still_unread_count, top_msg_id, folder_id, status, action`. The finding's 14 is correct. **Unconditional** — no config flag, no "row exists" check, no ctor comparison.

## 4. Update types that take the standalone branch

The branch is `str_starts_with($ctor, 'update')` — it is the **catch-all for every `update*` ctor** that isn't a message (`:500`, `MESSAGE_CTORS` = `message/messageEmpty/messageService`), isn't one of the 6 `RPC_RESULT_CTORS` (`:161-168`), and isn't a carrier (`:518`).

Concretely, per the shipped scheme `schema/sources/TL_telegram_v227.tl`, these are `other_updates` members that reach it (167 `update*` ctors exist in total):
```
317: updateUserTyping#2a17bf5c flags:# user_id:long top_msg_id:flags.0?int action:SendMessageAction = Update;
320: updateUserStatus#e5bdf8de user_id:long status:UserStatus = Update;
347: updateStickerSets#31c24808 flags:# masks:flags.0?true emojis:flags.1?true = Update;
368: updatePhoneCall#ab0f6b1e phone_call:PhoneCall = Update;
406: updateBotCommands#4d712f2e peer:Peer bot_id:long commands:Vector<BotCommand> = Update;
```
None declares a `seq` field — which is precisely why `:822-829` cannot derive a distinguishing `seq`, and none is threaded in from `:1037` (never reached). `updateChatUser` was **not** found in this v227 scheme by name; I could not establish it and name that as unproven (it may have been renamed in newer layers). Everything named above is proven present.

## 5. Guards

**None found.** Checked: `src/Laravel/config/teleframe.php` (only `TELEGRAM_WEB_ENABLED`, `TELEGRAM_RELAY_ENABLED`, `TF_RELAY_VAULT_TERMINAL` — all unrelated, `:219/:243/:256`); `IngestGateCommand.php:58` (`teleframe:ingest:gate`) is a live-credential backfill gate, not an ingest gate; `IngestConsumer.php:465` `$this->mirrorIngester !== null` only selects *which* ingester runs — the else branch (`:471`) is the shipped default and is exactly the path analysed. `teleframe:ingest` and `teleframe:daemon` run unconfigured.

## 6. Verdict

**REACHABLE — default configuration, no special setup.**

- **Config:** none. Shipped defaults; `supervisor.processes` default `'daemon,ingest'` (`teleframe.php:377`).
- **User action:** run `php artisan teleframe:daemon` and/or `php artisan teleframe:ingest` against a live MTProto user account, and simply **be in Telegram** — a contact goes online/offline (`updateUserStatus`), types (`updateUserTyping`), or installs a sticker set. Any two of these within one poll cycle collide.
- **Blast radius — narrower than "data loss", but real:**
  - The **parent `tf_updates` row is NOT lost.** `:830` is `updateOrInsert` on `(account_id,0,0)`, so the row survives; only its `constructor` column is **overwritten** by the newest ctor. PK is `(account_id, seq, position)` (`2026_09_14_200030_create_tf_updates_tables.php:45`).
  - **What is destroyed:** the 14 child tables' rows for that key — the previous standalone update's `pts`, `date`, `peer`, `from`, `status`, `action`, `messages` facts. So it is **loss of the previous standalone update's typed facts + its identity**, not loss of the fact-log row.
  - **Scope:** per-`account_id` (the key includes `account_id`), **not** cross-account. Multi-account setups are *not* required — a **single** account loses its own history.
  - **Not gated on a race window:** it is sequential, not concurrent. Any two standalone updates of the same account at any time — hours apart — collapse, because the key is a constant. Only *one* standalone update per account survives at any moment; the mirror retains exactly one `(account_id,0,0)` slot.
  - **Message rows are safe:** nested `message` goes to `writeMessage` (`:838-840`) → `tf_messages`, a different key space, not touched by `deleteUpdateChildren`.

**Unproven hop, named explicitly:** whether a specific `teleframe:poll` deployment (Bot API long-polling) reaches this — I established it does not reference the ingestor at all, so I do not claim it as a trigger.
