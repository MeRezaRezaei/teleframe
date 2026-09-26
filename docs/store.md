# TStore — Telegram-backed File Storage (bucket-style, update-aware)

The storage verbatim (2026-09-20) surface: an archive **and** a
bucketed object store where the bucket is a Telegram channel, hot reads
are served from a MinIO-class cache, and media that flows through the
ingest pipeline is indexed so it can be fetched back by its Telegram
identity. Files land on Telegram either **raw** (readable by anyone who
can see the channel) or **sealed** (password-encrypted via Argon2id +
secretstream); separately, *data channels* — channels you post media to
for reuse elsewhere — get their documents indexed into `tf_store_media`
with the final Telegram hash, size, and mime.

> **Where it lives.** Everything is under `MeRezaRezaei\Teleframe\Store`
> (+ `Laravel\Store`, `Laravel\Console\TstoreCommand.php`, the `TStore`
> facade, and `Teleframe::store()`). The six container bind keys are
> public and stable: `teleclient.tstore.{channel-factory,index,hot-cache,queue,schedules,service}`.

## Concepts

- **Bucket = channel.** A bucket is a named Telegram channel this account
  created or joined. Bucket names carry a kind prefix (`teleframe-store:`,
  `teleframe-data:`, `teleframe-backup:`) so the registry can classify
  them (`ChannelRegistry`); the *data* kind is the media-indexing special
  case. One `StoreService` instance = one account; a channel factory
  resolves bucket → `TelegramStoreChannel`.
- **Object = files of one bucket.** `put` splits your file into chunks
  by the Telegram cap math (`ChunkPlanner`: 512 KiB parts, ≤ 4 GiB
  premium / 2 GiB free), uploads each chunk as a force-file document
  *named by its hash*, then posts a `TFSTORE1:` text message carrying a
  pretty-printed JSON manifest (`MetadataMessage`). `get` reads the
  manifest, fetches chunks by hash, and reassembles; `delete` removes the
  objects, messages, and cache entries.
- **Raw vs sealed.** `put --mode raw` posts plaintext chunks; a user who
  can read the channel can download and reassemble. `--mode sealed
  --passphrase …` seals each chunk with its own XChaCha20-Poly1305
  secretstream (24-byte header prepended, single `FINAL` push — the
  canonical single-seal wire). The manifest stores `wire_sha256`
  (ciphertext hash) + `sha256` (plaintext hash). Raw and sealed objects
  can coexist in one bucket.
- **Hot cache (S6).** Fetched chunks are fanned into a MinIO-class cache
  (`HotCacheContract`: `MemoryHotCache`, `MinioHotCache` over
  `S3GatewayContract`) under `<bucket>/<sha>/<part>` so repeat reads are
  fast; the cache is **separate from Laravel storage**, TTL + LRU-budget
  driven, evicts cold entries (`prune`), and fails **soft** — a cache
  miss or MinIO outage falls through to the Telegram fetch, never breaks
  the API.
- **Queued uploads (S9).** `put --queued` enqueues an `UploadJob` JSON
  payload on the `tstore.upload` queue (topic exchange
  `teleframe.tstore`) instead of uploading inline; `teleframe:tstore
  work` drains it. `SyncUploadQueue` is the zero-dependency default;
  `AmqpUploadQueue` uses ext-amqp (RabbitMQ on `127.0.0.1:5672` by
  default) and skips loudly when the extension or broker is absent.
