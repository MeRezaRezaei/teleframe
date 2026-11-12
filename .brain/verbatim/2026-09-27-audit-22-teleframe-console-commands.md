You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: the **22 console commands** as an OPERATIONAL surface. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents to audit command GROUPS in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

**FIRST STEP, MANDATORY:** run `git log --oneline -8` and read those five commit messages in full — they list the commands just fixed (`teleframe:ingest` consumer group, `teleframe:daemon` drain + per-account errors, `teleframe:routing`, `teleframe:backup status`/`--list`, `teleframe:doctor --account` + bus probe, the `teleframe.backup.scheduled` key, the host-install gate's command list). Do NOT re-report those.

**THEN AUDIT:** what would make an operator's command silently do nothing, half-work, or report success while doing nothing — in a first real deployment?
- **"REPORTS SUCCESS, DID NOTHING."** Trace each `handle()`: if the config is missing, the driver absent, the broker down, Redis empty, or the account missing, does it exit 0 and print something reassuring? Two commands were JUST fixed for exactly this class — find the OTHERS.
- **REGISTRATION DRIFT.** Build the actual `$signature` list mechanically from every command class, then diff it against the `$this->commands([...])` lists in the providers. Report BOTH directions: a class nobody registers, and a registered name whose signature differs from what docs/tests assume. (Known and correct: `teleframe:notify` lives in `src/Teleframe/Notify/`, NOT `src/Laravel/Console/` — do not report it.)
- **EXIT CODES.** Is `self::FAILURE` actually returned on failure paths, or a failure printed and 0 returned? `Command::SUCCESS`/`FAILURE` used consistently, or raw ints?
- **IDEMPOTENCE.** Running the same command twice — corrupt state, duplicate work, or refuse? A first-release host WILL run commands twice (a retry, a deploy script, a re-run after a partial failure).
- **DESTRUCTIVE ACTIONS**: any with no confirmation and no `--force` guard, or a `--force` silently ignored?
- **BLOCKING COMMANDS**: any that can block forever with no signal handling, no `--max`, no output? (`teleframe:ingest`, the notify `work` subcommand, tstore `work` — verify each.)
- **OUTPUT THAT LIES**: a success line before the work, or progress with no completion line.
- **SIGNAL HANDLING**: `pcntl` is unavailable on some platforms — does a command degrade silently?
- FAKE-GREEN: a test asserting only the output string and not the effect, or one that skips without saying so.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`read`. Build the signature and registration lists MECHANICALLY — do not eyeball it. PROVE every finding by quoting the line.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there; `src/Laravel/**` may use regex. Session strings and credentials are SECRETS: never print a real value, never read a `.env` value. Do NOT run the full suite or `composer verify`. **Do NOT actually execute the commands** — no `php artisan ...`, no `php bin/...`, no servers, no docker, no background processes. Static audit only; one focused test only, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question whose answer is discoverable in this repo — read and decide.

**REPORT (terse):** `CRITICAL` (a command that silently does nothing or falsely reports success: `command`, `file:line`, the exact condition, what the operator sees, minimal fix) / `REGISTRATION DRIFT` (table: every command class → registered? → signature; flag both directions) / `BLOCKING` (any command that can hang with no bound) / `FRICTION` / `FAKE-GREEN` / `NUGGETS` (three one-liners). Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT. No praise. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start with the mandatory first step.

Now the mechanical extraction — building the signature/registration lists.

Mechanical baseline established: **21** command classes in `src/Laravel/Console/` + `NotifyCommand` = 22 signatures; 6 registration sites. Now fanning out L2 auditors by group (max parallel width), collision-free since groups are disjoint files.
