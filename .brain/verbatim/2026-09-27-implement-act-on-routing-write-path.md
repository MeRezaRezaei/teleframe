You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal end to end: make it possible for a first-release host to actually TURN ROUTING ON, because right now nothing in the entire package can ever dispatch an update to a handler. You may spawn L2 subagents for independent slices, depth <= 5, but you must not widen beyond the files listed.

=== GOAL: a host must be able to put an account into `act_on` mode, and the router must actually dispatch ===

=== STARTING POINT: orphaned residue from a previous run of this SAME goal ===
A previous agent was interrupted mid-task and left UNCOMMITTED work in the tree. It is syntactically valid (`php -l` passes on all of it) but UNVERIFIED — no test was ever run against it. Treat it as a STARTING POINT, not as trusted output:
- `src/Laravel/Console/RoutingModeCommand.php` (new, 211 lines, unregistered — see below)
- `src/Teleframe/Ingest/AccountRouteSeeder.php` (modified, +27/-5)
- `src/Teleframe/Ingest/RoutingEventGateway.php` (modified, +8/-1)
- `src/Teleframe/Ingest/UpdateRouter.php` (modified, +5/-1)
DO NOT revert it, DO NOT trust it. Read it, decide what is correct, and finish or correct it.

You own EXACTLY these files and may write in NO other file under src/:
- src/Teleframe/Ingest/AccountRouteSeeder.php
- src/Teleframe/Ingest/RoutingEventGateway.php
- src/Teleframe/Ingest/UpdateRouter.php
- src/Laravel/Console/RoutingModeCommand.php
- the routing-rule model file under `src/Laravel/Models/` (READ the directory first to learn its real name — do not guess)
Plus ONE new test file: `tests/Ingest/RoutingModeWritePathTest.php`.

