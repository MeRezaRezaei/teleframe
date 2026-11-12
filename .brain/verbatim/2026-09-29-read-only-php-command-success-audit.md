READ-ONLY STATIC AUDIT of a PHP repo at /home/me/Documents/projects/teleframe. You must NOT write, edit, or create any file. Do NOT run `git add/commit/push/checkout/stash`. Do NOT execute any artisan/bin command, no servers, no docker. Do NOT run the full test suite or `composer verify`. READ-ONLY: use `grep -rn`, `sed -n`, `wc -l`, and the read tool. Every bash command must be wrapped in a real timeout, e.g. `timeout -k 5 30 grep ...`. Never ask a question — decide and report.

GOAL: audit the class of bug "REPORTS SUCCESS, DID NOTHING" across exactly these 23 command classes:
  src/Laravel/Console/*.php  (AppCommand, BackfillCommand, BackupCommand, DaemonCommand, DoctorCommand, IngestCommand, IngestGateCommand, LoginCommand, PassportCommand, PollCommand, RegenerateCommand, RelayCommand, RoutingModeCommand, SchemaAuditCommand, SchemaUpdateCommand, SuperviseCommand, TstoreCommand, VaultAddAccountCommand, VaultAddAppCommand, VaultListCommand, VaultUseDefaultCommand)
  src/Teleframe/Notify/NotifyCommand.php

For EVERY command, answer this exact question: when (a) the config key is missing, (b) the driver/extension is absent (e.g. no redis ext, no amqp ext, no pdo), (c) the broker/Redis is down or unreachable, (d) Redis/stream is empty, (e) the account/app/set being named does not exist — does the command EXIT 0 (or return a value that Laravel treats as success) while printing something reassuring like "no accounts", "nothing to do", "disabled", "0 processed", "skipped", "healthy", "ok"?

A reassuring message plus exit 0 while doing no work IS the defect. A message plus a non-zero exit code / thrown exception / `Command::FAILURE` is CORRECT and must be recorded as "fails loud".

METHOD (per file):
- Read the whole `handle()`/`execute()` method and every subcommand/branch.
- Grep mechanically for the return/exit surface: `grep -nE "return (self::)?(SUCCESS|FAILURE|INVALID)|return [01];|exit\(|Command::|\\$this->error|\\$this->warn|\\$this->info|\\$this->line|->success|->warn" <file>`
- Note the SUCCESS constant value (Command::SUCCESS === 0, FAILURE === 1) so a bare `return;` in an `int`-typed handle() is a real finding.
- Guard-clause hunting: look for `if ($x === null) { ... return ...; }` early-returns, `?:` fallbacks, `?? []`, `catch (\Throwable) {}` that swallows, and config reads that default to '' / null / empty array.

ALREADY FIXED — DO NOT REPORT THESE: `teleframe:ingest` creating the consumer group; `teleframe:daemon` draining per rotation and reporting per-account errors; `teleframe:routing` existing and registered; `teleframe:backup status` failing when stale, `--list` showing per-generation history, and `prune` warning without its lock; `teleframe:doctor` having `--account=` and a bus probe; `teleframe:poll` no longer spinning forever on a 401. The webhook is not in scope (it is not a console command).

DELIVERABLE (terse, no praise, no narrative): a markdown table with one row per command, columns: `command` | `silent-success instance (or NONE)` | `fails loud where?` | `exit code on the silent path`. Then a short list of the TOP findings, each with `file.php:line` and a one-line quote of the actual reassuring string that would be printed. Quote the literal string from the code — do not paraphrase it.

Do not write any report file. Return the table and findings as your final message text.

I'll start by mapping the actual files.

21 Console files + NotifyCommand = 22 files. Mechanical pass on the return/exit surface first.

Now reading the specific silent-success regions.

`IngestCommand` has an error print with **no return** — noting that. Now the large commands.

Audit complete. 22 files read (21 Console + `NotifyCommand`); the prompt listed 21 Console names, all present.

| command | silent-success instance (or NONE) | fails loud where? | exit on silent path |
|---|---|---|---|
| `teleframe:app` | config empty → "No apps defined (teleframe.app.apps is empty) — nothing to register." (also `list`/`calls` variants) | unknown action, missing `--app/--call`, `runCall` throws → `RuntimeException` catch | 0 |
| `teleframe:backfill` | (1) all peers terminal-incl-**dead** → "…already terminal in the cursor ledger (nothing to crawl)"; (2) run ends with N dead peers, still `SUCCESS` | missing `--account`/`--peer` (:89), `$keys === []` (:133), flood-wait throw (:409) | 0 |
| `teleframe:backup` | NONE (verified all 5 actions) | unknown action/set (:78,:87), empty `paths` throws, memory-driver assert, no-manifest `STALE` (:316), verify missing/corrupt (:229) | — |
| `teleframe:daemon` | `--ingest-only --once` on empty stream → "Ingested 0 entries (0 forwarded)." | no accounts (:156), no valid accounts (:201), per-account `lastErrors` (:230) | 0 |
| `teleframe:doctor` | `probeBusIfConfigured()` returns 0 **printing nothing** when `RedisConnectionContract` unbound | missing api_id/hash, unreadable/missing account, unreachable Redis (PING/XLEN/DL → 1) | 0 |
| `teleframe:ingest` | `ensureGroup()` false → prints error, **no return**, falls to "processed 0 entries" | `consumeOnce()` exception propagates (uncaught → non-zero) | 0 |
| `teleframe:ingest:gate` | non-FK `clues` warned, then "Integrity OK — full schema is correct for this chunk" | bad account (:59), sync throw (:88), non-empty `fkClues` (:120) | 0 |
| `teleframe:login` | unknown `--account` label → "unknown vault account '…' — session kept in .env flow only." after "✅ Successfully Authenticated" | missing API id/hash, flood wait, resend cap, bad token (:249) | 0 |
| `teleframe:passport` | `flush` → "Nonce registry flushed (clear(\"\") sweep…)" having flushed nothing | unknown action, missing `--user`, replay probe (:118/:124), missing 2FA pw (:217) | 0 |
| `teleframe:poll` | NONE | (401 spin already fixed upstream) | — |
| `teleframe:regenerate` | NONE | `regenerate()` throws → uncaught | — |
| `teleframe:relay` | fatal `serveOnce` → `runPass` false → loop breaks → "Relay terminal stopped." | disabled (:98), no accounts (:106), unknown account (:118), non-loopback w/o secret (:138), RSA key (:170), bind throw (:249) | 0 |
| `teleframe:routing` | NONE | bad account/mode (:53/:60), null scope (:65), write throw (:106), shadowed rule (:136) | — |
| `teleframe:schema-audit` | NONE (returns 1 on any diff by design) | regeneration failure (:48) | — |
| `teleframe:schema-update` | NONE | fetch failure (:67), scratch-dir failure (:84), regen failure (:92), step failure (:123) | — |
| `teleframe:supervise` | exhausted/crash-looping children → renders table, returns `SUCCESS` unconditionally (:102) | unknown process (:65), empty spec set (:71) | 0 |
| `teleframe:tstore` | `ls` on a **nonexistent** bucket → "No objects in {bucket}."; `index` → "Indexed 0 media rows"; `work` sync driver → "Queue driver is sync — nothing to drain."; `schedules` → 'Watchdog: "backup" is NOT registered'; `buckets` → "No buckets registered yet" | unknown action, missing bucket/name, `verify` error (:356), missing service binding throws | 0 |
| `teleframe:vault-list` | NONE (empty table is the correct listing; missing table throws) | — | — |
| `teleframe:vault-add-account` | NONE | bad type (:36), missing app (:45), unknown app (:51), missing token (:68) | — |
| `teleframe:vault-add-app` | NONE | missing id/hash (:54) | — |
| `teleframe:vault-use-default` | sets a **revoked** account as default → "Default vault account is now …" | unknown id (:32), unknown label (:46) | 0 |
| `teleframe:notify` | `--check` with **zero** registrations → "no no-show alerts — every watched topic is within its expected window"; `work` sync → "Queue driver is sync — nothing to drain."; `topics` → "No topics registered yet."; `schedules --install` → "No watchdog registrations — nothing to install." | unknown action, `--register` without `--every`, missing `NotifyService`/`SchedulePublisher` bindings (throw) | 0 |

## Top findings

1. **`src/Laravel/Console/IngestCommand.php:48`** — `ensureGroup()` failure prints an error and **falls through**; the run ends at `:54` printing `"processed 0 entries"` and returning `self::SUCCESS`. The error text is literally `'Could not create the Redis consumer group — check the Redis connection.'` — a message saying the bus is broken, followed by exit 0. Only the downstream `consumeOnce()` throw saves it, and a host that rebinds `CONSUMER_CLASS` gets neither.
2. **`src/Teleframe/Notify/NotifyCommand.php:182`** — `'Watchdog check: no no-show alerts — every watched topic is within its expected window.'` prints when `$alerts === []`, which includes the case of **zero watched topics**. The backup no-show is structurally blind and reports healthy.
3. **`src/Laravel/Console/RelayCommand.php:284`** — `'Relay terminal stopped.'` + `return self::SUCCESS` (`:286`) after a *fatal* `serveOnce` throw, because `RelayListener::runPass()` (`src/Teleframe/Daemon/RelayListener.php:66`) swallows it into `$this->logger?->error(...)` — a `NullLogger` by default, so nothing is printed at all. Same shape as the already-fixed `DaemonCommand` "Daemon stopped." lie, unguarded.
4. **`src/Laravel/Console/SuperviseCommand.php:102`** — `return self::SUCCESS` after `render($rows)`, with no inspection of `status`/`restarts`/`lastExitCode`. Every supervised process can be exhausted (`Supervisor::tick()` "stay down and say so") and a systemd unit sees green.
5. **`src/Laravel/Console/BackfillCommand.php:185`** — `"backfill account=%d — all %d peer(s) already terminal in the cursor ledger (nothing to crawl)"` + `return 0`, where `terminalPeers()` includes `STATUS_DEAD` (`EloquentCursorStore.php:91`). A run where every peer died reports as nothing-to-do. Compounded by `:356` — a run ending `{… 3 dead, …}` still returns `self::SUCCESS`.
6. **`src/Laravel/Console/BackfillCommand.php:189`** vs `:356` — the summary line at `:345` prints the dead count in a normal `info()` and the command returns `SUCCESS`.
7. **`src/Laravel/Console/TstoreCommand.php:302`** — `"No objects in {$bucket}."` + `SUCCESS` conflates *bucket does not exist* with *bucket is empty*; `objects()` is called with no existence check. Same shape at `:330` `"Indexed {$count} media rows"` with `$count === 0`.
8. **`src/Laravel/Console/DoctorCommand.php:216`** — `if (! $container->bound(RedisConnectionContract::class)) { return 0; }` — the bus probe is **silently skipped** and `handle()` returns 0. On a host where the bus was never wired, `teleframe:doctor` exits green having checked no bus at all; its own comment calls the XINFO-miss case a place where "silence here reads as 'healthy'".
9. **`src/Laravel/Console/TstoreCommand.php:371`** and **`src/Teleframe/Notify/NotifyCommand.php:130`** — `'Queue driver is sync — nothing to drain.'` (notify: `'…The amqp driver (wave 2) adds a real broker.'`) + `SUCCESS`. Note the ext-absent case *is* loud (`NotifyServiceProvider.php:739` throws); the gap is the shipped default, where the queue is simply never real.
10. **`src/Laravel/Console/TstoreCommand.php:667`** — `'Watchdog: "backup" is NOT registered (set teleframe.store.backup.schedule.enabled).'` printed as `info()`, then `return self::SUCCESS` — a disabled backup no-show is a green run.
11. **`src/Laravel/Console/LoginCommand.php:382`** — `"unknown vault account '{$label}' — session kept in .env flow only."` (a `warn`) after `:286` printed `"✅ Successfully Authenticated"`, and `handle()` returns `self::SUCCESS` at `:326`. Vault-unavailable at `:402` is likewise a warn on a success exit.
12. **`src/Laravel/Console/VaultUseDefaultCommand.php:53`** — `"Default vault account is now '{$idOrLabel}' (saved to .env)."` + `SUCCESS` with no `isRevoked()` check, though `VaultListCommand.php:66` surfaces the same flag.
13. **`src/Laravel/Console/IngestGateCommand.php:123`** — non-FK `clues` are warned at `:111` and then `:123` prints `'Integrity OK — full schema is correct for this chunk'` + `SUCCESS`. Only `fkClues` gate the exit code.
14. **`src/Laravel/Console/RegenerateCommand.php:56`** — `return self::SUCCESS` on a report of `0 files, 0 types, …` if the engine silently regenerates nothing (no assertion on `$c['files']`), printing only `regenerated: 0 files, 0 types, …` as `info()`.
