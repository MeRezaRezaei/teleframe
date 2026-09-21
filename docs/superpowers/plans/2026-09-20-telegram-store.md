# TStore implementation plan — 2026-09-20

Spec: docs/superpowers/specs/2026-09-20-telegram-store-design.md (source:
2026-09-20 storage verbatim, chunks S1–S11). Waves are parallelizable where
noted; every wave ends green (`composer verify` + standalone smoke) before
fan-in.

## Wave 1 — pure foundation (no I/O) [me]
1. `Store/ChunkPlanner.php` — cap math (premium 4 GiB / free 2 GiB, 512 KiB
   parts, always-big), chunk plan {n, size, offset}, streaming reader from
   handle/generator. TEST ChunkPlannerTest.
2. `Store/StreamSealer.php` — one secretstream per chunk-object: init →
   push parts (streaming, 24 B header first), open side for download
   streaming; decrypt state machine reusing VaultCrypto primitives.
   TEST StreamSealerTest.
3. `Store/ObjectManifest.php` — v2 descriptor build/validate/to-array/from-
   JSON (sscanf-safe). TEST ObjectManifestTest.
4. `Store/MetadataMessage.php` — TFSTORE1 render/parse: first line marker +
   fenced pretty JSON. TEST MetadataMessageTest.
5. `Store/ChannelRegistry.php` — title classification (store/data/backup
   prefixes), TFREGISTRY1 payload build/parse, registry-plan diffing.
   TEST ChannelRegistryTest.

## Wave 2 — wire (scope-call seam) [me, after W1]
6. `Store/ResilientCall.php` — wraps scope->call: FloodWait sleep (cap),
   DcMigration scope rebuild (factory callback), retry policy.
7. `Store/TelegramStoreChannel.php` — injectable call map (findChannel,
   createChannel, uploadPart, sendDocument, sendMessage, searchMessages,
   historyPage, deleteMessages, getFile); registry post/find; media fetch
   (upload.getFile loop via ResilientCall); zero buffering > part size.
   TESTS TelegramStoreChannelTest + tests/Support/FakeStoreApi.php.

## Wave 3 — truth tables [agent A, parallel with W2]
8. Migration `2026_09_20_000100_create_tf_store_tables.php`
   (tf_store_buckets, tf_store_objects, tf_store_media).
9. `Store/Index/*` — StoreIndexContract, EloquentStoreIndex,
   MemoryStoreIndex, Models/TfStoreBucket|Object|Media.
   TESTS Index tests (+ Pg track run).

## Wave 4 — hot cache [agent B, parallel with W2]
10. `Store/Cache/*` — HotCacheContract, MemoryHotCache (TTL+LRU budget),
    NullHotCache; `Laravel/Store/AwsSdkS3Gateway.php` + MinioHotCache
    (S3GatewayContract, path-style 127.0.0.1:9010, graceful-down).
    TESTS cache tests incl. eviction + fallthrough.

## Wave 5 — queue [agent C, parallel with W2]
11. `Store/Queue/*` — UploadQueueContract, UploadJob (JSON payload),
    SyncUploadQueue, AmqpUploadQueue (ext-amqp, durable queue
    tstore.upload, manual ack, loud skip when absent).
    TESTS queue tests (amqp skipped without ext/broker).

## Wave 6 — orchestration [me, after W2+W3+W4+W5]
12. `Store/StoreService.php` — ports-in orchestrator: put (chunk plan →
    seal-or-raw → upload via channel → metadata message → index row),
    get (index → cache → channel stream → unseal), exists/size/delete,
    syncRegistry, indexDataChannel, verify, prune. Sync/queue dispatch.
    TEST StoreServiceTest (fakes for all ports).

## Wave 7 — Laravel glue [me, after W6]
13. config `teleframe.tstore`; provider binds (6 new public keys);
    `Console/TstoreCommand.php` (buckets, sync, put, get, ls, index,
    verify, prune, work, schedules); `Facades/TStore.php`; facade alias;
    `Teleframe::store()`. TESTS TstoreCommandTest + facade test.

## Wave 8 — Temporal [agent D, parallel with W7]
14. `Laravel/Store/Temporal/*` — NullSchedulePublisher,
    TemporalSchedulePublisher (ScheduleClient 127.0.0.1:7233 default ns),
    schedule spec from config, sweep workflow classes + activation probe.
    TESTS offline (mock client) + live-gated probe.

## Wave 9 — substrate + docs + gates [me, after W7+W8]
15. ✅ UpdateStored listener (`Laravel/Realtime/UpdateStoredTstoreListener`,
    opt-in `teleframe.tstore.listen`) + `StoreService::archiveMessageMedia`
    (S11 raw-update handler helper) + single-shot semantics proof
    (re-delivery collapses to one media row — StoreServiceTest +
    UpdateStoredTstoreListenerTest). ✅ standalone-smoke additions
    (Store block) + PlainPhpLoadTest lockstep.
16. ✅ docs/store.md; ✅ coverage ledger (S1-S11 done); AGENTS.md row update.
17. ✅ Full gates (2026-09-21): phpstan level-5 src OK; bin/standalone-smoke.php
    exit 0; TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg (11 tests/144 asserts);
    focused suite 425 tests/1358 asserts; full suite 1281 tests/16121 asserts/8
    skipped via phpunit.verify.xml (excludes leave-alone RelayFrameDialBridgeTest
    WIP syntax error). Committed 506f5bc7 → origin/main.

## Acceptance per verbatim chunk
S1 archive put/get ✓W6; S2 sealed/raw ✓W1/W6; S3 media index ✓W3/W6/W9;
S4 pretty JSON ✓W1; S5 registry ✓W1/W2/W6; S6 MinIO cache ✓W4; S7 facade
✓W7; S8 4 GiB manager ✓W1/W2; S9 RabbitMQ ✓W5; S10 Temporal ✓W8; S11
handler + single-shot ✓W6/W7/W9.
