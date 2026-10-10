# TStore — Telegram-Backed Store (design spec, 2026-09-20)

Source of truth: the 2026-09-20 storage verbatim (docs/verbatim.md tail, chunks
S1–S11 in docs/verbatim-coverage.md §2b). Code wins over docs when they
disagree; this spec wins until code exists.

## Positioning

`src/Teleframe/Store/` is the next generation of the Backup section: the
Backup module (sealed sets, `teleframe-backup:<set>` channels, `TBMANIFEST1:`)
stays frozen for compat; TStore is the capability layer the verbatim asks
for — archiving, per-object sealed/raw, data-channel media indexing, pretty
JSON metadata messages, a login-time channel registry, a MinIO hot cache
treated per-channel-as-bucket, a Laravel Filesystem-like facade, a 4 GiB
chunk manager, RabbitMQ upload queue (or sync no-queue), Temporal schedules,
all usable from update handlers and single-shot CLI.

## Verbatim chunk mapping

| Chunk | Deliverable |
|---|---|
| S1 archiving | `StoreService::put/get/delete/exists/size` — post data to Telegram for later use elsewhere |
| S2 sealed-or-raw | per-object `mode: sealed\|raw`; sealed = per-object passphrase → Argon2id + XChaCha20-Poly1305 secretstream; raw = plaintext document usable directly from Telegram |
| S3 data channels + final hashes | `tf_store_media` index: Telegram-native document id / access_hash / file_reference + our chunk sha256; data channels declared and indexed (`teleframe-data:*`) |
| S4 pretty JSON metadata | every object post followed by a markdown message `TFSTORE1: <name>` + pretty-printed JSON in a code fence — spottable in Telegram, searchable by marker |
| S5 channel registry | registry message `TFREGISTRY1:` in every managed channel + `tf_store_buckets` truth table; `syncRegistry` walks dialogs (full pagination) on login so a fresh login rediscovers data/backup/store channels |
| S6 MinIO bucket cache | per-channel bucket (`tg-<bucket>`), fetch-TG→MinIO fast path, LRU+TTL eviction of cold chunks, API intact (falls through to Telegram), own gateway — never a Laravel Storage disk |
| S7 Laravel facade | `TStore` facade (alias added) + `Teleframe::store()` — Filesystem-flavored `put/get/exists/size/delete/stream` |
| S8 4 GiB chunk manager | `ChunkPlanner`: exact-cap chunking at 4 GiB (premium) / 2 GiB (free), 512 KiB parts, always big-file path (`upload.saveBigFilePart` + `inputFileBig`), streaming (never buffers a whole chunk in RAM) |
| S9 RabbitMQ queue | `UploadQueueContract`: `sync` (no queue, inline) default + `amqp` via ext-amqp (baremetal :5672), worker `teleframe:tstore work` |
| S10 Temporal schedules | `SchedulePublisher` via temporal/sdk (suggest + dev dep), namespace `default`, localhost:7233 no-auth; `NullSchedulePublisher` default; sweep workflows shipped, RoadRunner runtime documented |
| S11 handler + single-shot | `StoreService` instance-based (no static Laraval-isms), `archiveMessageMedia(Update)` handler helper, `teleframe:tstore` CLI one-shot |

## Layering (zero-regex in src/Teleframe/Store — string funcs, sscanf, strspn only)

