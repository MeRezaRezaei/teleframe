READ-ONLY STATIC AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package). Other agents are editing this tree RIGHT NOW. Do NOT write/edit any file. Do NOT git add/commit/push/checkout/stash. Do NOT run the commands (no `php artisan`, no `php bin/...`, no servers, no docker). Do NOT run the full test suite or `composer verify`. Every shell command MUST have a real timeout: `timeout -k 5 N <cmd>`.

IMPORTANT OUTPUT REQUIREMENT: your final report must be plain ASCII English text. Do not emit any non-English characters, no CJK, no emoji, no control characters. Write only plain ASCII prose with file:line references.

CHILD LEVEL: L2. You owe ONE thing: a precise, line-proven audit of YOUR ASSIGNED COMMANDS. Do NOT fix anything, do NOT widen scope, do NOT spawn further agents.

YOUR SLICE — the account/auth/vault/diagnostic cluster:
- src/Laravel/Console/LoginCommand.php (407 lines) — teleframe:login, options --bot --qr --phone= --dc= --app= --show-session --account=
- src/Laravel/Console/VaultAddAccountCommand.php (96)
- src/Laravel/Console/VaultAddAppCommand.php (66)
- src/Laravel/Console/VaultListCommand.php (81) — its signature is literally 'teleframe:vault-list' with NO arguments and NO options
- src/Laravel/Console/VaultUseDefaultCommand.php (57)
- src/Laravel/Console/DoctorCommand.php (393) — --bot --dc= --account= --bus-timeout=3
- src/Laravel/Console/AppCommand.php (257) — teleframe:app, actions register|list|calls|run, --install --app= --call= --raw
- src/Laravel/Console/PassportCommand.php (375) — teleframe:passport, actions status|nonce|flush|import, --user= --file=

ALREADY FIXED — do NOT report: teleframe:doctor has --account= and a Redis/bus probe; revoked sessions surface by name.

WHAT TO HUNT (priority order):
1. "REPORTS SUCCESS, DID NOTHING" — the highest-value class. For EACH handle() path: config missing, no vault app record, EMPTY vault (FIRST DEPLOYMENT), driver absent, Redis down. Does it exit 0 while printing something reassuring? The empty vault is the dominant first-deploy case for vault-add-app, vault-list, vault-use-default, doctor, app, passport. Quote the exact file:line.
2. `teleframe:vault-list` on an EMPTY vault: what does the operator see? Is a MISSING TABLE (migrations not run) distinguished from a genuinely EMPTY vault, or does a query failure look like "no accounts"? Trace it.
3. LoginCommand --show-session prints a full session string (a credential) to stdout. Confirm it is strictly opt-in behind the flag, never logged, and never included in an exception message on a failure path.
4. AppCommand `run --raw` prints the WHOLE call result (results carry account data). Could --raw output ever reach a log or an exception? Does `run` with a missing app/call exit non-zero, or print "ok"?
5. EXIT CODES: is self::FAILURE actually returned on failure paths, or a failure printed and 0 returned? Raw ints vs Command::SUCCESS/FAILURE? (Measured mechanically: DoctorCommand has 11 bare `return 0;`/`return $this->error(...)` sites and ZERO Command::SUCCESS — verify whether any of those bare returns sit on a FAILURE path.)
6. DESTRUCTIVE: `passport flush` destroys OAuth authorizations; `vault-use-default` repoints every subsequent call. Any with no confirmation and no --force? A --force silently ignored?
7. IDEMPOTENCE: vault-add-app twice with the same label (overwrite / refuse / duplicate?); vault-add-account twice; vault-use-default on a nonexistent label; app register twice (double-registered handlers?).
8. BLOCKING: `login` prompts on STDIN. In CI/cron with no TTY, does it hang forever with no output? Is the prompt TTY-guarded? Quote the guard.
9. OUTPUT THAT LIES: a "logged in" line printed BEFORE the session is persisted and verified; a success line before the work.
10. TIME-DEPENDENT FIXTURES and FAKE-GREEN in the tests covering these commands: a test asserting only output text and not the effect; a test that skips without saying so; absolute dates that decay.

METHOD: prefer `graphify query "<question>"` (a knowledge graph exists at graphify-out/) for a scoped subgraph, then confirm with grep/read. PROVE every finding by quoting the line. Do not manufacture findings — if a class is clean, say so plainly.

