# Plan — Backup-Store Remainder: DB dump into TStore, channel/group targets, schedule default + watchdog heartbeat (OO, PHP/Laravel)

> **Date:** 2026-09-24 · **Status:** DESIGN (Cycle 10, deliverable area 2 remainder)
> **Provenance:** verbatim `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-51`
> (*"the app that converts telegram into a permanent backup storage"* … *"the default behaviour
> is it will be installed in a laravel so it can simply dump the laravel database and make a
> backup from it in schedules to a channel in accounts it has this kind is very important"* …
> *"channels and groups have the ability that you can add someone into them for backup or you
> can make them public but put pass on whatever you send there … it's only a matter of managing
> indexes"*). Parallel spec: `docs/superpowers/specs/2026-09-24-backup-store-remainder-gap-analysis.md`
> (gaps G1–G5; implementation starts only after the user's decision on its §6 asks).
> **Extends:** `docs/superpowers/plans/2026-09-20-telegram-store.md` (TStore waves 1–9, S1–S11 —
> the chunk/seal/metadata/registry/queue/schedule engine) and
> `docs/superpowers/plans/2026-09-24-notification-core-design.md` (Notifier: topics
> `backup`/`backup.missing`, `NoShowWatchdog`, `FacadeSupport` keys `teleclient.notify.*`).
> **This remainder = DB dump surface + group/channel non-bot targets + schedule default —
> NOT a rebuild.**

## 0. The problem, restated in this repo's terms

TStore already turns Telegram into a permanent archive: `StoreService::put()` chunks ≥4 GiB
objects into 512 KiB parts, seals them (`StreamSealer`), uploads them as hash-named documents
into a per-bucket channel, posts a TFSTORE1 metadata message, and keeps `tf_store_*` truth
rows. What the verbatim adds on top: **(1)** a **database dump surface** so a Laravel install
can *"simply dump the laravel database and make a backup from it in schedules to a channel"* —
today nothing produces a `mysqldump`/`pg_dump` stream, and the existing put path requires
**seekable** sources; **(2)** a **schedule default** — the dump recurs, and the shipped
Notifier watchdog (`NoShowWatchdog`, topic `backup` → `backup.missing`) is wired to it so a
missed dump alerts; **(3)** **channel/group non-bot targets** — backup buckets that are
supergroups/channels where the account is a *member* (added by a human or joined), with the
payload sealed (*"put pass on whatever you send there"*), and with the add-member seam
(`channels.inviteToChannel` — already in the schema catalog, the wire schema, and
`UserAccountScope::inviteToChannel`). Nothing below edits the chunk/seal/metadata path, the
registry classification, the queue, or the Temporal seam.

## 1. Namespace ruling + the OO shape

**RULING (namespace):** `MeRezaRezaei\Teleframe\Store\Backup\` → `src/Teleframe/Store/Backup/`
(PSR-4 root `MeRezaRezaei\Teleframe\` → `src/Teleframe/`). Candidates ruled out:

- `Teleframe\Backup` — **taken by the legacy vault module** (`src/Teleframe/Backup/`,
  `MeRezaRezaei\Teleframe\Backup`, frozen: `BackupRunner`/`TelegramVault`/`VaultCrypto`).
  The remainder must not squat on it; `Store\Backup` is a sub-namespace of the thing it
  extends (TStore), and its docblocks say "NOT the legacy vault".
- `Store\Dump` — under-names it: the module owns dump AND target AND schedule AND ledger.
- `Store\Backup` wins: it reads as "the backup half of the store", groups dumper +
  peer targets + schedule + ledger under one roof, and mirrors the `Queue/`, `Cache/`,
  `Index/`, `Schedules/` tenant sub-namespace precedent.

Layers (mirroring compose-not-own; every core class plain-PHP constructible, zero container
calls inside — the standalone-smoke gate):

```
Facade surface          Orchestrator                  Data / rules                Existing seams (NOT rebuilt)
Facades\StoreBackup ──▶ DatabaseBackupService ─────▶ DatabaseTarget, DumpResult ─▶ DatabaseDumper (MySQL|Pg)
   (Laravel sugar)      (dump→put→index→heartbeat)   PeerTarget (+ type rules)     └─ spool workspace 0700
TstoreCommand                                                                    StoreService::put  ─▶ ChunkPlanner
   backup|schedule ────┐                          BackupRunIndexContract ─────▶   └▶ StreamSealer (sealed)
Provider bindings ─────┤                          Eloquent | Memory                ├▶ TelegramStoreChannel (peer)
   teleclient.store.    │                                                          ├▶ MetadataMessage (manifest)
   backup.*            └── BackupScheduleSpec ──▶ SchedulePublisher (null|Temporal) └▶ StoreIndexContract
                            + NoShowWatchdog::register('backup')/touch('backup') ◀── heartbeat (Notify core)
```

## 2. Full class list (one line each)

**`src/Teleframe/Store/Backup/` (12 classes + 1 interface):**

| Class | Purpose | Key methods |
|---|---|---|
| `BackupSupport` (final) | plain-PHP bind-key anchor (Notify `FacadeSupport` precedent): the fixed `teleclient.store.backup.*` container seams | consts `SERVICE_KEY`, `DUMPER_KEY`, `INDEX_KEY`, `WATCHDOG_KEY`, `SCHEDULES_KEY` |
| `DatabaseDumper` (interface) | the dump contract — one method, spools a seekable file, never a pipe | `dump(DatabaseTarget, DumpWorkspace): DumpResult` |
| `DatabaseTarget` (final) | immutable DB descriptor {driver, database, host, port, user, socket?, tables?} — **no password field** (env-at-run only, ps-safe) | `argc(): list<string>` (argv, non-secret), `env(): array` (MYSQL_PWD/PGPASSWORD) |
| `DumpWorkspace` (final) | vault-scope spool dir: 0700 create, `tempnam('tfbk-')`, pending-file ledger, cleanup | `spool(): array{path, handle}`, `track(string)`, `release(bool $keepQueued)` |
| `DumpResult` (final) | one dump outcome {path, bytes, driver, database, started/finished unix, exit_code, stderr_tail} | `objectName(): string` (`{database}-{Ymd-His}.sql`), `toArray()` |
| `MysqlDumper` (final) | `mysqldump` streaming dumper — `--single-transaction --quick --no-tablespaces`, exit-checked, injectable proc runner | `dump(...)`, `probe(): ?string` |
| `PostgresDumper` (final) | `pg_dump` plain-SQL streaming dumper, exit-checked, injectable proc runner | `dump(...)`, `probe(): ?string` |
| `PeerTarget` (final) | one backup destination {bucket, peerId, accessHash, peerType channel\|group, mode, passphrase?, memberAccounts} — **never a session string** | `inputPeer(): array`, `toRow(): array` |
| `PeerTargetRegistry` (final) | config target rows → `PeerTarget` list; dialog walk classification (channel vs megagroup); owned-bucket fallback | `targets(): list<PeerTarget>`, `classifyPeerType(array $chat): string` |
| `PeerMembership` (final, wave 2) | membership seam: invite redundant member accounts via `UserAccountScope::inviteToChannel`, join public peers via `joinChannel`, rights probe via `getParticipants` | `ensureMember(scope, PeerTarget, list<int> $accounts): array`, `hasPostRights(scope, PeerTarget): bool` |
| `BackupScheduleSpec` (final) | builds the `SchedulePublisher->install()` payload from config interval: `{backup-dump, backup-watchdog-check}` + human `describe()` | `installSpec(): array`, `watchdogInterval(): int` |
| `DatabaseBackupService` (final) | **the orchestrator** — dump → `StoreService::put(sealed)` → run-row upsert → spool cleanup → `NoShowWatchdog::touch('backup')` | `backup(?DatabaseTarget, bool $queued): BackupRunReport`, `runs(string $bucket, int $limit): array` |
| `BackupRunReport` (final) | one run's truth {bucket, name, driver, database, bytes, chunks, sha256, mode, heartbeatAt, queued} | `toArray()` |
| `BackupRunIndexContract` (interface) | run ledger — provenance + retention (gap G4) | `upsertRun(arr)`, `listRuns(int $accountId, ?string $bucket, int $limit)`, `deleteRun(...)` |
| `EloquentBackupRunIndex` (final) | Eloquent impl over `tf_store_backup_runs` | as contract |
| `MemoryBackupRunIndex` (final) | array impl (tests / standalone / unconfigured) | as contract |

**Model + migration:** `Store/Index/Models/TfStoreBackupRun` (Eloquent), migration
`2026_09_24_000100_create_tf_store_backup_runs_table.php` (+ nullable `peer_type` string
column on `tf_store_buckets` — wave-2 use, added now so the schema ships once).

**`src/Laravel/` touchpoints:**

| Class/file | Purpose |
|---|---|
| `src/Laravel/Facades/StoreBackup.php` | new facade, accessor `BackupSupport::SERVICE_KEY`; static `backup()/runs()/schedule()/service()` (TStore facade precedent; the archive engine keeps its own facade — compose-not-own) |
| `src/Teleframe/Teleframe.php` (edit) | `storeBackup(): DatabaseBackupService` compose-not-own face (mirrors `store()` at `Teleframe.php:239`) |
| `src/Laravel/Console/TstoreCommand.php` (edit) | actions `backup` + `schedule` added to `ACTIONS` (`TstoreCommand.php:42`) in existing style; resolve backup seams via `BackupSupport` keys |
| `src/Laravel/Providers/TeleframeServiceProvider.php` (edit) | bind 5 `teleclient.store.backup.*` keys + boot-time watchdog registration + command/facade registration |
| `src/Laravel/config/teleframe.php` (edit) | `teleframe.store.backup.*` block (below) |
| `bin/standalone-smoke.php` (edit) | new `Store\Backup` block — every class plain-PHP constructible |

## 3. The DatabaseDumper contract — pipe vs tempfile RULED

**RULING: tempfile spool, never a live process pipe** — with hard evidence from the code we
extend: `ChunkPlanner::readPart()` **fseeks** the source (`ChunkPlanner.php:125-127` →
`LogicException('source stream is not seekable')`), and the raw+sealed upload paths read each
chunk **at least twice** (hash pass then upload pass — `StoreService::rawChunkSha:568-579` /
`sealChunk:595-624`; sealed builds the wire on a spool) while `get()`/`verify()` re-read it.
A `mysqldump | …` pipe is a single forward-only stream: it cannot be seeked or replayed, so it
cannot feed the existing put path without buffering a whole chunk in RAM — which violates the
S8 memory discipline. A tempfile is seekable, replayable, dies with the OS if the process
crashes, and is what queued puts already require (`StoreService::buildJob:457-475` — bytes/
streams are materialized to a tempfile; **paths pass through unchanged**). The dump therefore
**streams from the dump process to a spool file** (disk, not RAM), then the EXISTING
`ChunkPlanner→StreamSealer` path uploads from that seekable file. Peak RAM stays at one
512 KiB part; peak disk = one uncompressed dump.

Vault-scope safety: `DumpWorkspace` default dir = `teleframe.store.backup.spool_dir` →
`storage/framework/teleframe-dumps` (host Laravel storage; 0700, created with
`mkdir(…, 0700)`), `tempnam(prefix: 'tfbk-')`, file unlinked in `finally` after inline puts
and left for the worker after queued puts (`putFromJob` unlinks on success; workspace
`release(keepQueued: true)`). DB credentials are **env-at-run only**: `MYSQL_PWD` /
`PGPASSWORD` in the process env array (never argv — ps-safe), never in `DatabaseTarget`,
never in manifests, index rows, queue payloads, or logs.

```php
<?php
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\Store\Backup;

/** Spool a consistent snapshot of one database to a seekable file. */
interface DatabaseDumper
{
    /** @throws BackupException when the dump binary is absent, the dump fails, or the spool cannot be written */
    public function dump(DatabaseTarget $target, DumpWorkspace $workspace): DumpResult;
}
```

```php
final class DatabaseTarget
{
    /**
     * @param  list<string>|null  $tables  optional table whitelist; null = whole database
     */
    public function __construct(
        public readonly string $driver,        // 'mysql' | 'pgsql'
        public readonly string $database,
        public readonly string $host = '127.0.0.1',
        public readonly int $port = 0,         // 0 = driver default
        public readonly string $user = '',
        public readonly string $socket = '',   // mysql unix socket override
        public readonly ?array $tables = null,
    ) {}
}
```

`dump()` runs the binary through an **injectable process runner** so tests stay offline:
`callable(array $argv, array $env, string $cwd): array{exit:int, stderr:string}` (default =
`proc_open` passthrough via the `Symfony\Component\Process` seam if the host has it, else raw
`proc_open`); the dumper pipes the child's stdout **directly into the spool** with
`stream_copy_to_stream`-style fan-out (chunked writes, capped stderr tail kept in
`DumpResult::stderrTail`, last 4 KiB, `str_split`-safe). `DumpResult::exitCode !== 0` →
`BackupException` with the stderr tail (loud, never silent). A hung dumper is the scheduler's
problem (wave 3 Temporal), not an inline kill-bomb in the slice.

## 4. The chain: dump → chunk → seal → put → index → heartbeat → watchdog

One run, end to end (all steps existing-except-dump):

```
mysqldump|pg_dump ─▶ DumpWorkspace spool (seekable file, 0700)
 └─ DatabaseDumper::dump() ─▶ DumpResult{path, bytes, …}
      └─ DatabaseBackupService::backup()
           └─ StoreService::put($bucket, $objectName, $dumpResult->path, MODE_SEALED, $passphrase, 'application/sql')
                ├─ ChunkPlanner::planChunks($bytes, $premium)        [EXISTS — 4 GiB cap math]
                ├─ StreamSealer::startSeal/push per chunk            [EXISTS — "put pass on whatever you send there"]
                ├─ TelegramStoreChannel::putChunk + putMessage(TFSTORE1)  [EXISTS — hash-named docs + metadata msg]
                └─ StoreIndexContract::upsertObject                  [EXISTS — object truth row]
           ├─ BackupRunIndexContract::upsertRun(BACKUP_RUN row)      [NEW — "managing indexes"]
           ├─ DumpWorkspace::release()                               [inline: unlink spool / queued: worker owns it]
           └─ NoShowWatchdog::touch('backup')                        [NEW wiring — heartbeat]
                └─ (later, host-side) NoShowWatchdog::check() ─▶ WatchAlert ─▶ queue topic 'backup.missing'  [EXISTS]
```

- **mode ruling:** dump objects are `MODE_SEALED` by default; the passphrase comes from
  `teleframe.store.backup.target.passphrase` / env `TELEFRAME_STORE_BACKUP_PASSPHRASE`;
  member-only and public targets REQUIRE sealed (config merge refuses `mode=raw` for non-owned
  peers — a config row IS a decision).
- **object name:** `{database}-{Y-m-d-His}.sql` — unique per run, so a dump set is immutable
  append-only history; retention = `BackupRunIndexContract::listRuns` + a prune helper
  (`deleteRun` + `StoreService::delete`), wave 2 CLI `backup --prune=n` .
- **failure path:** any step throws → PSR-3 `error` log + **rethrow** (AGENTS.md: logging
  never swallows; the scheduler/queue owns retry) → `watchdog` is NOT touched (that is the
  point of the no-show alert).

## 5. The schedule default + heartbeat→watchdog wiring

**RULING:** the default install (verbatim: *"it will be installed in a laravel"*) ships
`teleframe.store.backup.schedule.enabled = true`, interval 86400 s (daily). Two halves:

- **Dump scheduling** rides the EXISTING `SchedulePublisher` seam (`Store/Schedules/*`), null
  by default: `BackupScheduleSpec::installSpec()` returns
  `['backup-dump' => ['interval_seconds' => …, 'activity' => 'teleframe:tstore backup'],
   'backup-watchdog-check' => ['interval_seconds' => min(registrations), 'activity' =>
   'teleclient.notify.check-no-show']]` handed to `teleclient.store.backup.schedules`
  (`NullSchedulePublisher` default → `describe()` says "set …=temporal (127.0.0.1:7233)" —
  exactly the tstore posture `NullSchedulePublisher.php:20-31`). Hosts without Temporal get a
  documented one-line cron (`0 0 * * * cd $APP && php artisan teleframe:tstore backup`).
- **Heartbeat → watchdog** is live from day one, no Temporal required: at provider boot,
  when `teleframe.store.backup.schedule.enabled`, resolve the Notifier
  `NoShowWatchdog` (`teleclient.notify.service` seam; falls back to a fresh
  `WatchState`-backed instance — plain-PHP constructible) and
  `register('backup', expectEverySeconds: interval × 2)` (spec §6 Q5 recommend: one missed
  cycle + grace; min 3600). After every successful `backup()`, `DatabaseBackupService` calls
  `$watchdog->touch('backup')` (a null watchdog = no-op, unconfigured-safe). The missed-dump
  alert then fires through the SHIPPED watchdog path: `check()` (host Temporal activity or
  `teleframe:notify checkNoShow`) → `WatchAlert` → queue topic **`backup.missing`** at
  Alert level (`NoShowWatchdog.php:173-208`) — the store never sends the alert itself.

## 6. Channel/group targets (wave 2 — designed now, splice order §8)

**RULING: a backup target is a channel OR a supergroup (megagroup) peer** — both are
`channel` TL objects and both dial as `inputPeerChannel`, so the EXISTING
`TelegramStoreChannel`/`scopeApi` send path (sendMedia/sendMessage with a peer array) works
for both unchanged. What changes is *membership semantics*, not the wire:

| Aspect | Owned broadcast channel (slice 1) | Group/supergroup target (wave 2) |
|---|---|---|
| Acquisition | `channels.createChannel` (existing `syncRegistry` fallback) | human adds the account, OR `joinChannel` for public peers, OR the account (as admin) runs `channels.inviteToChannel` to add redundant member accounts |
| Post rights | always | `PeerMembership::hasPostRights` probe via `getParticipants` (default group perms usually allow member posts; channels require admin) |
| Search/history | always | member-scoped; `ensureRegistry` becomes best-effort (skip TFREGISTRY1 post without post rights — classification falls back to title + config target rows) |
| Delete/prune | admin | only with admin; `deleteMessages` on non-admin targets → `BackupException` (surface in `backup --prune`) |
| Seal | default | **required** (*"put pass on whatever you send there"* — public target + sealed payload) |
| Registry truth | `tf_store_buckets.kind=backup` | same row + `peer_type` (`channel`\|`group`) + optional `username`/chat id; TFREGISTRY1 payload gains `peer_type` key |

- **Add-member seam is already real:** `channels.inviteToChannel` is in the schema catalog
  (`src/Schema/schema/methods-mtproto.json`), the wire schema
  (`Core/MTProto/TL/Schema/UserScopeSchema.php:95`), the error catalog, AND productized as
  `UserAccountScope::inviteToChannel` (`src/Core/Services/UserAccountScope.php:373-387`).
  `PeerMembership::ensureMember` wraps it in the store's `ResilientCall` (flood/migrate)
  posture; member accounts come from `PeerTarget::memberAccounts` (user ids/usernames —
  never session strings).
- **Index rows** (the verbatim's *"only a matter of managing indexes"*): the run ledger
  (`tf_store_backup_runs`) carries `bucket`, `peer_type`, `driver`, `database`, `object_name`,
  `bytes`, `status`, `heartbeat_at_unix`; object identity stays `tf_store_objects`; a bucket
  with `peer_type=group` is listed by `buckets` just like any other, so `get`/`verify` work
  identically across target types.

## 7. Laravel integration

**Config** (`src/Laravel/config/teleframe.php`, new `teleframe.store` group — the archive
engine's `teleframe.tstore` keys stay untouched; this block is the verbatim's **store backup
default install** surface):

```php
'store' => [
    'backup' => [
        'enabled' => (bool) env('TELEFRAME_STORE_BACKUP_ENABLED', true),
        'schedule' => [
            'interval_seconds' => (int) env('TELEFRAME_STORE_BACKUP_INTERVAL', 86400),
            'publisher' => env('TELEFRAME_STORE_BACKUP_SCHEDULES', 'null'),   // null|temporal
            'dsn' => env('TELEFRAME_STORE_BACKUP_TEMPORAL_DSN', '127.0.0.1:7233'),
            'watchdog_expect_multiplier' => (int) env('TELEFRAME_STORE_BACKUP_WATCHDOG_MULT', 2),
        ],
        'target' => [
            'account_id' => (int) env('TELEFRAME_STORE_BACKUP_ACCOUNT', 0),   // 0 = reuse teleframe.tstore.account_id
            'bucket' => env('TELEFRAME_STORE_BACKUP_BUCKET', 'default'),      // → teleframe-backup:default
            'peer_type' => env('TELEFRAME_STORE_BACKUP_PEER_TYPE', 'channel'),// channel|group (wave 2)
            'passphrase' => env('TELEFRAME_STORE_BACKUP_PASSPHRASE', ''),     // sealed default
            'mode' => env('TELEFRAME_STORE_BACKUP_MODE', 'sealed'),
            'members' => [],                                                  // wave 2: int[]|string[] user ids/usernames to invite
        ],
        'database' => [
            'driver' => env('TELEFRAME_STORE_BACKUP_DB_DRIVER', ''),           // '' = read host DB config (default)
            'host' => env('TELEFRAME_STORE_BACKUP_DB_HOST', ''),
            'port' => (int) env('TELEFRAME_STORE_BACKUP_DB_PORT', 0),
            'database' => env('TELEFRAME_STORE_BACKUP_DB_DATABASE', ''),
            'user' => env('TELEFRAME_STORE_BACKUP_DB_USER', ''),
            'socket' => env('TELEFRAME_STORE_BACKUP_DB_SOCKET', ''),
            'tables' => [],                                                   // optional whitelist
            // password: env-only at run time (MYSQL_PWD / PGPASSWORD) — never in config/rows/logs
        ],
        'spool_dir' => env('TELEFRAME_STORE_BACKUP_SPOOL_DIR', ''),            // '' = storage/framework/teleframe-dumps
        'queue' => env('TELEFRAME_STORE_BACKUP_QUEUE', 'sync'),                // sync|amqp (reuses tstore queue seams)
    ],
],
```

**Bind keys** (new, fixed, `teleclient.*` convention — `BackupSupport` constants):

```
teleclient.store.backup.dumper      → DatabaseDumper  (from teleframe.store.backup.database *)
teleclient.store.backup.index       → BackupRunIndexContract (Eloquent when tables exist, else Memory)
teleclient.store.backup.watchdog    → ?NoShowWatchdog (null-safe; Notify seams when bound)
teleclient.store.backup.schedules   → SchedulePublisher (NullSchedulePublisher default; Temporal rebind)
teleclient.store.backup.service     → DatabaseBackupService (built from the four above + TstoreCommand::SERVICE_KEY)
```

**Command** — `TstoreCommand` gains `backup` and `schedule` actions in existing style
(verify the action against `ACTIONS`, route through `match`, wrap `RuntimeException` →
`error` + FAILURE):

```
php artisan teleframe:tstore backup [--target=] [--queued] [--db[.driver=mysql|pgsql]] [--watch]
php artisan teleframe:tstore schedule              # describe publisher + watchdog registration status
```

**Facade** — `Facades/StoreBackup` (accessor `BackupSupport::SERVICE_KEY`), plus
`Teleframe::storeBackup()`; the archive facade `TStore` is deliberately NOT overloaded with
backup methods (compose-not-own: one facade per service).

## 8. First implementable slice + rollout waves

**Wave 1 — the contract's first slice (smallest end-to-end):** dump one DB → existing put
path → `teleframe-backup:` bucket (owned/joined channel) → heartbeat touches `backup` topic.

- New: `BackupSupport`, `DatabaseDumper`, `DatabaseTarget`, `DumpWorkspace`, `DumpResult`,
  `MysqlDumper`, `PostgresDumper`, `BackupScheduleSpec`, `DatabaseBackupService`,
  `BackupRunReport`, `BackupRunIndexContract`, `EloquentBackupRunIndex`,
  `MemoryBackupRunIndex`, `TfStoreBackupRun` + migration (runs table + `peer_type` column);
  config block; 5 provider bindings + boot watchdog registration; `TstoreCommand` `backup` +
  `schedule` actions; `Facades/StoreBackup`; `Teleframe::storeBackup()`; smoke additions.
- Tests (`tests/Store/Backup/` flat, repo convention): `MysqlDumperTest`/`PostgresDumperTest`
  (fake proc runner: success, non-zero exit + stderr tail, missing binary, seekable spool);
  `DatabaseTargetTest` (argv/env shape, no password leakage); `DatabaseBackupServiceTest`
  (fakes for dumper/store/index/watchdog — verifies the full chain incl.
  `watchdog->touch('backup')` on success and NO touch on failure); `BackupRunIndexTest`
  (+ Pg track); `TstoreBackupCommandTest`; `FacadeStoreBackupTest`.
- Acceptance (gates §10). **Not in the slice:** G3 targets (PeerTarget/Registry/Membership),
  restore-to-DB, Temporal schedule install, compression, basic-group peers, `--prune`.

**Wave 2 — G2 host side + G3 + restore:** `PeerTarget`, `PeerTargetRegistry`,
`PeerMembership` (invite via `UserAccountScope::inviteToChannel`, public join via
`joinChannel`, rights probes); `peer_type` surfacing in `buckets`/registry payloads;
sealed-required rule enforcement for non-owned peers; `DatabaseRestorer` (object bytes →
`mysql`/`psql` stdin, mirroring the dumper's process seam); Temporal
`TemporalBackupScheduler` install (dump + watchdog-check activities); `backup --prune=n`.

**Wave 3 — done-condition polish:** dump compression (gzip via the dumper), basic-group
(`chat`) peers (`inputPeerChat` + `addChatUser`), multi-account redundancy sweep (invite
missing members), report/retention polish, optional Laravel-queue host adapter (documented,
non-default).

**Done = the verbatim's area-2 remainder:** default Laravel install dumps its DB on
schedules into a channel (wave 1 live via cron + `schedule` status, wave 2 via Temporal);
the same treatment works for channel/group targets incl. add-member and public+sealed
(wave 2); the missed-dump alert fires on `backup.missing` (live from wave 1) — Telegram is a
permanent backup store with managed indexes.

## 9. Class constructors (signature sketch — plain-PHP, no facades inside)

```php
final class DatabaseBackupService
{
    public function __construct(
        private readonly int $accountId,
        private readonly DatabaseDumper $dumper,
        private readonly StoreService $store,           // existing seam — put/get/verify unchanged
        private readonly BackupRunIndexContract $runs,
        private readonly ?NoShowWatchdog $watchdog = null,   // heartbeat; null = no-op
        private readonly ?\Closure $now = null,              // injected clock (tests)
        private readonly ?LoggerInterface $logger = null,    // PSR-3, NullLogger default
    ) {}

    public function backup(?DatabaseTarget $target = null, bool $queued = false): BackupRunReport { /* §4 chain */ }
    public function runs(string $bucket = '', int $limit = 10): array { /* ledger */ }
}
```

`MysqlDumper`/`PostgresDumper` take `(?callable $runProcess = null)` (default: raw `proc_open`
argv/env/cwd); `PeerMembership` takes the scope + the store's `ResilientCall` seam; everything
else is pure data. No constructor touches the container or a facade — standalone-smoke-green.

## 10. Gates

- **Regen idempotence: NOT relevant** (no generated artifacts, no schema-catalog change —
  mission contract; the one new migration is curated ship dial via `teleframe:regenerate`).
- `composer verify` (phpunit + phpstan L5, src only) + `php bin/standalone-smoke.php` (exit 0 —
  every new `Store\Backup` class plain-PHP constructible, zero-regex in the new namespace,
  `disallowedFunctionCalls` governs).
- **Long suites → CI via `gh`** (2026-09-24 directive): fire the full-suite workflow once on
  push, `gh run watch` to confirm; package short suite stays the local gate.

## 11. Open design decisions + risks

- **DB password source** (spec §6 note): env-only `MYSQL_PWD`/`PGPASSWORD` at run time —
  never in `DatabaseTarget`, config, index rows, or logs. Alternative (host provides a
  `defaults-extra-file`/`.pgpass`) is a host-side option, not the package default.
- **Watchdog window**: interval × 2 default (grace), min 3600 — configurable override; a
  fresh install with no heartbeat yet must NOT false-alarm (`NoShowWatchdog::check()` grace
  rule already encodes this).
- **`ensureRegistry` in member targets**: without post rights the TFREGISTRY1 post is skipped
  (recorded in the bucket row); rediscovery for fresh logins then relies on title
  classification (`ChannelRegistry::classifyTitle`) + config target rows — registry truth
  stays indexible, never lost.
- **Sealed-required for non-owned peers** enforced at config-merge time (a row IS a decision)
  — `raw` on a public group is a config error, not a runtime surprise.
- **Spool disk cost**: one uncompressed dump on disk per run (chunk cap 4 GiB file); queued
  runs keep the spool until the worker ack-unlinks (`putFromJob`); a crashed worker leaves a
  `tfbk-*` file — `DumpWorkspace::sweep()` (wave 3) garbage-collects old orphans.
- **Session strings remain credentials.** `PeerTarget`/payloads carry ids/access hashes/
  usernames only; DB credentials env-only; nothing secret ever reaches Telegram-visible text.
- **Runtime cost zero when unconfigured**: all `Store\Backup` classes construct with
  memory index + null watchdog; `backup` throws loud on first transport use (TStore
  unconfigured posture).
- **Non-goals restated**: the pure-hash media kind (shipped S3/S11), FTP/rsync, Passport,
  MTProto-all, bot/user app framework — separate verbatim areas.