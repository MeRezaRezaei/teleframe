# Backup-Store Remainder — Gap Analysis (2026-09-24 verbatim, deliverable area 2 remainder → Cycle 10)

> **Provenance:** verbatim `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`
> lines 38–60 (deliverable area 2: *"the app that converts telegram into a permanent backup
> storage"*). Area 1 (notification/logger core) shipped in
> `docs/superpowers/plans/2026-09-24-notification-core-design.md` + `src/Teleframe/Notify/`
> (topics `backup` / `backup.missing`, `NoShowWatchdog`, `FacadeSupport` keys
> `teleclient.notify.*`). This spec maps the area-2 **remainder** — DB-dump surface,
> channel/group non-bot targets, schedule default — against what TStore (`2026-09-20-telegram-store.md`,
> waves 1–9, verbaatim S1–S11) already ships, and names the gaps G1..G5 + the first
> implementable slice. The sibling design doc
> (`docs/superpowers/plans/2026-09-24-backup-store-remainder-design.md`) derives from the gap
> IDs below. Every inventory claim was verified by opening the file (skeptical stance).

## 1. Executive summary

The user's area-2 verbatim demands three deliverables on top of the already-shipped TStore
archive engine: **(a)** a **default Laravel install** that *"simply dump[s] the laravel
database and make[s] a backup from it in schedules to a channel"*; **(b)** the same backup
treatment for **channels and groups that are not bot chats** — where membership is granted by
adding people (*"you can add someone into them for backup"*) or by public channels with a
password on the payload (*"make them public but put pass on whatever you send there"*) —
*"it's only a matter of managing indexes"*; **(c)** the umbrella property that Telegram
becomes **permanent backup storage** (4 GiB chunks + pass + message-context metadata — S1–S11,
already shipped).

Repo reality: **TStore ships the engine** — 4 GiB chunk math (`ChunkPlanner`), streaming
sealed/raw upload (`StreamSealer`, `TelegramStoreChannel`), TFSTORE1 manifests
(`MetadataMessage`), the bucket registry (`ChannelRegistry`, kinds store/data/backup), truth
tables (`Store/Index/*`), hot cache, queue (sync|amqp), the schedule seam
(`Store/Schedules/SchedulePublisher`, null default), `teleframe:tstore` CLI, `TStore` facade
— **and today's notification core ships the watchdog half** (`NoShowWatchdog`, topics
`backup`/`backup.missing`, `WatchState`, `FacadeSupport::SERVICE_KEY` = `teleclient.notify.service`).

**The remainder is NOT a rebuild.** Nothing here touches the chunk/seal/metadata path (S1/S2/S4),
the registry classification (S5), the index truth tables (S3), the media-hash "pure" backup
kind (S3/S11 — `KIND_DATA` + `indexDataChannel` + `archiveMessageMedia` already cover "pass
the hash telegram gives us"), the queue (S9), or the Temporal seam (S10). What is missing is a
**db-dump surface that feeds the existing put path**, a **schedule default with heartbeat→
watchdog wiring**, and a **non-bot peer-target abstraction** (channel/supergroup membership
semantics). Gap IDs G1–G5 below are quoted with evidence + OO + effort.

## 2. The requirement as quoted slices (verbatim, area 2 remainder)

- **Permanent backup storage (umbrella)** — *"next thing is the app that converts telegram
  into a permanent backup storage"* (`:38`).
- **Default = Laravel DB dump on schedules** — *"also one thing is the default behaviour is it
  will be installed in a laravel so it can simply dump the laravel database and make a backup
  from it in schedules to a channel in accounts it has this kind is very important"* (`:49-51`).
- **Channels/groups, non-bot, add-people or public+pass, index management** — *"it's going to
  treat the same thing with channels and groups with the backup too but this time it can't be a
  bot chat but channels and groups have the ability that you can add someone into them for
  backup or you can make them public but put pass on whatever you send there and it's only a
  matter of managing indexes and so on"* (`:43-47`).
- Adjacent (already covered, NOT part of this remainder): *"one kind of backup is the kind
  that we do pure since we want to use the hash that telegram gives us as media hash
  somewhere else…"* (`:52-60`) — covered by `KIND_DATA` + `tf_store_media` (`StoreService::indexDataChannel`,
  `archiveMessageMedia`, plan W9/S11).

