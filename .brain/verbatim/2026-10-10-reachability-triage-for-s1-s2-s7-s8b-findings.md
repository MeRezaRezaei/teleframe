You are an L3 READ-ONLY reachability triage lane in the repo /home/me/Documents/projects/teleframe (a Laravel PHP package: Telegram MTProto client + Telegram-Cloud-backed document store + encrypted backup vault).

## ABSOLUTE RULES (violating any is a FAILURE)
- NEVER edit/create/stage/commit/revert/stash/checkout any file. Read + static reasoning only.
- NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB or object store, NEVER open a network connection.
- You MAY write throwaway probe scripts to /tmp ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a NAMED FAILURE you must report, not retry silently.
- Do NOT `composer install` or run the full phpunit suite.

## WHY THIS LANE EXISTS
A prior wave produced ~27 CRITICAL/HIGH findings. Priority = blast-radius x REACHABILITY. Reachability is UNPROVEN. Your job: CAN A SHIPPED, CONFIGURED-BY-DEFAULT ENTRY POINT ACTUALLY REACH IT? Triaging REACHABILITY, not re-verifying.

## METHOD (per finding)
(a) Find the shipped entry point — artisan command (src/Laravel/Console/TstoreCommand.php, BackupCommand.php), HTTP route, daemon loop, or registered handler.
(b) Walk the call graph from that entry to the defect. Quote each hop (file:line).
(c) Find any guard / feature flag / default config that short-circuits it.
(d) Verdict REACHABLE / UNREACHABLE / REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG; for REACHABLE give exact config + concrete user action; quote the guard or say plainly none found.

Key context — READ src/Laravel/config/teleframe.php CAREFULLY, the defaults decide almost every verdict here:
- `store.queue` => env('TELEFRAME_TSTORE_QUEUE', 'sync') — DEFAULT IS SYNC.
- `store.amqp.*` host/port/user/password default to 127.0.0.1:5672 and EMPTY user/password.
- `store.cache_ttl_seconds` default 600, `cache_max_bytes` default 67108864.
- `backup.driver` => 'telegram' default; `backup.allow_volatile` defaults FALSE; `backup.scheduled` defaults FALSE.
- `store.bucket_prefix` default 'teleframe-store:'.
Bindings for StoreService / HotCache / UploadQueue are in src/Laravel/Providers/TeleframeServiceProvider.php around lines 700-850.

## YOUR FINDINGS — STORE / BACKUP

**S1** `src/Teleframe/Store/StoreService.php:1518` + `.../TelegramTier.php:273` — `$entries[0]['fetch']` is invoked with ZERO args but every producer declares one required `string` parameter => ArgumentCountError on EVERY production document fetch.
- DECIDING QUESTION: is this the default path? `store.driver`/tier default — is Telegram the default tier, or is it premium/S3? (`store.premium` defaults FALSE.) Is the S3/Minio tier the default instead? Trace how the tier is selected in StoreService. If Telegram is not the default tier, S1 is NON-DEFAULT-ONLY — say exactly which config selects it. Also: is the zero-arg call guarded by a `is_callable`/`Closure::fromCallable` path that tolerates arity? Quote the exact invocation site and the producer signature.

**S2** `src/Teleframe/Store/MinioHotCache.php:97-123` — `isDataKey()` classifies by SUFFIX only, so DURABLE BACKUP chunks and manifests (keys that do NOT end in `.meta`) are swept as cache by `teleframe:tstore prune`.
- Determine: does the backup vault write into the SAME bucket/prefix that MinioHotCache sweeps? Compare the key construction in the backup chunk/manifest writers vs the sweep's prefix scan. If they use different buckets or prefixes, S2 is UNREACHABLE. Quote both key builders and the sweep's scan range. Which command runs the sweep (`teleframe:tstore prune`)? Is it manual or scheduled? Is Minio even the default hot-cache backend (`store.cache` defaults 'memory')? If the cache is in-memory by default, does MinioHotCache ever run by default?

