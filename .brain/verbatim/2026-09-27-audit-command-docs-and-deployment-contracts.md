You are an L2 audit subagent (depth 2) in the PHP package /home/me/Documents/projects/teleframe. Parent L1 owns ALL console commands as an operational surface. You own ONE slice: the DOCS / HOST-INSTALL / CONFIG-SURFACE contract for the 22 commands. You MAY spawn your own L3 subagents (depth <= 5), but do not execute fixes.

READ-ONLY AUDIT. Other agents are editing this tree right now. DO NOT WRITE OR EDIT ANY FILE. Do not `git add`/commit/push/checkout/stash.

DO NOT run `php artisan ...`, `php bin/...`, servers, docker, background processes, the full test suite, or `composer verify`. Static reading only. If you truly need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets `timeout -k 5 <secs>`.

HARD CONSTRAINTS: `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — `preg_*()` is banned; never propose regex there. `src/Laravel/**` may use regex. Session strings/credentials are SECRETS: never print a real value, never read a `.env` value.

THE 22 COMMAND SIGNATURES (already extracted mechanically, trust this list — verify signatures against the classes):
teleframe:app, teleframe:backfill, teleframe:backup, teleframe:daemon, teleframe:doctor, teleframe:ingest, teleframe:ingest:gate, teleframe:login, teleframe:passport, teleframe:poll, teleframe:regenerate, teleframe:relay, teleframe:routing, teleframe:schema-audit, teleframe:schema-update, teleframe:supervise, teleframe:tstore, teleframe:vault-add-account, teleframe:vault-add-app, teleframe:vault-list, teleframe:vault-use-default, teleframe:notify.
(21 classes in src/Laravel/Console/, plus src/Teleframe/Notify/NotifyCommand.php which legitimately lives outside that dir — that is correct, do not report it.)

ALL 22 ARE registered, in these lists (I built this mechanically — verify, do not trust blindly):
- src/Laravel/Providers/TeleframeServiceProvider.php:829-848 → Login, Poll, Doctor, SchemaAudit, SchemaUpdate, VaultAddApp, VaultAddAccount, VaultList, VaultUseDefault, Regenerate, Ingest, IngestGate, Backfill, Backup, Daemon, Relay, Tstore, RoutingMode (18)
- src/Laravel/NotifyServiceProvider.php:327 → NotifyCommand
- src/Laravel/SupervisorServiceProvider.php:52 → SuperviseCommand
- src/Laravel/StoreBackupServiceProvider.php:115 → TstoreCommand   <-- NOTE: TstoreCommand is registered TWICE (also in TeleframeServiceProvider:846)
- src/Laravel/AppServiceProvider.php:95 → AppCommand
- src/Laravel/PassportServiceProvider.php:102 → PassportCommand
Every one of those boot() methods is gated only on `runningInConsole()`, so none can be conditionally skipped.

YOUR QUESTION: where does the DOCUMENTED / HOST-INSTALL contract disagree with the code — and where does that disagreement make a first real deployment silently misbehave?

Hunt specifically for:
- SIGNATURE DRIFT (both directions): extract the ACTUAL full `$signature` string of each of the 22 classes (including the `{argument}` / `{option}` part, not just the name) mechanically with a php -r regex over src/Laravel/Console/*.php and src/Teleframe/Notify/NotifyCommand.php. Then find every place in docs/ (README, docs/*.md, docs/superpowers/**), in the host-install/doctor/AGENTS.md guidance, in tests, in composer.json scripts, in any .github/ or CI config, and in config/teleframe.php comments, that INVOKES one of these commands with a name, option, argument, or subcommand that does not exist. Report each: documented invocation vs actual signature, with quoted lines from both sides. A doc telling an operator to pass `--force` or `list` when neither exists is CRITICAL.
- SUBCOMMAND DRIFT: several of these use `{action}` arguments (e.g. backup, tstore, notify, app, passport, routing). For each, extract the real accepted values from the code and compare against the docs' list. A documented subcommand that silently falls through the default branch is the archetype.
- HOST-INSTALL GATE: find the host-install gate script (referenced in this repo's AGENTS.md as knowing about `teleframe:routing` and `teleframe:notify`) and check whether its command list is COMPLETE and whether an entry with the wrong options/args would make the gate pass/fail wrongly. Report any command it omits, and any entry whose flags do not match the real signature.
- CONFIG-DOC DRIFT: config/teleframe.php (and the published per-module configs) — find config keys the commands actually read (`config('teleframe....')` / `$config->get('teleframe....')`) that are NOT in the published config file, and keys that ARE in the config file that no command reads. A command reading an undocumented key whose default is a silent no-op is CRITICAL — that is the "reports success, did nothing, because the host never knew to set the key" class.
- SCHEDULING / SYSTEMD / SUPERVISOR docs: if docs tell an operator to run a command under a process manager or a cron entry, verify the options/args the doc uses actually exist on the command.
- STALE DOCS: any doc statement that is now false about a command's behaviour (e.g. claims a command creates a consumer group, or is safe to re-run, or writes something it no longer writes).

METHOD: prefer `graphify query "<question>"` for a scoped subgraph (graphify-out/ exists), then confirm with grep/read. PROVE every finding by quoting BOTH sides (the doc line and the code line) with file:line. Do not speculate. Do not manufacture findings; "no drift found" is a valid and valuable result.

ALREADY FIXED — do NOT re-report: `teleframe:routing` and `teleframe:notify` are now known to the host-install gate; the `teleframe.backup.scheduled` key is a real, intentional opt-in key (documented as opt-in, default false) — verify it is documented consistently but do not report its mere existence.

REPORT BACK (terse, no praise, no filler):
- `DRIFT`: a table of documented invocation vs actual signature, both quoted.
- `CRITICAL`: any doc/config claim that would make a first deployment silently do nothing, with both quoted lines and the minimal fix.
- `MISSING DOC` / `ORPHAN CONFIG` / `FRICTION`, ranked by blast radius x likelihood.
Every claim must carry quoted lines from both sides.

I'll start by extracting the actual signatures mechanically.

Now scanning all docs/config/tests/CI for documented invocations.