## 3. What EXISTS in this repo vs the requirement

| Demand | Status | Evidence (file:line, verified) |
|---|---|---|
| 4 GiB chunk manager (S8) | **EXISTS** | `ChunkPlanner::planChunks/planParts/readPart` (`src/Teleframe/Store/ChunkPlanner.php:46-142`) — 512 KiB parts, 2 GiB free / 4 GiB premium caps, streaming. |
| Streaming seal + raw path (S2) | **EXISTS** | `StreamSealer` secretstream per chunk-document (`StreamSealer.php:28-177`); `StoreService::uploadOneChunk` raw-vs-sealed (`StoreService.php:543-558`). |
| Metadata string as message context (S4) | **EXISTS** | `MetadataMessage` TFSTORE1 render/parse (`MetadataMessage.php:29-142`); manifest via `ObjectManifest` (v2, sha256, chunks). |
| Bucket registry incl. `backup` kind (S5) | **EXISTS** | `ChannelRegistry::classifyTitle` → store/data/backup; `PREFIX_BACKUP = teleframe-backup:` (`ChannelRegistry.php:44-48`); TFREGISTRY1 payloads. |
| Truth tables for objects/buckets/media (S3) | **EXISTS** | migration `2026_09_20_000100_create_tf_store_tables.php`; `StoreIndexContract` + `EloquentStoreIndex`/`MemoryStoreIndex`. Bucket rows carry kind + channel_id + access_hash — **no peer_type column** (`StoreIndexContract.php:14-21`). |
| Orchestrated put/get/verify/delete (S2/S3/S6) | **EXISTS** | `StoreService::put` accepts path/bare-bytes/stream (`StoreService.php:95-126`); `resolveSource` fstats + seekable reads; `ChunkPlanner::readPart` **fseeks** the source (`ChunkPlanner.php:119-142`). → **sources MUST be seekable**. |
| Queue seam (S9) | **EXISTS** | `UploadQueueContract` + `SyncUploadQueue` + `AmqpUploadQueue`; queued puts materialize non-path sources to tempfiles, paths pass through (`StoreService::buildJob:457-475`). |
| Schedule seam (S10) | **EXISTS — null default, maintenance-only** | `SchedulePublisher {install, describe}` (`Store/Schedules/SchedulePublisher.php:14-21`); `NullSchedulePublisher` default (`NullSchedulePublisher.php:14-31`); provider binds `teleclient.tstore.schedules` (`TeleframeServiceProvider.php:513-515`). No backup-dump schedule spec exists anywhere. |
| CLI + facade (S7) | **EXISTS — no backup/schedule actions** | `TstoreCommand` actions `buckets|sync|put|get|ls|index|verify|prune|work|schedules` (`src/Laravel/Console/TstoreCommand.php:42`); `Facades/TStore.php` accessor `teleclient.tstore.service`. |
| Watchdog half (area 1) | **EXISTS — not yet wired to any producer** | `NoShowWatchdog::register/touch/check` emits `topic.missing` alerts via the notify queue at Alert level (`src/Teleframe/Notify/NoShowWatchdog.php:41-209`); topics `backup` (Info) + `backup.missing` (Alert) preloaded (`Notify/Topic.php:51-52`); `teleclient.notify.service` anchored (`Notify/FacadeSupport.php:25`). **Nothing calls `touch('backup')` today.** |
| Add-member / join seams on the scope | **EXISTS — unused by TStore** | `UserAccountScope::inviteToChannel` (`src/Core/Services/UserAccountScope.php:373-387`, calls `channels.inviteToChannel`); `UserAccountScope::joinChannel` (`:322-328`, `channels.joinChannel`); `getParticipants` (`:396-409`, rights probe source). `channels.inviteToChannel#c9e33d54` present in the schema catalog (`src/Schema/schema/methods-mtproto.json`), the wire schema (`Core/MTProto/TL/Schema/UserScopeSchema.php:95`) and `RpcErrorCatalog`. |
| DB dump surface | **MISSING** | grep for `mysqldump|pg_dump|DatabaseDumper|proc_open` in `src/` → zero sinks that produce a DB dump; nothing feeds `StoreService::put` from a live dump. |
| Schedule default / heartbeat wiring | **MISSING** | `SchedulePublisher` installs sweeps only; no dump schedule spec; no `NoShowWatchdog::register('backup', …)` at boot; no `touch('backup')` after a successful put. |
| Non-bot peer targets (channels/groups) | **MISSING** | `TelegramStoreChannel::scopeApi` `findChannel` matches `'_' === 'channel'` only and `createChannel` fallback assumes the account owns the bucket (`TelegramStoreChannel.php:139-204`); `syncRegistry` CREATEs missing configured buckets (`StoreService.php:274-283`); `ensureRegistry` posts TFREGISTRY1 unconditionally (`TelegramStoreChannel.php:285-299`) — all owner/admin assumptions that break for member-only groups and non-admin public channels. |
| Backup-run ledger / provenance / restore | **MISSING** | `tf_store_objects` holds object identity (name/size/mode/manifest) but no run metadata (driver, database, schedule id, heartbeat ts, retention). `get()` returns bytes; no restore-to-DB surface. |
| Laravel integration for the remainder | **MISSING** | no `teleframe.store.backup` config block; no `teleclient.store.backup.*` bind keys; no `backup`/`schedule` command actions; no heartbeat→watchdog provider wiring. |