CONSTRAINTS: src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX — never propose regex there; src/Laravel/** may use regex. Session strings and credentials are SECRETS: never print a real value, never read a .env value. Never ask a question whose answer is discoverable in this repo — read it and decide.

REPORT FORMAT (terse, plain ASCII, no praise). For each finding: severity (CRITICAL/FRICTION/FAKE-GREEN), the command name, file:line, the exact condition, what the operator actually sees, and a minimal fix. Then a short CLEAN list. Then three NUGGET one-liners. Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT.

I'll start by orienting in the tree and running graphify queries in parallel.

## Objective
- Perform a read-only static audit of the account, auth, vault, and diagnostic console commands.
- Produce a precise ASCII-only, line-proven report ranked by first-deployment blast radius and likelihood.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe` (PHP/Laravel package).
- Scope is limited to eight assigned files; do not fix, widen scope, or spawn agents.
- Do not write or edit files. Do not run `git add/commit/push/checkout/stash`.
- Do not run `php artisan`, `php bin/...`, servers, Docker, the full test suite, or `composer verify`.
- Every shell command must use `timeout -k 5 N <cmd>`.
- Prefer `graphify query "<question>"`, then confirm findings with grep/read.
- `src/Teleframe/**` and `src/Core/**` are strictly zero-regex.
- Never expose real session strings, credentials, or `.env` values.
- Final report must contain only plain ASCII English, with exact `file:line` references.
- Findings require severity, command, condition, observed operator output, and minimal fix; then CLEAN list and three NUGGET one-liners.
- Severity choices: CRITICAL, FRICTION, FAKE-GREEN.
- Hunt priority: false success; empty-vault behavior; login credential leakage; `app run --raw` leakage and exit status; exit-code correctness; destructive confirmations; idempotence; non-TTY blocking; premature success output; weak or decaying tests.
- `VaultListCommand` has literal signature `'teleframe:vault-list'` with no arguments or options.
- Reported mechanical fact to verify: `DoctorCommand` has 11 bare `return 0;`/`return $this->error(...)` sites and zero `Command::SUCCESS`.
- Already fixed; do not report: `teleframe:doctor` has `--account=` and a Redis/bus probe; revoked sessions surface by name.

## Work State
### Completed
- Confirmed `/home/me/.local/bin/graphify` exists.
- Confirmed knowledge graph files exist under `graphify-out/`, including `graph.html`, `graph.json`, `manifest.json`, and `GRAPH_REPORT.md`.
- Confirmed all assigned command files exist in `src/Laravel/Console/`.

### Active
- Audit has only been oriented; no graphify query, source inspection, test inspection, or final finding is complete.

### Blocked
- (none)

## Next Move
1. Run timeout-wrapped, focused `graphify query` calls for false-success paths, empty-vault handling, exit codes, credential exposure, destructive actions, idempotence, and TTY behavior.
2. Confirm each lead with timeout-wrapped `grep`, `nl -ba`, or `sed`, inspect relevant command tests, and compose the ranked ASCII-only report.

## Relevant Files
- `src/Laravel/Console/LoginCommand.php`: `teleframe:login`; options `--bot --qr --phone= --dc= --app= --show-session --account=`.
- `src/Laravel/Console/VaultAddAccountCommand.php`: account creation and idempotence.
- `src/Laravel/Console/VaultAddAppCommand.php`: app-record creation and first-deploy empty-vault behavior.
- `src/Laravel/Console/VaultListCommand.php`: no-argument/no-option `teleframe:vault-list`; must distinguish empty vault from missing table/query failure.
- `src/Laravel/Console/VaultUseDefaultCommand.php`: global default selection, destructive impact, force behavior, and idempotence.
- `src/Laravel/Console/DoctorCommand.php`: options `--bot --dc= --account= --bus-timeout=3`; Redis/bus and bare-return exit-code audit.
- `src/Laravel/Console/AppCommand.php`: `teleframe:app`; actions `register|list|calls|run`; options `--install --app= --call= --raw`.
- `src/Laravel/Console/PassportCommand.php`: `teleframe:passport`; actions `status|nonce|flush|import`; options `--user= --file=`.
- `graphify-out/`: existing code knowledge graph for scoped queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Perform a read-only static audit of the account, auth, vault, and diagnostic console commands.
- Produce a precise ASCII-only, line-proven report ranked by first-deployment blast radius and likelihood.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe` (PHP/Laravel package).
- Scope is limited to eight assigned files; do not fix, widen scope, or spawn agents.
- Do not write or edit files. Do not run `git add/commit/push/checkout/stash`.
- Do not run `php artisan`, `php bin/...`, servers, Docker, the full test suite, or `composer verify`.
- Every shell command must use `timeout -k 5 N <cmd>`.
- Prefer `graphify query "<question>"`, then confirm findings with grep/read.
- `src/Teleframe/**` and `src/Core/**` are strictly zero-regex.
- Never expose real session strings, credentials, or `.env` values.
- Final report must contain only plain ASCII English, with exact `file:line` references.
- Findings require severity, command, condition, observed operator output, and minimal fix; then CLEAN list and three NUGGET one-liners.
- Severity choices: CRITICAL, FRICTION, FAKE-GREEN.
- Hunt priority: false success; empty-vault behavior; login credential leakage; `app run --raw` leakage and exit status; exit-code correctness; destructive confirmations; idempotence; non-TTY blocking; premature success output; weak or decaying tests.
- `VaultListCommand` has literal signature `'teleframe:vault-list'` with no arguments or options.
- Reported mechanical fact still to verify: `DoctorCommand` has 11 bare `return 0;`/`return $this->error(...)` sites and zero `Command::SUCCESS`.
- Already fixed; do not report: `teleframe:doctor` has `--account=` and a Redis/bus probe; revoked sessions surface by name.

## Work State
### Completed
- Confirmed `/home/me/.local/bin/graphify` exists.
- Confirmed graph artifacts exist under `graphify-out/`, including `graph.html`, `graph.json`, `manifest.json`, and `GRAPH_REPORT.md`.
- Confirmed all assigned command files exist in `src/Laravel/Console/`.
- Ran `timeout -k 5 60 graphify query "DoctorCommand return 0 error exit code"`; graph located `src/Laravel/Console/DoctorCommand.php` at line 17 and related exit-code documentation nodes.
- Ran `timeout -k 5 60 graphify query "VaultListCommand vault list empty vault"`; graph located `src/Laravel/Console/VaultListCommand.php` at line 15 and related vault/interface/client nodes; output was truncated after 62 of 159 nodes.
- Made no file changes.

### Active
- Verify graph leads against source and tests, especially false-success paths, empty-vault handling, credential exposure, raw output, exit codes, destructive actions, idempotence, and TTY behavior.
- No source inspection, test inspection, or final finding is complete.

### Blocked
- (none)

## Next Move
1. Inspect `DoctorCommand` and `VaultListCommand` with timeout-wrapped `grep`, `nl -ba`, and `sed`; verify exit returns and empty-vault/query-failure handling.
2. Inspect the other six scoped commands and focused tests for credential/raw-output leakage, destructive confirmation, idempotence, non-TTY blocking, and false success.
3. Compose the ranked ASCII-only report with exact `file:line` evidence, CLEAN items, and three NUGGET one-liners.

## Relevant Files
- `src/Laravel/Console/LoginCommand.php`: `teleframe:login`; options `--bot --qr --phone= --dc= --app= --show-session --account=`.
- `src/Laravel/Console/VaultAddAccountCommand.php`: account creation and idempotence.
- `src/Laravel/Console/VaultAddAppCommand.php`: app-record creation and first-deploy empty-vault behavior.
- `src/Laravel/Console/VaultListCommand.php`: no-argument/no-option `teleframe:vault-list`; distinguish empty vault from missing table/query failure.
- `src/Laravel/Console/VaultUseDefaultCommand.php`: global default selection, destructive impact, force behavior, and idempotence.
- `src/Laravel/Console/DoctorCommand.php`: options `--bot --dc= --account= --bus-timeout=3`; Redis/bus and bare-return exit-code audit.
- `src/Laravel/Console/AppCommand.php`: `teleframe:app`; actions `register|list|calls|run`; options `--install --app= --call= --raw`.
- `src/Laravel/Console/PassportCommand.php`: `teleframe:passport`; actions `status|nonce|flush|import`; options `--user= --file=`.
- `graphify-out/`: existing code knowledge graph for scoped queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
