You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: the **22 console commands** as an OPERATIONAL surface. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents to audit command GROUPS in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. Read-only audit. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== ALREADY FIXED — do NOT re-report ===
`teleframe:ingest` now creates the Redis consumer group; `teleframe:daemon` drains the bus every rotation and reports per-account errors on exit; `teleframe:routing` exists and is registered; `teleframe:backup status` fails when stale and `--list` prints history with per-generation restorability; `teleframe:doctor` has `--account=` and a Redis/bus probe; a new `teleframe.backup.scheduled` key registers an opt-in daily backup; the host-install gate now knows about `teleframe:routing` and `teleframe:notify`. IGNORE those.

=== YOUR AUDIT QUESTION ===
Across all 22 commands: **what would make an operator's command silently do nothing, half-work, or report success while doing nothing — in a first real deployment?**

Hunt for:
- **"REPORTS SUCCESS, DID NOTHING."** Trace each `handle()`: if the config is missing, the driver absent, the broker down, Redis empty, or the account missing, does it exit 0 and print something reassuring? `teleframe:doctor` and `backup status` were JUST fixed for exactly this class — find the OTHERS.
- **REGISTRATION DRIFT.** Build the actual `$signature` list mechanically from every command class, then diff it against the `$this->commands([...])` lists in the providers. Report BOTH directions: a class nobody registers, and a registered name whose signature differs from what docs/tests assume. (Note: `teleframe:notify` lives in `src/Teleframe/Notify/`, NOT `src/Laravel/Console/` — that is known and correct, do not report it.)
- **EXIT CODES.** Is `self::FAILURE` actually returned on failure paths, or is a failure printed and 0 returned? Is `Command::SUCCESS`/`FAILURE` used consistently, or raw ints?
- **IDEMPOTENCE.** Running the same command twice — does it corrupt state, duplicate work, or refuse? A first-release host WILL run commands twice (a retry, a deploy script, a re-run after a partial failure).
- **DESTRUCTIVE ACTIONS**: any destructive action with no confirmation and no `--force` guard, or a `--force` that is silently ignored?
- **BLOCKING COMMANDS**: any command that can block forever with no signal handling, no `--max`, and no output? (`teleframe:ingest`, the notify `work` subcommand, and tstore `work` are the candidates — verify each.)
- **OUTPUT THAT LIES**: a success line printed before the work, or a progress line with no completion line.
- **SIGNAL HANDLING**: `pcntl` is unavailable on some platforms — does any command degrade silently?
- **FAKE-GREEN**: a test asserting only the output string and not the effect, or one that skips without saying so.

=== METHOD ===
Prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`read`. Build the signature list and the registration lists MECHANICALLY — do not eyeball it. PROVE every finding by quoting the line.

=== HARD CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. Never propose regex there. `src/Laravel/**` may use regex.
- Session strings and credentials are SECRETS: never print a real value, never read a `.env` value.
- Do NOT run the full test suite or `composer verify`. **Do NOT actually execute the commands** — no `php artisan ...`, no `php bin/...`, no servers, no docker, no background processes. Static audit only. If you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse) ===
- `CRITICAL`: a command that silently does nothing or falsely reports success. Each: `command`, `file:line`, the exact condition, what the operator sees, the minimal concrete fix.
- `REGISTRATION DRIFT`: a table of every command class → registered? → signature. Flag both directions.
- `BLOCKING`: any command that can hang with no bound.
- `FRICTION` / `FAKE-GREEN`.
- `NUGGETS`: three one-line notes worth keeping.
Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT. No praise. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start by mapping the actual command surface mechanically before dispatching.

21 command classes here + `NotifyCommand` = 22. Let me build the signature list and registration lists mechanically, then fan out.

Registration list built: all 22 present, but `TstoreCommand` appears twice. Let me check the gating conditions, then fan out.

All 22 classes are registered and every `commands()` call is gated only on `runningInConsole()` — no orphan class, no conditional skip. Now fanning out the audit at full width (read-only, zero write collisions).

Four L2 auditors dispatched at full width. While they work, I hold the registration/drift table I built and wait — I must not end my turn with agents in flight.
