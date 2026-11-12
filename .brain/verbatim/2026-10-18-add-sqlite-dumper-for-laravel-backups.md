You are one of several parallel lanes in the git repository /home/codeh/Documents/projects/teleframe (PHP/Laravel + raw-MTProto Telegram package). Read AGENTS.md first — it is the operating contract, especially: never run the full suite (`composer verify` / bare `vendor/bin/phpunit` are FORBIDDEN, they stall 15+ min); every command carries `timeout -k 5 <secs>`; **DO NOT COMMIT, DO NOT PUSH**; the credential guard `php bin/scan-credentials.php` must stay exit 0. Other lanes own OTHER files — touch only what your task names.

# YOUR LANE: THE PACKAGE SHIPS NO SQLITE DUMPER, SO V1.3'S "DEFAULT BEHAVIOUR" REFUSES ON A STOCK HOST

## The operator's own words — this is the spec
`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`:
> *"also one thing is the default behaviour is it will be installed in a laravel so it can simply dump the laravel database and make a backup from it in schedules to a channel"*

**A stock Laravel host's default database IS SQLite.** And the package ships `MysqlDumper` + `PostgresDumper` only. Measured 2026-10-18 by the host-install gate:
```
✗ V1.3 the default behaviour: the host's own Laravel database dumped on a schedule into a channel
   shipped-dumper-cannot-dump-sqlite
```
So the operator's *default behaviour on install* is a refusal on the framework's own default database.

## What to do
1. **Read first**: `src/Teleframe/Backup/` in full — especially the `DatabaseDumper` contract, `MysqlDumper`, `PostgresDumper`, and wherever the dumper is RESOLVED from a connection's driver. Also `src/Laravel/Console/BackupCommand.php` and `tests/Backup/`.
2. **Add a `SqliteDumper`** on the same contract, following the existing dumpers' shape exactly. It must produce a real, restorable SQLite dump from a live SQLite connection using the shipped seam — read how the other two do it and match the OUTPUT contract, because a dump that cannot be restored is not a dump. `tests/Backup/` likely has a restore path; use it.
3. **Register it** wherever the other two are registered/discovered, so a `sqlite` connection resolves it with no configuration.
4. **Update the host-install proof** `bin/prove-v1/v13-laravel-db-backup.php`. It currently asserts the refusal (`shipped-dumper-cannot-dump-sqlite`) and supplies a host-side `DatabaseDumper` to get real bytes. **Replace that refusal with the shipped dumper actually running against the host's own database**, and keep every other check in that file exactly as it is. Do not weaken any other check to make this pass.
5. **Tests**: add targeted coverage under `tests/Backup/` for the new dumper, using the existing fakes/harness in that directory. Do not add a test that runs the full suite.

## Verification — run these and PASTE the output
```bash
timeout -k 5 60  php -l <your new file>
timeout -k 5 180 vendor/bin/phpunit tests/Backup --colors=never          # targeted directory
timeout -k 5 900 php bin/prove-host-install.php                          # V1.3 must be ✓ with no host-supplied dumper
timeout -k 5 300 php bin/scan-credentials.php
```
The host gate needs a fresh Laravel install; if composer is slow, set `TMPDIR=/tmp/lane-sqlite` and, if the machine's global composer config pins a broken mirror, `COMPOSER_HOME=/tmp/lane-sqlite/composer-home`.

**RED FIRST**: paste the failing `V1.3` line BEFORE your change, and the ✓ line after. A gate never observed failing is not a gate.

## Rules
- Follow the existing dumpers' conventions; do not invent a parallel style.
- Zero `preg_*()` outside `src/Laravel`, `src/Schema`, `src/Bot` (phpstan enforces). This is `src/Teleframe`, so **zero regex** — parse with string functions.
- If the restore path cannot round-trip a SQLite dump faithfully, say so plainly and report it rather than shipping a lossy dumper. An honest limitation is worth more than a green gate that lies.
- Do not edit `bin/prove-host-install.php`, `.brain/`, or any other lane's files.

# RETURN
The files you created/changed, the RED and GREEN gate lines pasted, the targeted test result, and a plain statement of what the new dumper does and anything it cannot do.

I'll start by reading the operating contract and the code I own.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Main session hit upstream 400s and was interrupted; validating whether this lane is still alive or wedged before re-dispatching anything.

Nothing was written yet — working tree is clean. Starting from scratch. Setting the goal first, per AGENTS.md standing rule 1.

Now the surrounding pieces — service, workspace, config, and how `probe()` is used.

Let me start the baseline gate run in the background (fresh Laravel install, so it's slow) while I continue reading.

While that runs, let me measure exactly what PDO returns for SQLite — literal typing is the fidelity question.

Other lanes are mid-edit in this shared tree — that's what broke the V1.5 probe. Let me check the baseline result and see what the gate reads from the repo.

Baseline running against pristine HEAD. Now the dumper:

Baseline at pristine HEAD is PASS with V1.3 ✓. Now the proof — replacing the refusal with the shipped dumper:

Now the section that resolves the dumper and installs the substitute:

Now removing the host-supplied binding and capturing the run window:

Now the checks themselves — replacing the refusal:
