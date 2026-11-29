# Dead-config audit — a config key that is declared, documented, and read by nothing

Date: 2026-09-27
Scope: `src/Laravel/config/**` (5 files, 148 declared keys), plus new tests in `tests/Config/`.

## Why this is a defect class here, not a hypothetical

`docs/verbatim-goals.md` records **three** separate instances of exactly this bug, each
found by a different agent:

- `TELEFRAME_STORE_BACKUP_SCHEDULES` — declared and documented and read by nothing, so
  the recurring dump never fired.
- `user_lookup=field` — an advertised mode with no reader.
- The "4 GB chunks" claim — wrong in three places.

The ledger's own ruling on the class:

> a documented boundary is honest; a config key that is declared, documented and read by
> nothing is a promise the code does not keep.

And the owner's own words elsewhere: *"i want to be able to ... and the constraints must
have been managed"*.

A fourth instance the ledger still listed as open — `TELEFRAME_STORE_BACKUP_QUEUE`,
"deliberately NOT wired … to be either wired or removed, not silently left" — turned out
to be **stale**. It is wired. See the decision below.

## The method

Two read shapes count as a read, because the tree uses both:

- **(A) exact** — the full dotted literal inside a config accessor on a code line
  (`$config->get('teleframe.store.backup.queue')`).
- **(B) parent** — the parent block read in a file that then indexes the leaf
  (`$config->get('teleframe.backup')` + `$cfg['driver']`).

Three things never count as a read, and each of them has fooled a reader in this repo:

1. **A comment.** A key named in a docblock is not read.
2. **An error message.** `NullSchedulePublisher.php:29` tells the operator to
   *"Set teleframe.tstore.schedules=temporal"* — a key that does nothing. The string
   exists; the behaviour does not.
3. **The config file's own comment.** A key can describe itself in fluent prose and still
   be read by nothing at all.

Two dynamic readers are invisible to a literal grep and were found by hand:
`BackfillCommand::configInt()` builds `'teleframe.backfill.'.$key` (`BackfillCommand.php:499`,
called with `request_budget` at :210 and `flood_cap_seconds` at :211/:402), and
`BackupCommand` reads `'teleframe.backup.sets.'.$setId` (`:68`) handing the whole set row to
`BackupRunner`. Both are **READ**.

## Classification

| Key | Class | Evidence |
| --- | --- | --- |
| `teleframe.store.backup.enabled` | **READ-BUT-IGNORED** | read at `StoreBackupServiceProvider.php:289` and `:608`, then absorbed by `\|\|`. See below. |
| `teleframe.bus.stream` | DEAD | `StreamSchema::STREAM` used literally in `src/Teleframe/Bus/*`; no reader |
| `teleframe.bus.group` | DEAD | `StreamSchema::GROUP` literal; no reader |
| `teleframe.bus.reload_channel` | DEAD | `StreamSchema::RELOAD_CHANNEL` literal; no reader |
| `teleframe.bus.redis_client` | DEAD | zero occurrences outside the config file |
| `teleframe.tstore.bucket_prefix` | DEAD | `ChannelRegistry::PREFIX_STORE` (`:45`) is a class constant; zero readers |
| `teleframe.tstore.schedules` | DEAD | `TeleframeServiceProvider.php:667` binds `NullSchedulePublisher` in a closure that reads no config |
| `teleframe.tstore.schedules_dsn` | DEAD | only named in the `NullSchedulePublisher` error string |
| `teleframe.tstore.schedules_namespace` | DEAD | zero readers |
| `teleframe.notify.schedules` | DEAD | `NotifyServiceProvider.php:126` binds `NullSchedulePublisher`, no config read |
| `teleframe.notify.schedules_dsn` | DEAD | zero readers |
| `teleframe.store.backup.spool_dir` | DEAD | the only `DumpWorkspace` is `new DumpWorkspace` with no argument (`DatabaseBackupService.php:106`); the provider never constructs one |
| `teleframe.store.backup.target.peer_id` | READ-CONDITIONAL | `StoreBackupServiceProvider.php:476` (`targetRows()`); **added by this audit** |
| `teleframe.store.backup.target.access_hash` | READ-CONDITIONAL | `PeerTargetRegistry.php:144`; **added by this audit** |
| `teleframe.store.backup.target.peer_type` | READ-CONDITIONAL | `PeerTargetRegistry.php:153`, reached only when `peer_id` is non-zero |
| `teleframe.store.backup.target.mode` | READ-CONDITIONAL | `PeerTargetRegistry.php:158`, same gate |
| `teleframe.store.backup.target.members` | READ-CONDITIONAL | `PeerTargetRegistry.php:168`, same gate |
| the other 131 keys | READ | see `tests/Config/ConfigKeyRegistry.php::READ` for the per-key reader |

