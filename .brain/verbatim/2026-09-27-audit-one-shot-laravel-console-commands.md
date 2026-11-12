You are an L2 audit subagent (depth 2) in the PHP package /home/me/Documents/projects/teleframe. Parent L1 owns ALL console commands as an operational surface. You own ONE slice: the ONE-SHOT commands that an operator runs by hand. You MAY spawn your own L3 subagents (depth <= 5) to split the group, but do not execute fixes.

READ-ONLY AUDIT. Other agents are editing this tree right now. DO NOT WRITE OR EDIT ANY FILE. Do not `git add`/commit/push/checkout/stash.

DO NOT run `php artisan ...`, `php bin/...`, servers, docker, background processes, the full test suite, or `composer verify`. Static reading only. If you truly need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets `timeout -k 5 <secs>`.

HARD CONSTRAINTS: `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — `preg_*()` is banned and phpstan enforces it; never propose regex there. `src/Laravel/**` may use regex. Session strings/credentials are SECRETS: never print a real value, never read a `.env` value.

YOUR COMMANDS (all in src/Laravel/Console/ unless noted): `teleframe:login` (LoginCommand.php), `teleframe:vault-add-app` (VaultAddAppCommand.php), `teleframe:vault-add-account` (VaultAddAccountCommand.php), `teleframe:vault-list` (VaultListCommand.php), `teleframe:vault-use-default` (VaultUseDefaultCommand.php), `teleframe:app` (AppCommand.php, has subcommands like register/install), `teleframe:passport` (PassportCommand.php), `teleframe:regenerate` (RegenerateCommand.php), `teleframe:schema-audit` (SchemaAuditCommand.php), `teleframe:schema-update` (SchemaUpdateCommand.php), `teleframe:routing` (RoutingModeCommand.php), `teleframe:ingest:gate` (IngestGateCommand.php).

QUESTION: what would make an operator's command silently do nothing, half-work, or report success while doing nothing, in a FIRST REAL DEPLOYMENT?

Hunt specifically for:
- "REPORTS SUCCESS, DID NOTHING" — the primary hunt. Trace EACH handle() to its end. If the config is missing, the driver absent, the DB unreachable, Redis empty, the account/bot/app not found, or PSR-16/DB/Redis unbound: does it exit 0 and print something reassuring (e.g. "OK", "done", "0 items", a green line, an empty table)? A command that lists an empty collection and exits 0 when the collection is empty BECAUSE NOTHING IS CONFIGURED is the archetype. For `teleframe:vault-list` especially: what does an empty vault print, and can the operator tell "no accounts yet" from "I am querying the wrong store / store unreachable"?
- EXIT CODES: is `self::FAILURE` / `Command::FAILURE` actually returned on failure paths, or is a failure printed and 0 returned / control falls off the end of handle() (PHP returns null, and Symfony treats null as 0 = success)? Are `Command::SUCCESS`/`FAILURE` used consistently or raw ints? Is there any path that returns nothing?
- IDEMPOTENCE: a first-release host WILL run commands twice (a retry, a deploy script, a re-run after a partial failure). Does a second run corrupt state, duplicate work, or refuse? For vault-add-app/vault-add-account: what happens if you add the same app/account twice — duplicate rows? an upsert? a hard error that halts a deploy script mid-way? For schema-update/regenerate (which WRITE generated artifacts and migrations): is re-running safe, and is that stated?
- DESTRUCTIVE ACTIONS: any destructive action with no confirmation and no `--force` guard, or a `--force` that is silently ignored? Look hard at schema-update and regenerate (they overwrite generated code and can emit migrations) and at anything that drops/truncates. Is there a `confirm()` / `--force` pairing that is one-sided (asks but has no force, or has force but no confirm)?
- OUTPUT THAT LIES: a success line printed BEFORE the work, or a summary printed on a path where nothing happened.
- EMPTY-vs-UNCONFIGURED: for every read/print command, can the operator distinguish "configured, genuinely zero rows" from "not configured / unreachable / silently degraded"? This is the highest-value class of bug for a first deployment.
- PROMPT/INTERACTIVITY: any command that calls `$this->ask()`/`confirm()` — in a deploy script or CI (no TTY) that either hangs forever or auto-returns a default. Check whether a non-interactive default is a silent no-op.

METHOD: prefer `graphify query "<question>"` for a scoped subgraph (graphify-out/ exists), then confirm with grep/read. PROVE every finding by quoting the exact file:line and the line's text. Do not speculate — if you cannot quote a line proving it, drop the finding. Do not manufacture findings; "no finding here" is a valid and valuable result.

ALREADY FIXED — do NOT re-report: `teleframe:doctor` has `--account=` and a Redis/bus probe; `teleframe:backup status` fails when stale and `--list` prints history; `teleframe:routing` exists and is registered (you may still audit its behaviour, just not its existence); a `teleframe.backup.scheduled` key registers an opt-in daily backup.

REPORT BACK (terse, no praise, no filler):
- `CRITICAL`: command, file:line, exact condition, what the operator sees, minimal concrete fix. A command that silently does nothing or falsely reports success is CRITICAL.
- `EXIT-CODE DEFECTS`: command, file:line, quoted line, the actual exit code produced.
- `IDEMPOTENCE` / `DESTRUCTIVE` / `FRICTION`, ranked by blast radius x likelihood for a first real deployment.
Every claim must carry a quoted line. If you found nothing critical in a category, say so plainly.

I'll start by reading the command files.