```
src/Teleframe/Store/
  ChunkPlanner.php        pure cap math + chunk plan
  StreamSealer.php        incremental secretstream seal/open (4 GiB-scale, no whole-buffer)
  ObjectManifest.php      v2 object descriptor {version,name,size,sha256,mode,mime,chunks[]}
  MetadataMessage.php     TFSTORE1: markdown + pretty JSON renderer
  ChannelRegistry.php     title classification, TFREGISTRY1 payload build/parse, dialog sync plan
  TelegramStoreChannel.php channel-per-bucket wire ops (call-map injectable, like TelegramVault)
  ResilientCall.php       FloodWait sleep / DcMigration scope-rebuild wrapper
  StoreService.php        orchestrator (ports in, facade target)
  Index/StoreIndexContract.php + EloquentStoreIndex + MemoryStoreIndex + Models/
  Cache/HotCacheContract.php + MemoryHotCache + NullHotCache + (Laravel) MinioHotCache
  Queue/UploadQueueContract.php + SyncUploadQueue + AmqpUploadQueue + UploadJob
src/Laravel/
  Store/AwsSdkS3Gateway.php         (optional aws/aws-sdk-php)
  Store/Temporal/*                  (optional temporal/sdk) SchedulePublisher + sweep workflows
  Console/TstoreCommand.php         teleframe:tstore {buckets,sync,put,get,ls,index,verify,prune,work,schedules}
  Facades/TStore.php                facade
  Migrations/2026_09_20_*_create_tf_store_tables.php
config teleframe.tstore = {driver memory|telegram, account, premium, buckets{}, cache{driver memory|minio|null, ttl, max_bytes, s3{}}, queue{driver sync|amqp, amqp{}}, schedules{enabled}}
```

## Key semantics

### Chunking (S8)

- `PART_SIZE = 524288` (512 KiB, TDLib MAX_PART_SIZE). Premium cap
  `4 * 2^30` (8192 parts), free `2 * 2^30` (4096 parts) — the verbatim's
  "exact size" is the premium cap. Objects larger than the cap split into
  chunk-objects of exactly cap size (last one short). Every chunk-object is
  its own Telegram document, always `saveBigFilePart` (total_parts known).
- Upload streams from a seekable handle or generator; download streams
  part-by-part; no code path may buffer a full 2/4 GiB chunk in memory.
- Offsets stay 512 KiB-aligned (16-byte alignment implied).

### Sealed vs raw (S2)

- `mode: raw` posts the plaintext document (usable directly in Telegram).
- `mode: sealed` derives a per-object key (passphrase + fresh 16-byte salt,
  Argon2id13 as VaultCrypto) and seals the object's chunk stream with ONE
  secretstream per chunk-object (24-byte header prepended to the first
  uploaded ciphertext part). The manifest carries salt + mode, never the key.
  The Backup rotation-trap does not apply: each sealed object has its own
  salt/key, passphrase is per-object, rotation = re-put.
- Content addressing stays on PLAINTEXT sha256 (dedup + verify semantics);
  raw-mode chunk documents are named by that hash (as Backup does); sealed
  chunk documents are named by a hash of the CIPHERTEXT (raw names would
  leak presence of plaintext; sealed names must not equal the content hash).

### Metadata message (S4)

```
TFSTORE1: <name>
```json
{
    "name": "...",
    "size": 123,
    "sha256": "...",
    "mode": "raw|sealed",
    "mime": "...",
    "chunks": [ { "n": 0, "size": 123, "sha256": "..." } ],
    "created": "2026-09-20T14:30:00+00:00"
}
```
```

First line marker makes `messages.search` find objects by name; the pretty
JSON block is human-spottable in Telegram clients.

### Registry (S5)

- Every managed channel (store bucket) gets one registry message
  `TFREGISTRY1: {kind, bucket, created, caps}` — idempotent re-post guarded
  by search.
- `tf_store_buckets` is the local truth (channel_id, access_hash, kind:
  store|data|backup). `syncRegistry` walks ALL dialogs via full-cursor
  pagination, classifies by title prefix (`teleframe-store:`,
  `teleframe-data:`, `teleframe-backup:`), verifies/creates registry
  messages, upserts the table. A fresh login rebuilds local truth from
  Telegram itself — "each time i logged a telegram i understands the
  previous data chanels the backup chanesl".

### Media hash index (S3)