Layer sanity: wire speaks **227**, schema catalog **229** (`AGENTS.md` row) — the intentional
gap is untouched; the remainder uses the existing chunk/seal/metadata + scope-call surfaces
only. Zero new wire methods needed for the first slice (the add-member seam is
`channels.inviteToChannel`, already in all three catalogs).

## 4. THE GAPS

**G1 — No DB dump surface (and the seekable-source constraint it must obey).**
Evidence: TStore `put()` accepts path/bytes/stream but every source is fseek'd:
`ChunkPlanner::readPart` seeks (`ChunkPlanner.php:125`), the raw path hashes first then
uploads (two passes, `StoreService::rawChunkSha`/`uploadOneChunk`), and `resolveSource`
fstats resource sources (`StoreService.php:426-455`). A live `mysqldump|pg_dump` **stdout
pipe is not seekable** and would throw `LogicException('source stream is not seekable')`.
Why: `:49-51` *"simply dump the laravel database"*. OO: `DatabaseDumper` contract +
`MysqlDumper`/`PostgresDumper` that **spool to a seekable tempfile** (ruling: tempfile, not
pipe — see design §4) inside a vault-scope workspace, then hand the file path to the existing
`StoreService::put` path → `ChunkPlanner→StreamSealer` untouched. Effort M, risk M (the
process+spool lifecycle is the product).

