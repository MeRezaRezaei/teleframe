You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal end to end: give the daemon a working default account session resolver, so a first-release host that adds an account to the database actually gets a dialing daemon instead of a silent skip. You may spawn L2 subagents for independent slices, depth <= 5, but you must not widen beyond the files listed.

=== GOAL: `teleframe:daemon` must dial accounts that exist in the database ===

You own EXACTLY ONE src file:
- src/Laravel/TeleframeServiceProvider.php
Plus ONE new test file: `tests/Control/DaemonSessionResolverDefaultTest.php`.

NOT YOURS (other agents own these RIGHT NOW; READ them, never write them): src/Laravel/Console/** (DaemonCommand, IngestCommand, TstoreCommand, NotifyCommand, SuperviseCommand, DoctorCommand, RoutingModeCommand), src/Teleframe/Bus/**, src/Laravel/NotifyServiceProvider.php, src/Laravel/config/**, composer.json, bin/teleframe-worker, src/Teleframe/Store/**, src/Teleframe/Notify/**, src/Teleframe/Ingest/**, AGENTS.md, docs/**, and every other existing test file.

NOTE: a file `src/Laravel/Console/RoutingModeCommand.php` already exists as uncommitted work by another agent. Do not touch it.

=== THE DEFECTS ===

S1. **The daemon has no default session resolver, so database accounts are silently skipped.** `DaemonCommand::SESSION_RESOLVER_KEY = 'teleclient.daemon.session-resolver'` (`src/Laravel/Console/DaemonCommand.php:101`) is NEVER bound by the package — a repo-wide grep finds only the constant itself and one test that injects a test double. Consequently `resolveAccounts()` at `DaemonCommand.php:285-294` skips EVERY registry row with "has no dialable credentials (config seed) and no session resolver — skipped." The user-visible symptom is the worst kind: an operator adds an account through `tf_accounts` or the dashboard, runs the daemon, and it is silently skipped. The ONLY working configuration is `config('teleframe.daemon.accounts')` with an inline `session_string`, which means credential-bearing env vars — directly contradicting this repo's hard rule that a `.env` containing session values must never be committed.
FIX: add the missing default binding in `TeleframeServiceProvider::register()`. The correct loader logic ALREADY EXISTS, is correct, and is documented at `src/Laravel/Services/RelaySessionResolver.php:86-98` — read it first and REUSE its approach rather than writing a second one. It resolves an account reference to a `MeRezaRezaei\Teleframe\Core\MTProto\SessionData` via the Eloquent `encrypted` session column on `src/Teleframe/Vault/TelegramAccount.php:60-71`. Bind it so it activates ONLY when the host has NOT already bound the key, so a host supplying its own resolver still wins.

S2. **`teleframe.bus.redis_client` is inert dead config.** `src/Laravel/config/teleframe.php:334-336` declares `redis_client => env('TELEFRAME_REDIS','predis')`, and a repo-wide grep finds NO reader anywhere. The provider uses only `teleframe.bus.connection` (`TeleframeServiceProvider.php:225-229`). The config file's own comment at `:307-322` already self-documents the key as dead. An operator who sets `TELEFRAME_REDIS=phpredis` gets predis anyway, silently. The audit confirms the bus DOES honour both drivers regardless, so this is a UX/doc defect, not a runtime bug. YOU DO NOT OWN `src/Laravel/config/teleframe.php`, so do NOT edit or delete the key. Instead make the provider HONOUR it when non-default: thread the declared client into the Redis connection resolution at `:225-229` using whatever mechanism the provider already uses to obtain the connection, so the key stops being a lie. If honouring it cleanly is impossible without files you do not own, DO NOT half-implement — report the exact file:line of the dead key and the exact change needed, and state clearly that the docs still tell users to set `TELEFRAME_REDIS=phpredis` where that env var currently changes nothing.

S3. **`teleframe:doctor` has no Redis or bus check, so a first-release operator is blind.** A grep for `redis|bus|stream` in `src/Laravel/Console/DoctorCommand.php` returns NOTHING. Combined with the separate finding that the daemon's default mode never drained the bus, a first-release operator has no way to learn any of this. YOU DO NOT OWN `DoctorCommand.php`, so do NOT edit it. Report the precise probe set that should be added, as a literal list of Redis commands, so the orchestrator can route it: `PING`; `XLEN tg:stream:updates`; `XINFO GROUPS tg:stream:updates` (specifically: is the consumer group `teleclient` present?); and the size of `tg:stream:dead-letter`. Give the exact file:line where the probe belongs.

=== A CRITICAL COORDINATION CONSTRAINT ===
Another agent is concurrently editing `src/Teleframe/Bus/LaravelRedisAdapter.php` to add a NON-BLOCKING pub/sub with EXACTLY this signature:
    `psubscribe(array $channels, callable $onMessage): object`
returning a handle exposing `stop(): void` only; `$onMessage(string $channel, string $payload): void`.
They are ALSO adding `xpending`, `xautoclaim`, `xrange`, `xdel`, `hdel` to that adapter, and changing `xadd` to accept a 4th options array (`['maxlen' => int]`). Your edits to `src/Laravel/TeleframeServiceProvider.php` must NOT depend on methods that do not exist yet, and must not conflict with that agent's work. Do not touch `LaravelRedisAdapter.php`. If S2 can only be done by touching it, report instead of doing.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l src/Laravel/TeleframeServiceProvider.php` passes.
2. `tests/Control/DaemonSessionResolverDefaultTest.php` (new, yours) proves the binding exists and WORKS: resolve the container key `teleclient.daemon.session-resolver` from a booted provider and assert it is callable; assert a host-supplied binding of the SAME key WINS over the default (the default must not clobber a host override — a real footgun and a real first-release bug); and assert the resolver returns null for an unknown account reference rather than throwing. Follow the style of `tests/Control/DaemonAutoRegistrationTest.php`, which already injects a resolver double — READ it for the harness and reuse it. No database connection and no real credentials: use a non-existent account id and assert the null path.
3. `vendor/bin/phpstan analyse --level=5 src/Laravel/TeleframeServiceProvider.php` clean.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Control/DaemonSessionResolverDefaultTest.php` green. ONLY that file, ALWAYS behind a timeout. Then re-run and report `tests/Control/DaemonAutoRegistrationTest.php` and `tests/Control/DaemonLiveReseatTest.php` — they must stay green, and note honestly that they use a resolver TEST DOUBLE and therefore do NOT prove your default binding; the only proof is your new test.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*()` is BANNED there and phpstan enforces it. `src/Laravel/**` MAY use regex.
- Session strings and credentials are SECRETS. Never print a real session value, never read a `.env` value into your report, never propose committing one, and never require a real credential for a test. Tests must pass with ZERO credentials present.
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT `git add`, `git commit`, or `git push`. Other agents are working in this same tree RIGHT NOW.
- Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any file under `src/Teleframe/`.
- The public bind key `teleclient.daemon.session-resolver` is FIXED and must not be renamed — it is a documented forward-compatibility key, alongside three other frozen public bind keys: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backup.vault-factory`.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
For S1, S2, S3: FIXED / PARTIAL / BLOCKED with the file:line changed and the exact reason if not fully fixed. Then phpstan result, your new test's result line, the two re-run result lines WITH the honest note that they are double-based, and the precise file:line list of follow-ups you did NOT implement because they live in files you do not own. No praise, no narrative.

I'll start by reading the relevant files to understand the existing patterns.

## Objective
- Fix `teleframe:daemon` so database-backed accounts use a default session resolver, while assessing the inert Redis client config and missing doctor diagnostics.
- Modify only `src/Laravel/TeleframeServiceProvider.php` and add `tests/Control/DaemonSessionResolverDefaultTest.php`.

## Important Details
- S1: bind fixed key `teleclient.daemon.session-resolver` in `TeleframeServiceProvider::register()` only when the host has not already bound it.
- Reuse the existing encrypted-account loading approach from `src/Laravel/Services/RelaySessionResolver.php:86-98`; do not duplicate credential/session handling or expose secrets.
- Required new-test coverage:
  - Booted provider resolves `teleclient.daemon.session-resolver` to a callable.
  - Host binding under the same key wins.
  - Unknown account reference returns `null`, not an exception.
  - No database, real account, session, or credentials.
- Follow the harness/style in `tests/Control/DaemonAutoRegistrationTest.php`.
- S2: `src/Laravel/config/teleframe.php:334-336` declares `redis_client => env('TELEFRAME_REDIS','predis')`, but the provider currently uses only `teleframe.bus.connection` at `src/Laravel/TeleframeServiceProvider.php:225-229`.
- Make S2 honor non-default `teleframe.bus.redis_client` through mechanisms already in the provider if cleanly possible; otherwise report the exact required change without touching forbidden files.
- Do not modify `src/Teleframe/Bus/LaravelRedisAdapter.php`; another agent is concurrently adding `psubscribe(array $channels, callable $onMessage): object`, stream methods, and `xadd` options.
- Provider changes must not depend on those not-yet-existing adapter methods.
- S3: do not edit `src/Laravel/Console/DoctorCommand.php`. Report where Redis/bus probes should be added and the exact probes: `PING`; `XLEN tg:stream:updates`; `XINFO GROUPS tg:stream:updates`, specifically checking for consumer group `teleclient`; and size of `tg:stream:dead-letter`.
- Only writable files:
  - `src/Laravel/TeleframeServiceProvider.php`
  - `tests/Control/DaemonSessionResolverDefaultTest.php`
- Never write `src/Laravel/Console/**`, `src/Laravel/config/**`, `src/Teleframe/**`, existing tests, `AGENTS.md`, `docs/**`, `composer.json`, or any other file.
- `src/Laravel/Console/RoutingModeCommand.php` has another agent’s uncommitted work; do not touch it.
- `src/Teleframe/**` and `src/Core/**` are zero-regex; do not add `preg_*`.
- Never print/read/report session values or credentials; tests must pass with zero credentials.
- Every command must use a real timeout, e.g. `timeout -k 5 <secs> <cmd>`.
- Never run the full suite, `composer verify`, or bare `vendor/bin/phpunit`.
- Do not run `git add`, `git commit`, or `git push`.
- Frozen public bind keys must not be renamed: `teleclient.daemon.session-resolver`, `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backup.vault-factory`.
- Final report must classify S1/S2/S3 as `FIXED`, `PARTIAL`, or `BLOCKED`, with file:line evidence and exact reasons.
- Required final verification/report:
  - `timeout -k 5 200 php -l src/Laravel/TeleframeServiceProvider.php`
  - `timeout -k 5 200 vendor/bin/phpstan analyse --level=5 src/Laravel/TeleframeServiceProvider.php`
  - `timeout -k 5 200 vendor/bin/phpunit tests/Control/DaemonSessionResolverDefaultTest.php`
  - Re-run `tests/Control/DaemonAutoRegistrationTest.php` and `tests/Control/DaemonLiveReseatTest.php`, each behind timeout.
  - State that the two existing daemon tests use resolver test doubles and do not prove the default binding.

## Work State
### Completed
- Began inspecting existing resolver patterns.
- Read `src/Laravel/Services/RelaySessionResolver.php`; output was truncated after line 50, so lines 86- still need direct inspection.
- No source or test edits have been made.

### Active
- Locating/recovering access to `src/Laravel/TeleframeServiceProvider.php` and inspecting its bindings, Redis resolution, and service-provider test harness.
- Determining whether S2 can be implemented solely in the provider without relying on concurrent adapter changes.

### Blocked
- Initial read failed with exact error: `File not found: /home/me/Documents/projects/teleframe/src/Laravel/TeleframeServiceProvider.php`.
- The same absolute-path read of `src/Laravel/Services/RelaySessionResolver.php` succeeded, so the checkout/provider-file state or current repository path needs verification.

## Next Move
1. Run timeout-bounded `pwd`, directory/file discovery, and `git status --short` to locate `src/Laravel/TeleframeServiceProvider.php` without modifying the shared tree.
2. Read the provider, `RelaySessionResolver.php:86-98`, `DaemonAutoRegistrationTest.php`, relevant daemon resolver code, and config comments; then implement only S1/S2 if safely possible and create the new timeout-bounded test.

## Relevant Files
- `src/Laravel/TeleframeServiceProvider.php`: sole production file owned; expected location currently returned “File not found”.
- `tests/Control/DaemonSessionResolverDefaultTest.php`: sole new test file to create.
- `src/Laravel/Services/RelaySessionResolver.php`: existing session-loading approach to reuse, especially lines 86-98.
- `src/Laravel/Console/DaemonCommand.php`: defines `SESSION_RESOLVER_KEY` at line 101 and `resolveAccounts()` at lines 285-294.
- `src/Teleframe/Vault/TelegramAccount.php`: encrypted session column at lines 60-71.
- `tests/Control/DaemonAutoRegistrationTest.php`: provider/test-double harness to reuse.
- `tests/Control/DaemonLiveReseatTest.php`: regression test to rerun; resolver-double based.
- `src/Laravel/config/teleframe.php`: dead `redis_client` declaration at lines 334-336 and misleading comment at lines 307-322; read-only.
- `src/Laravel/Console/DoctorCommand.php`: missing Redis/bus diagnostics; read-only.
- `src/Teleframe/Bus/LaravelRedisAdapter.php`: concurrently edited by another agent; strictly read-only.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