**S7** `src/Teleframe/Store/StoreService.php:186-226` — `putFromJob()` never compares `$job->accountId` to `$this->accountId` => on the AMQP broker path, account B's payload executes against account A.
- DECIDING QUESTION: `store.queue` defaults to 'sync'. Is 'amqp' the default, or non-default? What exact config selects the AMQP broker, and is that broker even reachable by default (empty user/password, 127.0.0.1:5672)? With 'sync' as default, is putFromJob even called? Trace who invokes putFromJob and under which queue driver. If AMQP is opt-in, the verdict is NON-DEFAULT-ONLY and you must state the exact env vars. Then assess blast radius WITH that config: is it cross-tenant data write?

**S8b** `src/Teleframe/Store/StoreService.php:1766-1776` — `delete()` takes every id a prefix search returns with NO `str_starts_with` guard, so a sibling-prefix key can be deleted.
- Determine: is `delete()` on a shipped default path (which command/route/daemon calls it)? Under what key layout can a sibling prefix actually be matched — does the prefix search use a delimiter or a raw `LIKE`/`startsWith` that would over-match (e.g. `teleframe-store:` matching `teleframe-store:evil:`)? Is the backend an in-memory array (tests) or S3? If the default cache is 'memory' and the durable store is S3/Minio, is delete() reachable without external infra? Quote the search and the loop.

## DELIVERABLE — return ONLY this, no preamble
A markdown table, one row per finding (S1, S2, S7, S8b), columns:
| id | verdict | shipped entry point (file:line) | guard found (quoted) or "none found" | config + concrete user action that triggers it | blast radius |
Then:
- **REFUTED**: findings concluded UNREACHABLE-on-reachability-grounds despite a real defect — one short paragraph each.
- **WEAK EVIDENCE**: findings whose reachability you could not establish; name the unproven hop.
Quote code for EVERY verdict, and quote the DEFAULT config values you relied on.

I'll start by reading the config and the key source files.

`MinioHotCache.php` does not exist at the stated path, and my `'store'` grep returned nothing. Let me verify both carefully before concluding anything.

Two of my given paths/keys are wrong: config key is `tstore` (not `store`), and `MinioHotCache` lives at `src/Laravel/Store/`. Let me read the actual defaults.

Now the actual code. S1 first.

Telegram is the only shipped tier (`StoreService.php:100`), injected unconditionally. Now let me trace reachability of the fetch call sites and check the other findings.

Confirmed the arity defect is real by probe. Now S7, S8b, S2 in parallel.

Now S2: the MinioHotCache path and whether backup writes share the sweep.

Critical finding: tests inject a **zero-arity** closure while production declares a required param. Let me confirm the cache-miss precondition and the `get()` entry.

Now let me verify the S8b search semantics and the backup vault's key layout versus the sweep.

Let me verify the facade binding (a default-reachable entry for S8b) and the `ls`/over-match semantics.

I have everything needed. Let me confirm the final S2 detail: whether `MinioHotCache` and `S3DurableVault` share the bucket by default, and whether `forget()` differs from `evict()`.

All four findings traced. Results:

| id | verdict | shipped entry point (file:line) | guard found (quoted) or "none found" | config + concrete user action that triggers it | blast radius |
|---|---|---|---|---|---|
| **S1** | **REACHABLE** | `teleframe:tstore get` → `TstoreCommand.php:278` `$this->storeService()->get(...)` → `StoreService.php:255` `fetchChunkPlain(...)` → `StoreService.php:1518`. Second path: `TStore::get()` facade (`src/Laravel/Facades/TStore.php:24`) from any host app code. | **none found.** `StoreService.php:1518` is `$wire = (string) ($entries[0]['fetch'] ?? '')();` — zero args, no `is_callable`, no arity probe. `TelegramTier.php:269` guards only *callability*, then `:273` calls `($entry['fetch'])()` zero-arg — the guard passes and the arity error still fires. | **No non-default config.** Telegram is the ONLY shipped tier: `StoreService.php:100` `$this->tier = $tier ?? new TelegramTier;`, and the provider never passes a `$tier` (`TeleframeServiceProvider.php:850-861`). S3/Minio is *not* an alternative tier — it is only the hot cache (`tstore.cache`) and the `backup.driver=s3` vault. Required: `teleframe.tstore.account_id > 0` (else the channel factory throws first, `TeleframeServiceProvider.php:648-654`) + a real account. Action: `php artisan teleframe:tstore put <bucket> <name> <file>` then `get` it, or any `get` on a cache-miss. | Every cache-miss chunk read throws `ArgumentCountError`. `get` is 100% broken for any object not already in the hot cache; `verify` (`StoreService.php:1037`) reports per-chunk errors. Default `store.cache=memory` means the cache is process-local and empty in a fresh CLI process, so **the CLI `get` path misses on every invocation**. |
| **S2** | **REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG** | `teleframe:tstore prune` → `TstoreCommand.php:362` `$this->storeService()->prune()` → `StoreService.php:1059` `return $this->cache->evict();` → `MinioHotCache.php:97-123`. Manual command only (no scheduler found; the `--every-prune` cadence lives under `schedules --install`, which defaults to the `null` publisher). | **none found** in `evict()` — `MinioHotCache.php:101` `if (! self::isDataKey($object['key'])) continue;` and `:216` `return ! str_ends_with($key, '.meta');`. Note `forget()` (`:82-88`) *does* guard on `str_starts_with`, so only the sweep path is exposed. | Requires **both** non-defaults: `TELEFRAME_TSTORE_CACHE=minio` (default is `'memory'`, `teleframe.php` `tstore.cache`) **and** `TELEFRAME_BACKUP_DRIVER=s3` (default `'telegram'`). Both then share one bucket by design — `TeleframeServiceProvider.php:462` and `:717` both `$app->make(S3GatewayContract::class)`, bucket `'teleframe-tstore'`. Backup keys are `teleframe-backup/<setId>/chunks/<hash>` and `.../manifests/<seq>` (`S3DurableVault.php:118` `NAMESPACE='teleframe-backup'`, `prefixFor`/`chunkKey`/`manifestKey`) — **no `.meta` suffix**, so `isDataKey()` returns true. Action: run a backup, then `teleframe:tstore prune`. | Durably deletes backup chunks/manifests as if they were cache. Data loss, but requires an operator who explicitly opted into both S3 tiers. TTL=600s means chunks age out fast once swept. |
| **S7** | **REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG** | `teleframe:tstore work` → `TstoreCommand.php:379` `$queue->consume(static fn (array $payload): mixed => $service->putFromJob($payload), $max)` → `StoreService.php:186`. Also reachable via `SyncUploadQueue::enqueue` if a host binds a handler closure. | **Partial guard, wrong axis.** `TstoreCommand.php:371` `if (! $queue->isAsync())` blocks `work` under sync. `AmqpUploadQueue.php:356` `assertUsableIdentity` blocks guest/guest on non-loopback. Neither compares `$job->accountId` to `$this->accountId` — `putFromJob` (`StoreService.php:186-226`) never reads `$job->accountId` at all. | `TELEFRAME_TSTORE_QUEUE=amqp` (default is `'sync'`, `tstore.queue`) + `ext-amqp` + a reachable broker. Loopback defaults pass the identity preflight, so a local RabbitMQ with no credentials configured is the *lowest-friction* trigger. Action: `put --queued` on tenant A, `put --queued` on tenant B, then `teleframe:tstore work` — both jobs drain through the **singleton** `StoreService` (`TeleframeServiceProvider.php:836`), whose `accountId` comes from `tstore.account_id` at bind time. | Cross-tenant **data write** into the wrong account's channel: `uploadInline` posts B's payload bytes into A's bucket/channel, and `index->upsertObject($this->accountId, ...)` (`:1382`) files the row under A. Not a read/IDOR — an integrity + confidentiality breach via mis-scoped write. |
| **S8b** | **REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG** | `teleframe:tstore backup --prune=N` → `TstoreCommand.php:568` `$this->storeService()->delete($bucket, $objectName)` → `StoreService.php:368-370` → `messageIdsFor()` at `:1766-1776`. Also `TStore::delete()` facade. | **none found.** `StoreService.php:1769-1775` takes `foreach ($channel->findMessagesByNameIn($peer, $prefix, 100) as $entry) { $id = (int)($entry['id'] ?? 0); if ($id > 0) $ids[] = $id; }` — no name comparison. The backend is Telegram `messages.search` with `q` = the prefix (`UserAccountScope.php:201-203`), a **substring** match, not an anchored prefix — so `TFSTORE1: foo` also returns `TFSTORE1: foobar`. | Requires a real configured store (`tstore.account_id > 0`) and an explicit retention prune. Requires **two objects in one bucket whose names share a leading substring** (e.g. `report` and `report-q3`). Action: `teleframe:tstore backup --prune=1` while such a name pair exists. | Deletes sibling objects' metadata messages and chunk documents irrecoverably. `--prune=0` is guarded (`TstoreCommand.php:524`) but `--prune=N>0` is not, and the over-match hits *retained* neighbours, not the ones being pruned. |