**G2 — No backup schedule default + no heartbeat→watchdog wiring.**
Evidence: `SchedulePublisher` ships null-default and only installs maintenance sweeps
(`NullSchedulePublisher.php:14-31`); `NoShowWatchdog` ships with `backup`/`backup.missing`
topics but nothing registers it and nothing calls `touch('backup')` (grep touch( in
`Store/` → 0). Why: *"in schedules to a channel in accounts it has this kind is very
important"* (`:50-51`) + area-1 *"the update related to backup did not come in time"*.
OO: a schedule-spec builder (`BackupScheduleSpec`) feeding the EXISTING `SchedulePublisher`
seam (null default, Temporal host-side later), a boot-time
`NoShowWatchdog::register('backup', interval×2)` when enabled, and a heartbeat call after
every successful dump-put so a missed dump fires `backup.missing` through the shipped
watchdog. Effort S, risk L.

**G3 — No non-bot peer targets (channels + supergroups, membership semantics).**
Evidence: `findChannel` matches broadcast `channel` dialogs only; missing configured buckets
are CREATE'd (`StoreService::syncRegistry:274-283`); `ensureRegistry` posts unconditionally;
no peer-type distinction (a supergroup is a `channel` with `megagroup = true` in TL — same
`inputPeerChannel`, different rights); nothing uses the shipped
`UserAccountScope::inviteToChannel`/`joinChannel`. Why: *"channels and groups have the ability
that you can add someone into them for backup or you can make them public but put pass on
whatever you send there"* (`:44-47`). OO: peer-target rows (channel|group) + resolution via
dialogs + membership seam (`inviteToChannel` to add redundant accounts, `joinChannel` for
public peers) + rights-aware ops (post/search/delete) + `peer_type` on bucket truth rows +
TFREGISTRY1 payload extension. Effort M, risk M (rights probing is the subtle part).

**G4 — No backup-run ledger / provenance / retention + no restore surface.**
Evidence: `tf_store_objects` has no dump-provenance columns (driver/database/schedule id/
heartbeat ts) — grep shows only object-shaped rows (`StoreIndexContract.php:14-21`); `get()`
returns bytes, nothing pipes them into `psql`/`mysql`. Why: *"it's only a matter of managing
indexes"* (`:47`) — the dump set is a first-class indexable entity. OO: `tf_store_backup_runs`
table + `BackupRunIndexContract` (Eloquent + memory) + run rows (status, driver, database,
bucket, object_name, bytes, timestamps, heartbeat) + `restore()` surface (wave 2). Effort S-M,
risk L.

**G5 — No Laravel integration for the remainder (config, command actions, facade, provider
wiring).**
Evidence: config has `teleframe.backup` (legacy vault) and `teleframe.tstore` but no
`teleframe.store.backup`; `TstoreCommand` has no `backup`/`schedule` actions
(`TstoreCommand.php:42`); the only facades are `TStore`/`Notify`/`TF`; the provider binds
`teleclient.tstore.*` only (`TeleframeServiceProvider.php:426-527`). Why: *"it will be
installed in a laravel"* (`:49`) — the default-install posture. OO: config block + `TstoreCommand`
actions `backup`/`schedule` + `Facades/StoreBackup` + `BackupSupport` key anchor +
provider bindings `teleclient.store.backup.*` + standalone-smoke entries. Effort S, risk L.

## 5. The first implementable slice

**Smallest end-to-end that proves "dump one DB → existing put path → KIND_BACKUP channel →
heartbeat touches backup topic":**

- `DatabaseDumper` interface + `MysqlDumper` + `PostgresDumper` (injectable process runner,
  offline-testable with a fake binary) spooling to a vault-scope 0700 workspace; `DumpResult`
  with exit-code/stderr-tail/size; dump name `{database}-{Ymd-His}.sql`.
- `DatabaseBackupService` orchestrator: dump → `StoreService::put(bucket, name, spoolPath,
  MODE_SEALED, passphrase, 'application/sql')` → unlink spool (inline) → upsert run row →
  `NoShowWatchdog::touch('backup')` → `BackupRunReport`.
- `BackupRunIndexContract` + `EloquentBackupRunIndex` + `MemoryBackupRunIndex` + `TfStoreBackupRun`
  model + migration `2026_09_24_000100_create_tf_store_backup_runs_table.php`
  (+ `peer_type` column on `tf_store_buckets`, nullable — used in wave 2).
- Laravel: `teleframe.store.backup` config block; `TstoreCommand` actions `backup` + `schedule`;
  `Facades/StoreBackup` (accessor `BackupSupport::SERVICE_KEY`); provider bindings
  `teleclient.store.backup.{service,dumper,index,watchdog,schedules}`; boot-time
  `NoShowWatchdog::register('backup', interval×2)` when enabled.
- **Out of the slice (wave 2+):** channel/group non-bot targets (G3 — `PeerTarget`,
  `PeerMembership` invite/join), restore-to-DB (G4 half), Temporal dump-schedule install
  (G2 host side — the null publisher + CLI `schedule` status ship in the slice, the 
  heartbeat/warning wiring is live from day one), dump compression, basic-group (`chat`) peers.

**Idempotence/regen:** no generated artifacts, no schema-catalog change — regen gates are
explicitly NOT relevant (mission contract). New reversible provider bindings + config keys +
one migration only (curated ship dial via `teleframe:regenerate`).

**Verification:** `vendor/bin/phpunit tests/Store` (+ `tests/Backup` for the command);
`composer verify` (phpunit + phpstan L5 + standalone-smoke — every new core class
plain-PHP-constructible, zero regex in `src/Teleframe/Store/Backup/`, phpstan
`disallowedFunctionCalls` governs); long suites fired to CI via `gh` per the 2026-09-24
directive.

## 6. Open questions FOR THE USER (the "ask me after" gate)

1. **Target default:** the dump lands in a `teleframe-backup:` bucket on the account bound to
   `teleframe.tstore.account_id` (recommended — zero new account config), with targets
   overridable per config row?
2. **Group-target permission model:** ship the invite/add-member flow with the package account
   as the inviter (it holds admin) adding redundant accounts, AND/OR a documented "a human
   adds the account" path with `joinChannel` for public peers (recommended: both, join first)?
3. **Sealed default:** member targets are ALWAYS sealed (recommended — *"put pass on whatever
   you send there"*), with `raw` refused unless the target is an owned private channel?
4. **Restore surface** in wave 2: stream object bytes into `mysql`/`psql` stdin (a
   `DatabaseRestorer` mirroring the dumper) — confirm it is wanted before designing the
   permission/provenance rules.
5. **Watchdog window:** expectEverySeconds = schedule interval × 2 (recommended — one missed
   cycle plus grace) vs a fixed operator override?

## 7. RISKS + non-goals

- **Never "fix" the Layer-227-wire vs Layer-229-schema gap.** The remainder uses the existing
  chunk/seal/metadata path and existing scope-call surfaces; `channels.inviteToChannel` is the
  only new dial and it already ships in all three catalogs.
- **The legacy `teleframe:backup` vault is frozen and untouched.** New code lives in
  `src/Teleframe/Store/Backup/` (namespace `MeRezaRezaei\Teleframe\Store\Backup`), which is
  NOT the legacy `MeRezaRezaei\Teleframe\Backup` module. No behavior change to encrypted path
  vaults.
- **Session strings remain credentials.** Targets carry `chat_id`/username + peer_type, never
  session strings; DB credentials are read from env at run time and never persisted in index
  rows, queue payloads, manifests, or logs (mysqldump password via `MYSQL_PWD`/`PGPASSWORD`
  env, never argv — ps-safe — model the `TelegramStoreChannel` scope resolution rule).
- **Zero-regex hard rule.** All new `src/Teleframe/Store/Backup/*` code is zero-regex
  (`str_*`/`sscanf`/string funcs only).
- **Null defaults stay null-friendly.** Unconfigured, the backup service resolves and
  `backup` fails loud on first transport use (TStore unconfigured posture,
  `Facades/TStore.php:20-25`); the watchdog registers nothing and `NullSchedulePublisher`
  describes how to turn schedules on.
- **Logger must never swallow.** `DatabaseBackupService` logs at info on success and at error
  + ALWAYS rethrows on failure (AGENTS.md PSR-3 seam; `TeleframeClient` precedent).
- **Non-goals for this remainder:** the pure-hash media kind (S3/S11 shipped), the FTP/rsync
  side of the verbatim umbrella (`:38-39` — s3 is named there, and TStore's S3 role is the hot
  cache), Passport, MTProto-all bot/user dialing, and the bot/user app framework (separate
  deliverable areas of the same verbatim).