**Totals: 148 declared = 131 READ + 1 READ-BUT-IGNORED + 5 READ-CONDITIONAL + 11 DEAD.**

## The finding a grep cannot see: the master switch is absorbed

`teleframe.store.backup.enabled` **is** read, twice. Both readers fold it in and then gate
on the result:

```php
$enabled   = (bool) ($config->get('...enabled') ?? false) || (bool) ($config->get('...schedule.enabled') ?? false);
$scheduled = (bool) ($config->get('...schedule.enabled') ?? false);
if (! $enabled || ! $scheduled) { return; }
```

`!(A||B) || !B` simplifies to `!B`. The master term is **absorbed by the second disjunct**.
So with the shipped default `schedule.enabled = true`, setting
`TELEFRAME_STORE_BACKUP_ENABLED=false` skips nothing: the watchdog still heartbeats and
`teleframe:notify watch --check` is still scheduled hourly.

The config comment claimed the opposite — *"false = the service stays constructible but the
watchdog registration and schedule install are skipped"* and *"the top-level `enabled` master
switch gates the whole module"*. A host reading that file would believe a kill switch exists.

**To make it real, change `||` to `&&` at:**

- `src/Laravel/StoreBackupServiceProvider.php:289-291` (`backupWatchSource`)
- `src/Laravel/StoreBackupServiceProvider.php:608-609` (`scheduleBackupWatchdogCheck`)

## The ledger decision: `TELEFRAME_STORE_BACKUP_QUEUE` is WIRED

`docs/verbatim-goals.md` records this key as dead config *"deliberately NOT wired"*. That
record is **stale**. The wiring exists and it wins:

- `StoreBackupServiceProvider::registerUploadQueue()` reads the key at
  `src/Laravel/StoreBackupServiceProvider.php:331` and rebinds `TstoreCommand::QUEUE_KEY`
  (the shared `teleclient.tstore.queue`) at `:337`.
- `Container::bind()` is **last-write-wins** on the abstract.
- `composer.json` `extra.laravel.providers` lists `TeleframeServiceProvider` (which binds
  the same key at `TeleframeServiceProvider.php:645`) at **index 0**, and
  `StoreBackupServiceProvider` at **index 2** — so the backup's rebind lands last and wins.
- The tstore `StoreService` singleton (`:669-675`) resolves the queue **lazily** inside its
  closure, after every provider has registered, so it picks up the rebind.

The key is not merely read; it decides the driver that builds the one shared upload queue.
`'' | 'sync'` defers to `teleframe.tstore.queue` (a host's existing tstore config is
untouched), `amqp` names a driver, and anything else throws loudly at resolve time.

**Decision: WIRED. No provider change outstanding.** The resolution and its proof are
recorded in the config comment and pinned by a test
(`DeadKeyRegressionTest::test_the_backup_queue_key_is_wired_not_dead_config`).

Note the related trap: because the rebind is last-write-wins, setting the backup queue to
`amqp` also overrides `teleframe.tstore.queue` for the whole process. That is the documented
precedence, but it is a wider effect than "the backup's queue" suggests.

## Why no key was REMOVED

Removal is behaviour-visible and these keys are all a **documented design capability** that
the code intends to honour, not an accidental leftover. The honest state is "declared, not
yet wired, with the wiring site named" — the key stays, and its comment now says the truth.
The audit corrected **comments** and **added two missing keys**; it deleted nothing.

## Outstanding, and exactly where

None of these are in `src/Laravel/config/`, so they are reported, not done.