NOT YOURS (other agents own these RIGHT NOW; READ them, never write them): every OTHER file in `src/Laravel/Console/` (DaemonCommand, IngestCommand, TstoreCommand, NotifyCommand, SuperviseCommand, DoctorCommand), src/Teleframe/Bus/**, src/Laravel/TeleframeServiceProvider.php, src/Laravel/NotifyServiceProvider.php, src/Laravel/config/**, composer.json, bin/teleframe-worker, src/Teleframe/Store/**, src/Teleframe/Notify/**, AGENTS.md, docs/**, and every other existing test file.

=== THE DEFECTS, with exact evidence from a completed audit ===

R1. **`UpdateStored` never fires by default, so handlers, Centrifugo and TStore are ALL dead on the normal path.** `UpdateRouter::mode()` defaults to `MODE_STORE_ONLY` (`src/Teleframe/Ingest/UpdateRouter.php:122,126`), so `RoutingEventGateway::emit()` returns false WITHOUT dispatching (`src/Teleframe/Ingest/RoutingEventGateway.php:53-55`), and `MirrorUpdateIngester.php:68-70` gates on the same value. A repo-wide grep finds NOTHING in `src/` that ever writes `MODE_ACT_ON`. User-visible symptom: a host registers `onMessage('updateNewMessage', …)`, receives absolutely nothing, and there is no config knob and no command to change it. Meanwhile `RoutingEventGateway.php:28` has a docblock stating "unclassified peers default to act_on via the router", which DIRECTLY CONTRADICTS the code — a docblock that lies about a dispatch semantic is worse than none.
FIX: ship the missing write path. The trigger mechanism already exists and is already wired: `src/Teleframe/Ingest/RoutingSettingsObserver.php:63-67` observes the routing rules and hot-reloads them into the Redis route table `tg:bus:routes`, which is read by `src/Teleframe/Bus/RouteTable.php:53-66`. So writing a rule row is sufficient — the observer does the rest. Concretely: (a) the write path must upsert a rule into `MODE_ACT_ON`; an artisan command is the lowest-risk form, needing no HTTP surface, no auth, no route registration; (b) the command's name and flags must be obvious and safe, and it must print the resulting mode AND the Redis key that was refreshed, so the operator can verify; (c) it must REQUIRE an explicit account/chat scope, so an operator cannot accidentally flip a whole tenant.

R2. **The catch-all seeder cements the dead default.** `src/Teleframe/Ingest/AccountRouteSeeder.php:42-52` ACTIVELY WRITES the catch-all `(0,0)` rule as `store_only`. Even once a write path exists, a re-seed silently reverts an operator's `act_on` decision for any peer with no specific rule. FIX: make the seeder not fight the operator. Read the surrounding code and decide the correct precedence — the catch-all must be a DEFAULT that an explicit rule overrides, never a value that overwrites an explicit decision. Preserve existing behaviour when nothing explicit exists. STATE THE PRECEDENCE RULE YOU IMPLEMENTED in your report, because it is a semantic decision.

R3. **Correct the lying docblock** at `RoutingEventGateway.php:28` so it matches real behaviour. If you implement R1, the corrected text must describe the NEW behaviour, not merely echo the old bug.

=== A CRITICAL COORDINATION CONSTRAINT ON REGISTRATION ===
`src/Laravel/Console/RoutingModeCommand.php` is currently UNREGISTERED — no `$commands`/`commands()` registration binds it, so invoking it fails. Check how the other 17 commands under `src/Laravel/Console/` are registered and register yours in the same place. BUT if that registration point is a file you do NOT own, do NOT edit it: instead write the command class and report the EXACT file:line plus the literal registration snippet needed, so the orchestrator can route it. A command that is not registered is worse than no command, so be precise.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` passes on every file you own.
2. `tests/Ingest/RoutingModeWritePathTest.php` (new, yours) proves the real path, not a fake: (a) writing an `act_on` rule via your write path results in a row readable in `MODE_ACT_ON`; (b) after that write, `UpdateRouter::mode()` for a matching peer resolves to `MODE_ACT_ON` AND `RoutingEventGateway::emit()` returns TRUE — this second assertion is the one that actually matters, because a test that only checks the row exists does NOT prove dispatch; (c) running the seeder again does NOT revert an explicit `act_on` rule to `store_only` (the R2 regression guard). Follow `tests/Ingest/RoutingEventGatewayTest.php` and `tests/Ingest/UpdateRouterTest.php` — read them and reuse their harness. Note `tests/Ingest/RoutingEventGatewayTest.php` injects a FAKE dispatcher, so your test must additionally assert the DISPATCH DECISION itself, not merely that a fake was called.
3. `vendor/bin/phpstan analyse --level=5` on the files you own is clean.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Ingest/RoutingModeWritePathTest.php` green. ONLY that file, ALWAYS behind a timeout. Then re-run and report `tests/Ingest/RoutingEventGatewayTest.php`, `tests/Ingest/UpdateRouterTest.php`, and any seeder test that exists — all must stay green.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*()` is BANNED there and phpstan enforces it. Use `sscanf`, `str_*`, `explode`, `substr`. `src/Laravel/**` MAY use regex.
- NEVER run the full test suite or `composer verify` in your terminal. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT `git add`, `git commit`, or `git push`. Other agents are working in this same tree RIGHT NOW.
- Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or `config/**`.
- The Redis route-table key `tg:bus:routes` is FROZEN — never rename it. The stream `tg:stream:updates` and group `teleclient` likewise.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE (refuse loudly rather than silently degrade) and state the decision.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
For R1, R2, R3: FIXED / PARTIAL / BLOCKED with the file:line changed and the exact reason if not fully fixed. State the precedence rule you implemented in R2. Then phpstan result, your new test's result line, the re-run result lines, and the exact file:line + literal snippet of the command registration you did NOT apply because the file is not yours. No praise, no narrative.

I'll start by reading the orphaned residue and the surrounding code.

## Objective
- Add and verify a host write path that upserts scoped `MODE_ACT_ON` routing rules and enables actual update dispatch.
- Ensure re-seeding cannot override explicit routing decisions and correct the gateway documentation.

## Important Details
- Own/write only:
  - `src/Teleframe/Ingest/AccountRouteSeeder.php`
  - `src/Teleframe/Ingest/RoutingEventGateway.php`
  - `src/Teleframe/Ingest/UpdateRouter.php`
  - `src/Laravel/Console/RoutingModeCommand.php`
  - Real routing-rule model under `src/Laravel/Models/` (`UpdateRoutingRule` is imported; confirm path)
  - New `tests/Ingest/RoutingModeWritePathTest.php`
- Existing orphan residue is uncommitted and unverified; inspect, preserve where correct, and fix:
  - `src/Laravel/Console/RoutingModeCommand.php` — new, 211 lines, unregistered.
  - `AccountRouteSeeder.php` — modified `+27/-5`.
  - `RoutingEventGateway.php` — modified `+8/-1`.
  - `UpdateRouter.php` — modified `+5/-1`.
- R1 requirements:
  - Write/upsert a rule into `MODE_ACT_ON`.
  - Prefer `RoutingModeCommand`; require explicit account/chat scope.
  - Print resulting mode and refreshed Redis key `tg:bus:routes`.
  - Registration is required; if the registration file is not owned, report exact `file:line` and literal snippet without editing it.
- Writing the DB rule is sufficient because `RoutingSettingsObserver` hot-reloads rules into `tg:bus:routes`, read by `RouteTable`.
- R2 required precedence: catch-all `(0,0)` is only a default and must never overwrite a more-specific explicit rule; preserve `store_only` when no explicit decision exists.
- R3: update the contradictory `RoutingEventGateway.php:28` docblock to describe the implemented behavior accurately.
- `src/Teleframe/**` and `src/Core/**`: zero regex; `preg_*()` prohibited.
- Every terminal command requires a real timeout. Never run the full test suite or `composer verify`.
- Do not run `git add`, `git commit`, or `git push`.
- Do not modify other agents’ files, including console commands, providers, config, Bus, Store, Notify, `AGENTS.md`, `docs/**`, existing tests, `composer.json`, or `bin/teleframe-worker`.
- Frozen identifiers: Redis key `tg:bus:routes`, stream `tg:stream:updates`, group `teleclient`.
- Acceptance:
  - `php -l` passes on all owned files.
  - `timeout -k 5 200 vendor/bin/phpunit tests/Ingest/RoutingModeWritePathTest.php` passes.
  - New test proves rule persistence, `UpdateRouter::mode()` resolving to `MODE_ACT_ON`, `RoutingEventGateway::emit()` returning `true`, and seeder idempotence against explicit `act_on`.
  - Re-run `tests/Ingest/RoutingEventGatewayTest.php`, `tests/Ingest/UpdateRouterTest.php`, and any existing seeder test.
  - `timeout -k 5 <secs> vendor/bin/phpstan analyse --level=5 <owned files>` is clean.
- Final report must mark R1/R2/R3 `FIXED` / `PARTIAL` / `BLOCKED`, give changed `file:line`, state R2 precedence, and include test/phpstan result lines plus unapplied registration snippet.

## Work State
### Completed
- Ran `timeout -k 5 20 git status --short`.
- Confirmed concurrent/unrelated changes:
  - `AGENTS.md`
  - `src/Teleframe/Store/StoreService.php`
  - `tests/Store/ReclaimUnreachableChecksTest.php`
- Confirmed the four orphaned goal-related files are modified/untracked as described.
- Began reading `src/Teleframe/Ingest/UpdateRouter.php`; visible docblock currently states `store_only` is the default and references `php artisan teleframe:routing --account=<id> --account-wide --mode=act_on`.

### Active
- Auditing orphan residue and surrounding registration, model, observer, route-table, seeder, gateway, and test-harness code.
- No tests, PHP lint, or PHPStan have been run yet.

### Blocked
- Exact command registration location, line, and required snippet have not yet been identified.
- The routing-rule model’s exact file path still needs confirmation by reading `src/Laravel/Models/`.

## Next Move
1. Inspect all orphan diffs, the model directory, console registration, `RoutingSettingsObserver`, `RouteTable`, `MirrorUpdateIngester`, and existing routing/seeder test harnesses.
2. Correct the implementation, add `tests/Ingest/RoutingModeWritePathTest.php`, then run only the required timeout-bounded lint, PHPStan, new test, and specified regression tests.

## Relevant Files
- `src/Teleframe/Ingest/AccountRouteSeeder.php`: catch-all seeder and R2 precedence.
- `src/Teleframe/Ingest/RoutingEventGateway.php`: dispatch decision and contradictory docblock.
- `src/Teleframe/Ingest/UpdateRouter.php`: mode resolution and `store_only` default.
- `src/Laravel/Console/RoutingModeCommand.php`: unverified, unregistered scoped `act_on` write path.
- `src/Laravel/Models/UpdateRoutingRule.php`: likely routing-rule model; confirm exact path.
- `src/Teleframe/Ingest/RoutingSettingsObserver.php`: observes rule changes and refreshes `tg:bus:routes`.
- `src/Teleframe/Bus/RouteTable.php`: reads the hot-loaded Redis route table.
- `src/Teleframe/Ingest/MirrorUpdateIngester.php`: normal-path dispatch gate.
- `tests/Ingest/RoutingEventGatewayTest.php`: reusable gateway harness with fake dispatcher.
- `tests/Ingest/UpdateRouterTest.php`: reusable router harness.
- `tests/Ingest/RoutingModeWritePathTest.php`: required new end-to-end write/dispatch regression test.
- `src/Laravel/TeleframeServiceProvider.php`: likely command registration point; read only unless ownership is clarified.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
