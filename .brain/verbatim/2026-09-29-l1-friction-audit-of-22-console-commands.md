You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: the **22 console commands** as an OPERATIONAL surface. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents to audit command GROUPS in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

**FIRST STEP, MANDATORY:** run `git log --oneline -10` and read those commit messages in full — they list the commands just fixed. Do NOT re-report those.

**ALREADY FIXED — do NOT re-report:** `teleframe:ingest` creates the consumer group; `teleframe:daemon` drains the bus every rotation and reports per-account errors on exit; `teleframe:routing` exists and is registered; `teleframe:backup status` fails when stale, `--list` prints history with per-generation restorability, and `prune` warns on the console when it runs without its Redis lock; `teleframe:doctor` has `--account=` and a Redis/bus probe; a `teleframe.backup.scheduled` key registers an opt-in daily backup; the host-install gate knows `teleframe:routing` and `teleframe:notify`.

**THEN AUDIT:** what would make an operator's command silently do nothing, half-work, or report success while doing nothing — in a first real deployment?
- **"REPORTS SUCCESS, DID NOTHING."** Trace each `handle()`: if the config is missing, the driver absent, the broker down, Redis empty, or the account missing, does it exit 0 and print something reassuring? Several commands were JUST fixed for exactly this class — find the OTHERS. This is your highest-value question.
- **REGISTRATION DRIFT.** Build the actual `$signature` list mechanically from every command class, then diff it against the `$this->commands([...])` lists in the providers. Report BOTH directions: a class nobody registers, and a registered name whose signature differs from what docs/tests assume. (Known and correct: `teleframe:notify` lives in `src/Teleframe/Notify/`, NOT `src/Laravel/Console/`.)
- **EXIT CODES.** Is `self::FAILURE` actually returned on failure paths, or a failure printed and 0 returned? `Command::SUCCESS`/`FAILURE` used consistently, or raw ints?
- **IDEMPOTENCE.** Running the same command twice — corrupt state, duplicate work, or refuse? A first-release host WILL run commands twice (a retry, a deploy script, a re-run after a partial failure).
- **DESTRUCTIVE ACTIONS**: any with no confirmation and no `--force` guard, or a `--force` silently ignored?
- **BLOCKING COMMANDS**: any that can block forever with no signal handling, no `--max`, no output? (`teleframe:ingest`, the notify `work` subcommand, tstore `work` — verify each.)
- **OUTPUT THAT LIES**: a success line before the work, or progress with no completion line.
- **TIME-DEPENDENT TESTS**: any test whose fixtures pin ABSOLUTE dates/times, so it passes today and fails later. A real one was just found in `tests/Backup/ManifestHistoryTest.php` — look for the same class of decay across the command tests.
- **SIGNAL HANDLING**: `pcntl` is unavailable on some platforms — does a command degrade silently?
- FAKE-GREEN: a test asserting only the output string and not the effect, or one that skips without saying so.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`read`. Build the signature and registration lists MECHANICALLY — do not eyeball it. PROVE every finding by quoting the line.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there; `src/Laravel/**` may use regex. Session strings and credentials are SECRETS: never print a real value, never read a `.env` value. Do NOT run the full suite or `composer verify`. **Do NOT actually execute the commands** — no `php artisan ...`, no `php bin/...`, no servers, no docker, no background processes. Static audit only; one focused test only, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question whose answer is discoverable in this repo — read and decide.

**REPORT (terse):** `CRITICAL` (a command that silently does nothing or falsely reports success: `command`, `file:line`, the exact condition, what the operator sees, minimal fix) / `REGISTRATION DRIFT` (table: every command class → registered? → signature; both directions) / `TIME BOMBS` (decaying fixtures, file:line) / `BLOCKING` / `FRICTION` / `FAKE-GREEN` / `NUGGETS` (three one-liners). Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT. No praise. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start with the mandatory commit log check.

22 command classes extracted mechanically. Now fanning out L2 auditors in parallel across groups.

5 L2 auditors running. Meanwhile I'll build the registration cross-check myself (aggregation duty).

Found a doc/code contradiction. Now collecting the L2 wave.

The vault/login cluster agent returned corrupted output. Re-dispatching that slice.