| Key | File:line to change |
| --- | --- |
| `teleframe.store.backup.enabled` (make the master switch real) | `src/Laravel/StoreBackupServiceProvider.php:289-291` and `:608-609` — `\|\|` → `&&` |
| `teleframe.store.backup.spool_dir` (wire the spool dir) | `src/Teleframe/Store/Backup/DatabaseBackupService.php:106` — `new DumpWorkspace` takes no dir; needs injection from `StoreBackupServiceProvider::registerService()` |
| …its lying twin | `src/Teleframe/Store/Backup/DumpWorkspace.php:26-28` claims "the Laravel provider passes the host storage/framework/teleframe-dumps dir when configured" — it does not |
| `teleframe.tstore.schedules{,_dsn,_namespace}` | `src/Laravel/Providers/TeleframeServiceProvider.php:667` — mirror `StoreBackupServiceProvider::registerSchedules()` (`:368-434`) incl. `TemporalClientResolver` |
| `teleframe.notify.schedules{,_dsn}` | `src/Laravel/NotifyServiceProvider.php:126` — same shape |
| the operator-facing lie | `src/Teleframe/Store/Schedules/NullSchedulePublisher.php:29` instructs the user to set a key that does nothing |
| `teleframe.bus.*` / `teleframe.tstore.bucket_prefix` (make real) | thread the values in place of `StreamSchema::*` and `ChannelRegistry::PREFIX_STORE` in `src/Teleframe/Bus/*` and `src/Teleframe/Store/ChannelRegistry.php` |

The five `schedules` keys are the SAME defect Cycle 19 already fixed twice — for
`teleframe.app.schedules` (`AppServiceProvider.php:217`) and
`teleframe.store.backup.schedule.publisher` (`StoreBackupServiceProvider.php:379`).
`tstore` and `notify` were the two rows left behind, and the provider's own docblock at
`StoreBackupServiceProvider.php:371-378` called that asymmetry "arbitrary rather than a
design ruling". It still is.

The watchdog itself is **not** stranded by the notify schedules gap:
`StoreBackupServiceProvider.php:620` schedules `teleframe:notify watch --check` on Laravel's
scheduler hourly, which is why the no-show check works today. It just does not go through
Temporal.

## One new key the code read but no config file declared

`store-backup.php`'s singular `target` block declared `peer_type`, `mode` and `members` but
**not** `peer_id` / `access_hash` — the two keys its own reader gates on
(`StoreBackupServiceProvider.php:476-479`). So the documented fallback was unreachable by
configuration alone. This audit added both (`peer_id`, `access_hash`, default `0`), which is
the same fix the ledger records for `task_queue`. Behaviour is unchanged: `targetRows()`
returns `[]` at `peer_id = 0`.

## The guards, so this cannot rot again

Three test classes in `tests/Config/` (37 tests):

- `ConfigKeyRegistry` — the classification table. Every one of the 148 keys, with a reader
  or a proof that nothing reads it.
- `DeclaredKeyCoverageTest` — the guard on the **registry**. A key on disk with no
  classification fails; a classification with no key fails; a key the audit calls dishonest
  must carry the marker **in its own comment**; the totals are pinned so the table cannot
  shrink to fit.
- `DeadKeyRegressionTest` — the guard on the **classification**, and the falsification
  target. A DEAD key that gains a reader while its comment still says DEAD **fails** and
  names the reader's `file:line`. Wiring such a key is welcome — but the comment must be
  corrected in the same change, or the audit starts lying.
- `BackupMasterSwitchInertTest` — pins the *provider expression* that makes the master
  switch inert, so fixing `\|\|` → `&&` without correcting the config comment fails.

Each was falsified: stripping an `INERT` marker, adding an unclassified key, giving a dead
key a reader, re-classifying the wired queue key as dead, and stripping the master-switch
warning each produced a failure (1–4 depending on the case). See the report.

`tests/Config` has **no entry in `phpunit.xml.dist`** — it runs by path
(`vendor/bin/phpunit tests/Config/`) but not in the default suite. Adding
`<testsuite name="Config"><directory>tests/Config</directory></testsuite>` is a one-line
change for whoever owns that file.
