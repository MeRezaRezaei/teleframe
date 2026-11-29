# Handoff — TStore resume (2026-09-20, 16:48 UTC)

Status: **mid-session, session crashed mid-wave; work resumes.** This doc is
the state dart for the next agent. Goal source of truth: the 2026-09-20
storage verbatim (tail of `docs/verbatim.md`; day file
`docs/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md`).
Spec: `docs/superpowers/specs/2026-09-20-telegram-store-design.md`. Plan:
`docs/superpowers/plans/2026-09-20-telegram-store.md` (9 waves).
Coverage ledger chunk ids: S1–S11 in `docs/verbatim-coverage.md` §2b.

---

## 1. What this effort is (from the verbatim, byte-faithful intent)

The user wants the app's Backup section to become a full **Telegram-backed
store**: archive files, per-file sealed-or-raw (password or plaintext),
data channels whose media final hashes (Telegram document ids + our sha256)
get indexed, pretty-printed JSON metadata messages posted next to every
file so a human can spot it in Telegram, channel registry structures so a
fresh login rediscovers previous data/backup channels, each channel treated
as a **MinIO bucket** hot cache (fetch Telegram → cache MinIO for fast
delivery, evict cold objects, API intact, separate from Laravel Storage),
a Laravel Filesystem-like **facade** (`TStore::put/get/...`), a **4 GiB
chunk manager** (Telegram's exact cap), a **RabbitMQ** upload queue with a
sync no-queue option, **Temporal** schedules (both installed baremetal on
this OS), usable from the **update handler** and **single-shot** CLI.

The user also repeated the standing rule (goal chaining): when one goal is
done you don't stop — re-read the verbatim and continue with the next goal.

## 2. What is VERIFIED on disk (do not redo)

### 2a. Verbatim + docs (complete)
- `docs/verbatim.md` — appended the 2026-09-20 storage directive (full text).
- `docs/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md` — same, byte-for-byte.
- `docs/verbatim-coverage.md` §2b — S1–S11 chunk table added.
- `docs/superpowers/specs/2026-09-20-telegram-store-design.md` — full design (written 2026-09-20).
- `docs/superpowers/plans/2026-09-20-telegram-store.md` — 9-wave plan.
- `composer.json` — **modified (committed? NO — working tree)**: added
  `require-dev` `aws/aws-sdk-php ^3.395` + `temporal/sdk ^2.19` (both
  installed; `composer.lock` is gitignored). Keep these — phpstan needs the
  symbols.

### 2b. Wave 1 — pure foundation (src/Teleframe/Store/, all `php -l` clean)
| File | What |
|---|---|
| `ChunkPlanner.php` | 4 GiB chunk math: PART_SIZE 512 KiB, FREE_MAX_PARTS 4000 (2 GiB cap), PREMIUM_MAX_PARTS 8000 (4 GiB cap); `planChunks(size, premium)` + `planParts(chunkSize)` + `readPart(handle, chunk, part)`; zero-buffer streaming-by-part. |
| `StreamSealer.php` | one secretstream per chunk-document; `startSeal(key)→header`, `push(key, plain, final)`, `pull(key, cipher, finalExpected)`; header peeled off first slice; FINAL enforcement; wrong-key/truncation fail loud; empty chunk = header+push('',FINAL). |
| `ObjectManifest.php` | v2 object descriptor `{version,name,size,sha256,mode:raw\|sealed,mime,salt?,created,chunks[{n,size,sha256,wire_sha256?}]}`; `new()`/`fromArray()`/`toArray()`; `chunkDocName(n)` (sealed→wire_sha256, raw→sha256); hex64 validation. |
| `MetadataMessage.php` | `TFSTORE1: <name>` first line + ```json fence of pretty JSON; `render/manifest/parse/nameFromText`; zero-regex fence scan. |
| `ChannelRegistry.php` | title classification (`teleframe-store:`/`-data:`/`-backup:` → store/data/backup), `TFREGISTRY1: kind/bucket` message render/parse, `titleFor`. |

⚠ **Wave 1 has NO tests yet** (crashed before test writing). Needs
`tests/Store/{ChunkPlannerTest,StreamSealerTest,ObjectManifestTest,MetadataMessageTest,ChannelRegistryTest}.php`.

### 2c. Wave 4 — hot cache (landed from a cancelled parallel agent, all `php -l` clean, UNTESTED)
- `src/Teleframe/Store/Cache/HotCacheContract.php` — `get/put/touch/forget/evict/stats`.
- `src/Teleframe/Store/Cache/NullHotCache.php`
- `src/Teleframe/Store/Cache/MemoryHotCache.php` — TTL + LRU budget, clock-injectable.
- `src/Teleframe/Store/Cache/EvictionPolicy.php` — shared pure eviction math.
- `src/Laravel/Store/S3GatewayContract.php` + `AwsSdkS3Gateway.php` (aws sdk, path-style) + `MinioHotCache.php` (gateway-backed, metadata sibling keys).
- `tests/Laravel/Store/FakeS3Gateway.php`, `tests/Store/Cache/EvictionPolicyTest.php`, `tests/Store/Cache/MemoryHotCacheTest.php` — **written but NOT run**.

⚠ Do not blindly trust these files: they were produced by a cancelled subagent.
**Review each for zero-regex compliance and house style, then RUN the tests**
(`vendor/bin/phpunit tests/Store/Cache tests/Laravel/Store`). Fix and extend to
cover `MinioHotCache` (roundtrip via fake, eviction, failure→miss fallthrough).

### 2d. Pre-existing uncommitted work (NOT part of TStore — LEAVE ALONE)
`git status` shows M `AGENTS.md`, M `src/Core/MTProto/Transport/RelayServer.php`,
?? `src/Teleframe/Control/RelayTerminal.php`, ?? `tests/Teleframe/Control/RelayTerminalTest.php`,
M `docs/superpowers/plans/2026-09-20-control-layer.md` — these are from the
**Control-layer wave 2** effort (prior session). Do not revert, do not include
in TStore commits.

## 3. What is NOT done (resume here)

**Wave 2 — wire** (me, after W1 review):
6. `src/Teleframe/Store/ResilientCall.php` — wraps `scope->call()`: FloodWait sleep (capped), DcMigration scope-rebuild via factory, retry policy. Study `src/Teleframe/Daemon/AccountWorker.php:129-137,190-197` + `src/Core/Exceptions/Rpc/` first.
7. `src/Teleframe/Store/TelegramStoreChannel.php` — injectable call map (findChannel/createChannel/uploadPart/sendDocument/sendMessage/searchMessages/historyPage/deleteMessages/getFile) mirroring `TelegramVault`'s map pattern (`src/Teleframe/Backup/TelegramVault.php`); always-big upload (saveBigFilePart + inputFileBig), registry post/find (`TFREGISTRY1`), metadata post (`TFSTORE1`), media fetch via upload.getFile loop; **never buffer > part size**. Plus `tests/Support/FakeStoreApi.php` + `TelegramStoreChannelTest`.

**Wave 3 — index truth tables** (parallelizable with W2):
8. Migration `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php` (`tf_store_buckets`, `tf_store_objects`, `tf_store_media`) — copy style of `2026_09_14_200020_create_tf_documents_tables.php`.
9. `src/Teleframe/Store/Index/StoreIndexContract.php` + `MemoryStoreIndex.php` (plain-PHP, in-src) + `EloquentStoreIndex.php` + Models (`TfStoreBucket/TfStoreObject/TfStoreMedia`) — mirror `src/Teleframe/Mirror/Models/TfDocument.php` conventions. Tests incl. Pg-track run.

**Wave 5 — queue** (parallelizable):
10. `src/Teleframe/Store/Queue/UploadJob.php` (+ `jsonSerialize`/`fromJson`, passphrase redacted in `__debugInfo`), `UploadQueueContract.php`, `SyncUploadQueue.php` (inline), `AmqpUploadQueue.php` (ext-amqp direct, durable queue `tstore.upload`, topic exchange `teleframe.tstore`, ack/requeue-once/dead-letter). Tests: `UploadJobTest`, `SyncUploadQueueTest`, `AmqpUploadQueueTest` (live-gated `TELEFRAME_LIVE_AMQP=1`; ext-amqp 2.2.0 present here).

**Wave 6 — orchestration** (after W2+W3+W4+W5):
11. `src/Teleframe/Store/StoreService.php` — ports-in orchestrator: `put` (chunk plan → seal-or-raw → channel upload → metadata msg → index row; queue-dispatch optional), `get` (index → cache → channel → unseal), `exists/size/delete`, `syncRegistry`, `indexDataChannel`, `verify`, `prune`. `StoreServiceTest` with fakes for every port.

**Wave 7 — Laravel glue** (after W6):
12. config `teleframe.tstore` (driver memory|telegram, account, premium, buckets{}, cache{driver,null|memory|minio,ttl,max_bytes,s3{}}, queue{driver sync|amqp,amqp{}}, schedules{enabled}); provider binds (new public keys `teleclient.tstore.*`, see spec §Wire); `Console/TstoreCommand.php` (buckets,sync,put,get,ls,index,verify,prune,work,schedules); `Facades/TStore.php` + alias; `Teleframe::store()`. Tests.

**Wave 8 — Temporal** (parallelizable with W7):
13. `src/Laravel/Store/Temporal/NullSchedulePublisher.php` + `TemporalSchedulePublisher.php` (temporal/sdk ScheduleClient 127.0.0.1:7233, namespace `default`, no auth; schedules from config) + sweep workflow classes. Offline tests with mocked client; live-gated probe.

**Wave 9 — substrate + docs + gates**:
14. Optional `UpdateStored` listener for data-channel media indexing; single-shot proof; `bin/standalone-smoke.php` + `tests/Standalone/PlainPhpLoadTest.php` additions; `docs/store.md`; ledger status flip S1–S11 → done; AGENTS.md Consumer-modules row already lists Control — add Store row.
15. **Gates (final authority)**: `composer verify` green; `php bin/standalone-smoke.php` exit 0; `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` green.

## 4. Environment facts (verified 2026-09-20)
- PHP 8.3.33 CLI (ext-amqp 2.2.0, grpc 1.83.1, protobuf, sodium, redis) — project requires ^8.2.
- RabbitMQ 4.0.5 @ `127.0.0.1:5672` — UP, ext-amqp connected (vhost `/` + guests/others; create a dedicated `teleframe` vhost+user if used live).
- Temporal production server 1.31.2 @ `127.0.0.1:7233` (no-auth, MySQL-backed, namespaces incl. `default`) — UP.
- MinIO @ `127.0.0.1:9010`/`:9012` — **DOWN** (KES→Vault :8202 sealed, crash-loop). Code must degrade (hot cache misses → Telegram fallthrough). A throwaway local MinIO (`minio server /tmp/...`) can unblock live cache tests; do not touch the sealed production instance.
- Redis bus keys (`tg:*`, group `teleclient`) are frozen — TStore adds RabbitMQ/Temporal/S3 namespaced state, never renames those.
- Zero-regex hard rule applies to `src/Teleframe/Store/*` and `src/Core/*`.

## 5. Next-agent checklist (in order)
1. Read `docs/verbatim.md` tail (storage directive) + this handoff + spec + plan.
2. `git status` to confirm tree matches §2.
3. Review + run the Wave-4 cache tests; fix what needs fixing.
4. Write Wave-1 tests (5 files) and run them.
5. Execute Waves 2→9 per plan, updating this ledger as chunks land.
6. Run the three gates; on green, re-read the verbatim and chain the next goal (user rule: never stop at a finished goal).

Memory hooks: goal objective = "Execute the 2026-09-20 storage verbatim…" (set
in the crashed session; reset it on resume). Keep `docs/verbatim-coverage.md`
§2b statuses truthful — flip rows only when their deliverable is tested green.