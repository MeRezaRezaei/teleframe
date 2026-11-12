You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal end to end: make it possible for a first-release host to actually TURN ROUTING ON, because right now nothing in the entire package can ever dispatch an update to a handler. You may spawn L2 subagents for independent slices, but depth <= 5 and you must not widen beyond the files listed below.

=== GOAL: a host must be able to put an account into `act_on` mode, and the router must actually dispatch ===

You own EXACTLY these files and may write in no other file under src/:
- src/Teleframe/Ingest/AccountRouteSeeder.php
- src/Teleframe/Ingest/RoutingEventGateway.php
- src/Teleframe/Ingest/UpdateRouter.php
- src/Laravel/Models/routing rules (whatever routing-rule model file exists under this directory — READ it, do not guess the name)

Plus, if and only if it does not already exist, you may create ONE new console command file under `src/Laravel/Console/` and its registration.

You may create or edit ONE new test file: `tests/Ingest/RoutingModeWritePathTest.php`.

NOT YOURS (other agents own these RIGHT NOW; READ them, never write): src/Laravel/Console/DaemonCommand.php, src/Laravel/Console/IngestCommand.php, src/Teleframe/Bus/**, src/Laravel/TeleframeServiceProvider.php, src/Laravel/config/**, composer.json, bin/teleframe-worker, src/Teleframe/Store/**, src/Teleframe/Notify/**, AGENTS.md, docs/**, and every other existing test file.

=== THE DEFECTS, with exact evidence from a completed audit ===

R1. **`UpdateStored` never fires by default, so handlers, Centrifugo and TStore are ALL dead on the normal path.** `UpdateRouter::mode()` defaults to `MODE_STORE_ONLY` (`src/Teleframe/Ingest/UpdateRouter.php:122,126`), so `RoutingEventGateway::emit()` returns false WITHOUT dispatching (`src/Teleframe/Ingest/RoutingEventGateway.php:53-55`), and `MirrorUpdateIngester.php:68-70` gates on the same value. A repo-wide grep finds NOTHING in `src/` that ever writes `MODE_ACT_ON`. The user-visible symptom: a host registers `onMessage('updateNewMessage', …)`, receives absolutely nothing, and there is no config knob and no command to change it. Meanwhile `RoutingEventGateway.php:28` has a docblock stating "unclassified peers default to act_on via the router", which DIRECTLY CONTRADICTS the code. A docblock that lies about a dispatch semantic is worse than no docblock.
FIX: ship the missing write path. The mechanism that must trigger the hot reload already exists and is already wired: `src/Teleframe/Ingest/RoutingSettingsObserver.php:63-67` observes the routing rules and hot-reloads them into the Redis route table `tg:bus:routes`, and the route table is read by `src/Teleframe/Bus/RouteTable.php:53-66`. So writing a rule row is sufficient — the observer does the rest. Concretely: (a) add a public write path that upserts a rule into `MODE_ACT_ON` — an artisan command is the lowest-risk form, since it needs no HTTP surface, no auth, and no route registration; (b) make the command's name and flags obvious and safe, and make it print the resulting mode and the Redis key that was refreshed, so the operator can verify; (c) require an explicit account/chat scope on the command so an operator cannot accidentally flip a whole tenant.

R2. **The catch-all seeder cements the dead default.** `src/Teleframe/Ingest/AccountRouteSeeder.php:42-52` ACTIVELY WRITES the catch-all `(0,0)` rule as `store_only`. Even once a write path exists, a re-seed silently reverts an operator's `act_on` decision for any peer that has no specific rule. FIX: make the seeder not fight the operator. Read the surrounding code and decide the correct precedence — the catch-all must be a DEFAULT that an explicit rule can override, not a value that overwrites an explicit decision. Preserve existing behaviour for the case where nothing explicit exists. State the precedence rule you implemented in your report, because it is a semantic decision.

R3. **Correct the lying docblock** at `RoutingEventGateway.php:28` so it matches the code's real behaviour. If you implement R1, the corrected text must describe the NEW behaviour, not just echo the old bug.

=== A CRITICAL COORDINATION CONSTRAINT ===
Another agent is concurrently editing `src/Laravel/Console/DaemonCommand.php` and `src/Teleframe/Bus/IngestConsumer.php` to make the daemon actually drain the bus and to create the Redis consumer group. Another is adding `psubscribe`/`xpending`/`xautoclaim`/`xrange`/`xdel`/`hdel` to `src/Teleframe/Bus/LaravelRedisAdapter.php`, and another is changing `xadd` to take a 4th options array. If your new console command needs to be REGISTERED, check how the other 17 commands under `src/Laravel/Console/` are registered and register yours in the same place — but if that registration point is a file you do not own, do NOT edit it; instead write the command class and report the exact file:line registration snippet needed so the orchestrator can route it. A command that is not registered is worse than no command, so be precise about this.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` passes on every file you own.
2. `tests/Ingest/RoutingModeWritePathTest.php` (new, yours) proves the real path, not a fake: (a) writing an `act_on` rule via your write path results in a row readable in `MODE_ACT_ON`; (b) after that write, `UpdateRouter::mode()` for a matching peer resolves to `MODE_ACT_ON` and `RoutingEventGateway::emit()` returns TRUE (i.e. it dispatches) — this is the assertion that actually matters, because a test that only checks the row exists does NOT prove dispatch; (c) running the seeder again does NOT revert an explicit `act_on` rule to `store_only` (the R2 regression guard). Follow the conventions in `tests/Ingest/RoutingEventGatewayTest.php` and `tests/Ingest/UpdateRouterTest.php` — read them and reuse their harness. Note `tests/Ingest/RoutingEventGatewayTest.php` injects a FAKE dispatcher, so your test must additionally assert the dispatch decision itself, not just that a fake was called.
3. `vendor/bin/phpstan analyse --level=5` on the files you own is clean.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Ingest/RoutingModeWritePathTest.php` is green. ONLY that file, ALWAYS behind a timeout. Then re-run and report `tests/Ingest/RoutingEventGatewayTest.php`, `tests/Ingest/UpdateRouterTest.php`, and any seeder test that exists — all must stay green.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*()` is BANNED there and phpstan enforces it. Use `sscanf`, `str_*`, `explode`, `substr`. `src/Laravel/**` MAY use regex.
- NEVER run the full test suite or `composer verify` in your terminal. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT `git add`, `git commit`, or `git push`. Other agents are working in this same tree RIGHT NOW.
- Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or `config/**`.
- The Redis route-table key `tg:bus:routes` is FROZEN — never rename it. The stream `tg:stream:updates` and group `teleclient` are likewise frozen.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and refuse loudly rather than silently degrade, and state the decision.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
For R1, R2, R3: FIXED / PARTIAL / BLOCKED with the file:line changed and the exact reason if not fully fixed. State the precedence rule you implemented in R2. Then: phpstan result, your new test's result line, the re-run result lines, and the exact file:line of the command-registration snippet you did NOT apply because the file is not yours. No praise, no narrative.

I'll start by reading the files I own and the surrounding context.

Now I'll write the command.

Now the R3 docblock fix in `RoutingEventGateway`.