---

## REFUTED

**S1 — the "zero-arg vs one-required-param" framing is confirmed, and there is no non-default escape.** I initially expected the S3/Minio tier to be an alternative that dodges this, but the tier is chosen at `StoreService.php:100` (`$tier ?? new TelegramTier`) and the provider's `singleton` at `TeleframeServiceProvider.php:850-861` never passes a `$tier` argument — S3 appears nowhere in the tier slot, only as the hot cache and the `backup.driver=s3` vault. So Telegram is not merely the default tier, it is the *only* one. Worth flagging for the record: the test suite masks this because `tests/Support/FakeStoreApi.php:386` produces `'fetch' => fn (): string => ...` (zero-arity), matching the call sites rather than the real producer at `TelegramStoreChannel.php:964` (`fn (string $fetchName)`). I confirmed the failure mode by probe rather than trusting the reading: calling that closure with zero args raises `ArgumentCountError: Too few arguments to function {closure}(), 0 passed and exactly 1 expected`. Note also that `TelegramVault.php:833/866` has the same one-param signature, so the backup vault's own `(entry['fetch'])($wire)` at `:228` passes an arg correctly — the store path is the outlier.

**S8b — the "sibling-prefix" hazard is real but requires Telegram's substring search, not a `LIKE`/raw-prefix over-match.** I expected a backend-side `LIKE`; the actual mechanism is different. The search goes over MTProto `messages.search` (`UserAccountScope.php:201-215`) with `q` set to the marker-plus-name string and `filter => inputMessagesFilterEmpty` — that is a **substring match server-side**, with no anchoring the client can rely on. The chunk documents (`chunkDocName` = a bare sha256/wire_sha256, `ObjectManifest.php:271-279`) are effectively collision-free, so the over-match bites on the **TFSTORE1 metadata message** line, where the name is free-form user text. This makes the finding narrower but no less real, and it also means a local filter would be the correct fix rather than a delimiter in the key.

## WEAK EVIDENCE

- **S2 — the trigger precondition is solid but the "no scheduler" half of my claim is not fully proven.** I confirmed `evict()` is called from exactly one place (`StoreService.php:1059`) via exactly one command (`TstoreCommand.php:362`), and that no `Schedule::` registration wires `tstore prune` (`teleframe.tstore.schedules` defaults to `'null'` → `NullSchedulePublisher`, and `tstore.backup.scheduled` defaults `false`). The unproven hop: I did not exhaustively rule out a host-supplied scheduler calling `TStore::prune()` on a timer. The verdict is driven by the two non-default config keys, which I did verify directly, so the finding's reachability does not rest on the scheduler question.
- **S7 — the cross-tenant outcome depends on one hop I could not close from source alone.** `putFromJob` provably never reads `$job->accountId`, and the `StoreService` that consumes it is a `singleton` bound with one `accountId` from `teleframe.tstore.account_id`. What I could **not** establish is whether any real deployment publishes two tenants' jobs onto the same `tstore.upload` queue (`AmqpUploadQueue.php:36` is a single hardcoded `const QUEUE = 'tstore.upload'` with a fixed routing key, which strongly suggests yes, but the queue is not namespaced per account in anything I read). If a host runs one worker per tenant against one shared broker, the defect still fires; the blast-radius claim of "cross-tenant" assumes the shared-broker topology that the constant queue name implies but does not prove.