- **Schedules (S10).** `teleframe:tstore schedules` asks the bound
  schedule publisher to describe what is installed. The default
  `NullSchedulePublisher` declares the seam and reports "skipped";
  `TemporalSchedulePublisher` (agent D's parallel wave) drives Temporal
  (127.0.0.1:7233, default namespace) when configured via
  `TELEFRAME_TSTORE_SCHEDULES=temporal`.

## Media indexing (S3/S11) — the "final hash from Telegram too" part

Three paths write into `tf_store_media` (keyed
`account_id + bucket + msg_id`, so every path is idempotent):

1. **History walk (exact, one-shot):** `teleframe:tstore index --buckets data:…`
   → `StoreService::indexDataChannel` walks the channel's messages and
   upserts one media row per document with the **Telegram-native**
   identity: `doc_id`, `access_hash`, `file_reference`, `size`, `mime`.
   Content `sha256` stays lazily `null` until bytes are pulled through
   the cache (content hashing requires the bytes; native hashes don't).
2. **Live updates (optional, promptness):** with `teleframe.tstore.listen`
   (`TELEFRAME_TSTORE_LISTEN=1`), `UpdateStoredTstoreListener` indexes a
   presence row the moment a data-channel document lands — right now, at
   message granularity — leaving `doc_id`/`size`/`mime` as zeros because
   the mirror defers the nested Document object. The next `index` walk
   overwrites the same natural key with exact values. Single-shot proof:
   redelivering the same update collapses onto one row (tested).
3. **Raw update path (exact, from the handler pipeline):**
   `StoreService::archiveMessageMedia(Update)` — S11's handler helper —
   takes the raw TL update array, and when it carries a document whose
   peer is a declared data channel, upserts full identity immediately
   (the bus path that has raw bytes). Non-document updates and
   undocumented peers are silent no-ops.

`TelegramStoreChannel::listAllRows` and the per-row `media.document`
extraction are the shared readers for both the walk and the helper.

## CLI — `php teleframe:tstore <action>`

| Action | What it does |
| --- | --- |
| `buckets` | List known buckets + kinds (`--buckets data` filters). |
| `sync` | Walk dialogs, classify by prefix, upsert the registry. |
| `put <bucket> <file>` | Upload an object (`--mode raw|sealed`, `--passphrase`, `--mime`, `--queued`). |
| `get <bucket> <name>` | Download by manifest name (`--passphrase`, `--out`). |
| `ls <bucket>` | List objects in a bucket. |
| `index` | Reconcile a data channel's media index (`--buckets data:…`). |
| `verify` | Re-fetch every chunk + assert hashes (`--passphrase`). |
| `prune` | Evict cold cache entries past their TTL/LRU budget. |
| `work` | Drain queued uploads (`tstore.upload`). |
| `schedules` | Ask the schedule publisher what's installed. |
| `publish <bucket> <msgId> <peer-json>` | Repost an indexed file to another peer **by its Telegram hash** — no download, no re-upload (`--caption=…`, or `--peer=…` instead of the third argument). |

The command is the container seam in one file: the six public bind keys
are resolved from the container and swapped offline in tests
(`TstoreCommandTest` uses fakes). The `TStore` facade and
`Teleframe::store()` hand you the same `StoreService` instance.

### Publishing by hash (`publish`)

For "posting them in our public channel we just pass the hash": the source
message must already be **indexed** (`teleframe:tstore index`), because the
`tf_store_media` row is what holds Telegram's `file_reference`. That row plus
the existing Telegram copy *is* the reference:

```bash
php teleframe:tstore publish data:pics 101 '{"_":"inputPeerChannel","channel_id":900,"access_hash":4242}' --caption="repost"
```

The file is never downloaded and never re-uploaded; the hash goes straight to
the wire as an `inputMediaDocument`, and Telegram serves it from the copy it
already has. The destination peer is validated first (it must be an
`inputPeer*`), and a source message with no stored reference **fails loudly
with a non-zero exit** — silently re-uploading would be exactly the cost this
feature exists to remove, so the CLI does not paper over it. In PHP the same
thing is `TStore::publishByReference($bucket, $msgId, $peer, $caption)`, a real
method on the facade rather than an `@method` docblock.

## Config (`config/teleframe.php` → `teleframe.tstore`)

`account_id` (env `TELEFRAME_TSTORE_ACCOUNT`), `passphrase`, `cache`
(`memory` default; minio requires the gateway + `S3GatewayContract`
bind), `cache_ttl_seconds`, `cache_max_bytes`, `bucket_prefix`
(`teleframe-store:`), `premium`, `queue` (`sync`|`amqp`), `amqp.*`,
`schedules` (`null`|`temporal`), `schedules_dsn`,
`schedules_namespace`, `listen` (`TELEFRAME_TSTORE_LISTEN`, default
off).

## Safe-by-default posture

- The **index flag is off** (`listen=false`): the mirror is the source
  of truth; live indexing is a promptness optimization, never a
  requirement. Nothing on the store path touches the network until you
  run a command or call the service with a live channel factory.
- Cache failures are **soft** — never throw-through to the caller.
- The store never uses regex in `src/Teleframe/Store` (zero-regex rule).
- `SyncUploadQueue` + `MemoryHotCache` + `MemoryStoreIndex` are the
  offline defaults, so the CLI and tests run without credentials,
  RabbitMQ, MinIO, or Temporal.

See `docs/superpowers/specs/2026-09-20-telegram-store-design.md` for
the design, `docs/superpowers/plans/2026-09-20-telegram-store.md` for
the wave breakdown, and `tests/Store` + `tests/Laravel/{Console,Realtime}`
for the coverage.