- `tf_store_media`: one row per media message in an indexed (data) channel:
  {bucket_id, msg_id, media_type, doc_id, access_hash, file_reference,
  size, mime, content_sha256?}. Native Telegram hashes indexed eagerly
  (from ingest/history walk); content sha256 computed lazily (on first
  fetch-through-cache) since it requires the bytes.
- The ingest `UpdateStored` flow already persists tf_documents; the store
  reconciles declared data channels from history (one-shot `index` action)
  and from live updates via an optional UpdateStored listener.

### Hot cache (S6)

- Granularity: per-chunk. Key `<bucket>/<object-sha>/<chunk-n>` in bucket
  `tg-<bucket>`. Read: cache → miss → Telegram → populate (if within
  budget) → serve. Touch on every read; eviction = TTL + LRU by
  `max_bytes` budget (evict coldest until under budget).
- Never a Laravel Storage disk: own `S3GatewayContract` (aws sdk optional,
  suggest section), own config. MinIO down (this host: KES/Vault sealed) →
  log + fall through to Telegram — the API stays intact.
- Sealed objects cache PLAINTEXT chunks only after successful decrypt;
  serving sealed data from cache without passphrase is opt-in
  (`allow_cached_plaintext`, default false).

### Queue (S9)

- `UploadQueueContract`: `enqueue(UploadJob): string`, `consume(callable
  $handler, int $max): int`. `SyncUploadQueue` = invoke inline (the
  "none queue" verbatim option, default). `AmqpUploadQueue` = ext-amqp
  direct (AMQPConnection/Channel/Queue, durable queue `tstore.upload`,
  topic exchange `teleframe.tstore`, manual ack after upload+index; skips
  loudly when ext/broker absent). Config `tstore.queue.driver`.
- Worker: `teleframe:tstore work` (amqp consume loop or sync drain).

### Temporal (S10)

- `SchedulePublisher` (temporal/sdk ScheduleClient, 127.0.0.1:7233,
  namespace default): schedules for verify sweep, prune, cache eviction,
  index reconcile (spec: cron strings from `tstore.schedules`). Default
  `NullSchedulePublisher` when sdk absent. Sweep workflow classes ship;
  executing workers needs RoadRunner — documented extension, like the
  StreamSocket proxy @todo. The CLI actions work standalone (cron-able)
  so capability does not depend on Temporal.

### Facade (S7)

```php
TStore::put('reports/q3.zip', $stream, mode: 'sealed', passphrase: '...');
TStore::get('reports/q3.zip', passphrase: '...'): string; // + stream()/exists/size/delete
Teleframe::store()->... // same service via the Teleframe face
```

`put/get` accept bytes, streams, or local paths; get serves from the hot
cache when warm. This is NOT Storage::extend — a separate facade + service,
exactly "diffrent from the laravel storage".

## Wire/rules compliance

- Zero `preg_*` in src/Teleframe/Store and src/Core (phpstan
  disallowedFunctionCalls): markers parsed with str_starts_with/substr/
  sscanf/strspn, hex checked with ctype_xdigit/strspn.
- No Redis wire key changes; new RabbitMQ/Temporal/S3 state is namespaced
  `tstore.*` / `tg-<bucket>` and additive.
- Public bind keys added (frozen three untouched):
  `teleclient.tstore.channel-factory`, `teleclient.tstore.index`,
  `teleclient.tstore.hot-cache`, `teleclient.tstore.queue`,
  `teleclient.tstore.schedules`, `teleclient.tstore.service`.
- Session strings stay credentials: config/env only, never logged.
- composer.json: `suggest` aws/aws-sdk-php + temporal/sdk; dev deps for
  analysis; ext-amqp detected at runtime (no composer dep).
- Migrations: curated additions in src/Laravel/Migrations
  (`tf_store_buckets`, `tf_store_objects`, `tf_store_media`).
- standalone-smoke: every Store module plain-PHP-constructible.
- Tests mirror src/ one class per file; live gates opt-in.
