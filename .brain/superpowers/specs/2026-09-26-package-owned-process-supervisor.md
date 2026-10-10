# Cycle 20 — a package-owned process supervisor (gap + design ruling)

Status: delivered in this cycle. Gap as extracted from the user's own words
(`docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:109`
— *"i wanted the package to be able to handle the thing by itself like
laravel horizon and also why the package cant be a full runing app by
ieslef"*). The gap is not re-derived here, only the rulings.

## Gap (verified, not re-derived)

`grep "pcntl_fork|posix_kill|Symfony\Component\Process"` over `src/` was 0
hits; the only `proc_open` was the DB dumper
(`src/Teleframe/Store/Backup/MysqlDumper.php:154`). All 18 commands under
`src/Laravel/Console/` are single-purpose FOREGROUND processes; nothing
keeps them alive, restarts them, or reports them. Meanwhile
`docs/scaling.md:18-33` handed the HOST a `config/horizon.php` to paste plus
a polling job to write — the exact delegation the verbatim rejects.

## Rulings

1. **The supervisor is a separate concept from the daemon.**
   `DaemonCommand` ("the multi-account supervisor") supervises *workers inside
   one process*. A process supervisor supervises *processes*. The public
   command name `teleframe:daemon` is NOT renamed and its behavior is
   untouched; the ambiguity is recorded here instead (renaming a shipped
   public command is a breaking change this cycle does not earn).
2. **Process seams are injected; nothing is spawned at construction.**
   `Supervisor` takes a `ProcessSpawnerContract` plus an injected clock and
   sleeper, so it is plain-PHP-constructible (`bin/standalone-smoke.php`).
   The only real implementation (`SystemProcessSpawner`) calls `proc_open`
   exclusively inside `spawn()`.
3. **Unknown process name is a loud refusal, never a skip.**
   `ProcessCatalog::specFor()` throws `UnknownProcessException` naming the
   known processes. A supervisor that silently supervises nothing is the
   failure mode a host cannot see.
4. **Restart-with-backoff is per process**, exponential from the config base
   delay, capped; a process past its restart cap is reported `exhausted` and
   is NOT respawned (loud, not a silent stop).
5. **The catalog is closed and shipped**: `daemon`, `ingest`, `tstore-work`,
   `relay` — the long-running commands the package already ships. Hosts extend
   by binding their own `ProcessSpec` list into the command, not by patching
   the package.
6. **Ops read-model reads state the package ALREADY records**: the
   `STRIKES_KEY` retry ledger, the `tg:stream:dead-letter` stream and the
   `tg:stream:updates` backlog (Horizon's "failed jobs" ledger already
   existed with no reader). No new storage is invented.
   **Honest gap recorded**: "daemon rotation state" is PROCESS-LOCAL
   (`Daemon::seat()` keeps seated workers in a mutable map in the daemon's own
   memory; nothing writes it anywhere durable). The ops model therefore
   reports `daemon_rotation: not-recorded` rather than inventing a store.
7. **The host writes nothing.** `php artisan teleframe:supervise` is the whole
   integration: no `horizon.php`, no polling job, no system unit file. Process
   names / delays come from `config('teleframe.supervisor')`, which ships with
   the package.

## Surface

- `src/Teleframe/Supervisor/` — `ProcessSpec`, `ProcessHandle`,
  `ProcessSpawnerContract`, `SystemProcessSpawner`, `ProcessCatalog`,
  `UnknownProcessException`, `ProcessState`, `Supervisor`, `OpsSnapshot`,
  `OpsReadModel`, `SupervisorSupport` (bind keys).
- `src/Laravel/Console/SuperviseCommand.php` — `teleframe:supervise`
  (`--once`, `--status`, `--process=*`).
- `src/Laravel/Http/Controllers/Dashboard/OpsController.php` + one dashboard
  section — `GET <prefix>/ops` JSON, `teleframe.ops.index`.
- `src/Laravel/SupervisorServiceProvider.php` — config merge, two bind keys,
  the command.
