You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: give the daemon a working DEFAULT account session resolver, so a first-release host that adds an account to the database gets a dialing daemon instead of a silent skip. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree contains a LARGE amount of VERIFIED work. Do not redo, revert, or "improve" any of it. ===
Verified state: 139 tests green in tests/Bus+Supervisor+Console, 543 in tests/Store, 232 in Notify, 361 in Laravel, phpstan level 5 CLEAN, standalone-smoke exit 0 (113 checks). Several OTHER agents are editing `src/Laravel/Console/`, `src/Teleframe/Bus/`, and the Notify/Store config RIGHT NOW.

=== THE DEFECTS ===

S1. **The daemon has no default session resolver, so database accounts are silently skipped.** `DaemonCommand::SESSION_RESOLVER_KEY = 'teleclient.daemon.session-resolver'` (`src/Laravel/Console/DaemonCommand.php:101`) is NEVER bound by the package — a repo-wide grep finds only the constant itself and one test that injects a test double. Consequently `resolveAccounts()` at `DaemonCommand.php:285-294` skips EVERY registry row with "has no dialable credentials (config seed) and no session resolver — skipped." The user-visible symptom is the worst kind: an operator adds an account through `tf_accounts` or the dashboard, runs the daemon, and it is silently skipped. The ONLY working configuration is `config('teleframe.daemon.accounts')` with an inline `session_string`, which means credential-bearing env vars — directly contradicting this repo's hard rule that a `.env` containing session values must never be committed.
FIX: add the missing default binding in `TeleframeServiceProvider::register()`. The correct loader logic ALREADY EXISTS, is correct, and is documented at `src/Laravel/Services/RelaySessionResolver.php:86-98` — read it first and REUSE its approach rather than writing a second one. It resolves an account reference to a `MeRezaRezaei\Teleframe\Core\MTProto\SessionData` via the Eloquent `encrypted` session column on `src/Teleframe/Vault/TelegramAccount.php:60-71`. Bind it so it activates ONLY when the host has NOT already bound the key, so a host supplying its own resolver still wins.

S2. **`teleframe.bus.redis_client` is inert dead config.** `src/Laravel/config/teleframe.php:334-336` declares `redis_client => env('TELEFRAME_REDIS','predis')` and a repo-wide grep finds NO reader anywhere; the provider uses only `teleframe.bus.connection` (`TeleframeServiceProvider.php:225-229`). The config file's own comment at `:307-322` already self-documents the key as dead. An operator who sets `TELEFRAME_REDIS=phpredis` gets predis anyway, silently. `tests/Console/IngestCommandTest.php` has a test that asserts `config('teleframe.bus.redis_client')` EQUALS `getenv('TELEFRAME_REDIS') ?: 'predis'` — so the KEY must keep existing; read that test before you decide anything. YOU DO NOT OWN `src/Laravel/config/teleframe.php`, so do NOT edit or delete the key. Instead make the provider HONOUR it when non-default: thread the declared client into the Redis connection resolution at `:225-229` using whatever mechanism the provider already uses to obtain the connection, so the key stops being a lie. If honouring it cleanly is impossible without files you do not own, DO NOT half-implement — report the exact file:line and the exact change needed.

S3. **`teleframe:doctor` has no Redis or bus check.** A grep for `redis|bus|stream` in `src/Laravel/Console/DoctorCommand.php` returns NOTHING. YOU DO NOT OWN `DoctorCommand.php` and another agent may be in that directory — do NOT edit it. Report the precise probe set as a literal list of Redis commands so the orchestrator can route it: `PING`; `XLEN tg:stream:updates`; `XINFO GROUPS tg:stream:updates` (specifically: is the consumer group `teleclient` present?); and the size of `tg:stream:dead-letter`. Give the exact file:line where the probe belongs.

=== YOUR FILES ===
You own EXACTLY ONE src file:
- `src/Laravel/TeleframeServiceProvider.php`
Plus ONE new test file:
- `tests/Control/DaemonSessionResolverDefaultTest.php`

NOT YOURS: every other file in `src/Laravel/Console/` (another agent is active there), `src/Teleframe/Bus/**`, `src/Laravel/NotifyServiceProvider.php`, `src/Laravel/StoreBackupServiceProvider.php`, `src/Laravel/config/**`, `composer.json`, `bin/**`, `src/Teleframe/**`, `AGENTS.md`, `docs/**`, and every other existing test file.

=== CRITICAL COORDINATION CONSTRAINT ===
Another agent is concurrently editing `src/Teleframe/Bus/LaravelRedisAdapter.php`. It has ALREADY added `psubscribe`? NO — as of this writing `psubscribe` is NOT implemented and `subscribe()` still throws `LogicException` by design; another agent is being briefed to add it as `psubscribe(array $channels, callable $onMessage): object` returning a handle exposing `stop(): void`. Your edits to `TeleframeServiceProvider.php` must NOT depend on that method existing. Do not touch `LaravelRedisAdapter.php`.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l src/Laravel/TeleframeServiceProvider.php` passes.
2. `tests/Control/DaemonSessionResolverDefaultTest.php` (new, yours) proves: (a) resolving the container key `teleclient.daemon.session-resolver` from a booted provider yields something callable; (b) a host-supplied binding of the SAME key WINS over the default — the default must not clobber a host override, which is a real footgun and a real first-release bug; (c) the resolver returns null for an unknown account reference rather than throwing. Follow the style of `tests/Control/DaemonAutoRegistrationTest.php`, which already injects a resolver double — READ it for the harness and reuse it. NO database connection and NO real credentials: use a non-existent account id and assert the null path.
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Control/DaemonSessionResolverDefaultTest.php` green. ONLY that file, ALWAYS behind a timeout. Then re-run and report `tests/Control/DaemonAutoRegistrationTest.php`, `tests/Control/DaemonLiveReseatTest.php` and `tests/Console/IngestCommandTest.php` — they must stay green. Note honestly that the first two use a resolver TEST DOUBLE and therefore do NOT prove your default binding; only your new test does.
5. FALSIFICATION: demonstrate that if you reverted the binding, your new test FAILS. Report the observed failure.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- **A HANGING TEST IS WORSE THAN NO TEST.** A previous test here used a registered stream wrapper and hung the process, crashing the session three times. Never register a stream wrapper, never write an unbounded loop, never block, never sleep in a loop. If a test cannot be bounded, do not write it. Tear down anything you start.
- Do NOT `git add`, `git commit`, `git push`, `git checkout`, or `git stash` — the tree has other agents' uncommitted work. Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any file under `src/Teleframe/`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced). `src/Laravel/**` MAY use regex.
- Session strings and credentials are SECRETS. Never print a real session value, never read a `.env` value into your report, never propose committing one, and never require a real credential for a test. Tests must pass with ZERO credentials present.
- The public bind key `teleclient.daemon.session-resolver` is FIXED and must not be renamed — it is a documented forward-compatibility key, alongside three other frozen public bind keys: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backup.vault-factory`.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. For S1, S2, S3: FIXED / PARTIAL / BLOCKED with the file:line changed and the exact reason if not fully fixed. 2. phpstan result. 3. Your new test's result line. 4. The three re-run result lines, with the honest note that two are double-based. 5. Your falsification evidence. 6. The precise file:line list of follow-ups you did NOT implement because they live in files you do not own. No praise, no narrative.

I'll start by reading the relevant files.

Now the provider edits.

Now the `vaultAccountId` helper. Let me find a private static method area.

Now the test.

Now restructure the test to a single class with a real host-override proof.

Now falsification, phpstan, and the three re-runs.

## 1. Defects

**S1 — FIXED.** `src/Laravel/Providers/TeleframeServiceProvider.php:220-250` (`register()`, right after the `ROUTE_SEEDER_KEY` binding) now binds `DaemonCommand::SESSION_RESOLVER_KEY` with `bindIf` (host binding wins). Resolver: `session_ref` → `self::vaultAccountId()` (new helper at `:966-983`, strips an optional `scheme:` prefix, accepts a positive integer only) → `TelegramAccount::query()->find()` → `type === TYPE_USER` gate → `getAttribute('session')` (Eloquent `encrypted` cast) → `SessionData::importString()`. Same loader approach as `RelaySessionResolver::defaultVaultLoader()` (`src/Laravel/Services/RelaySessionResolver.php:86-98`); no second implementation of the logic, no session string ever in or out. The DB lookup is wrapped in `try/catch (Throwable) → null` because an unmigrated `telegram_accounts` table is an ordinary host state (the daemon already treats an unmigrated registry as "no accounts"); without it the resolver crashed the daemon with a PDOException — caught by the new test.

**S2 — BLOCKED (deliberately, and the repo already decided).** `teleframe.bus.redis_client` is registered in `ConfigKeyRegistry::DEAD` (`tests/Config/ConfigKeyRegistry.php:248`), whose own comment says "just wire it" is a compatibility break and is "left for whoever owns the wire layer". `tests/Config/DeadKeyRegressionTest.php:47-52` fails a DEAD key that gains a reader unless the config comment and the registry change in the same commit — both files I do not own (`src/Laravel/config/teleframe.php:334-336`, `tests/Config/ConfigKeyRegistry.php`). Threading it in the provider alone would turn a green test red in another agent's file, so I did not half-implement. Exact change needed, when a wire-layer owner is routed to it: in `src/Laravel/Providers/TeleframeServiceProvider.php:222-229`, read `teleframe.bus.redis_client` and, when non-default and the target connection has no explicit `client`/`driver`, set the driver on the RedisManager's snapshotted config before `$manager->connection($connection)`; then remove `teleframe.bus.redis_client` from `ConfigKeyRegistry::DEAD` → `READ` and drop the INERT comment at `src/Laravel/config/teleframe.php:307-336`. The `teleframe.bus.stream / group / reload_channel` keys remain core-layer work in `src/Teleframe/Bus/*` (out of scope entirely).

**S3 — NOT IMPLEMENTED (file not mine).** `src/Laravel/Console/DoctorCommand.php` has zero redis/bus references. Probe set, in this order, belongs in the doctor command's diagnostics section (immediately after the existing checks array / near the first `components->twoColumnDetail` call — the file has no such call today, so the probe list needs a home, e.g. a new `redisDiagnostics()` helper called from `handle()`):
1. `PING`
2. `XLEN tg:stream:updates`
3. `XINFO GROUPS tg:stream:updates` — report specifically whether consumer group `teleclient` is present
4. `XLEN tg:stream:dead-letter`

## 2. phpstan
`[OK] No errors` (level 5, `phpstan.neon.dist`).

## 3. New test
`OK (3 tests, 9 assertions)` — `tests/Control/DaemonSessionResolverDefaultTest.php`. No DB, no credentials, no stream wrappers, no loops/sleeps; bounded at 0.13s.

## 4. Re-runs (each `timeout -k 5 200`, single file)
- `tests/Control/DaemonAutoRegistrationTest.php` — OK (2 tests, 28 assertions)
- `tests/Control/DaemonLiveReseatTest.php` — OK (6 tests, 21 assertions)
- `tests/Console/IngestCommandTest.php` — OK (8 tests, 22 assertions)
- `tests/Config` — 52 tests, 2 FAILURES, **pre-existing and not mine**: `DeclaredKeyCoverageTest` reports 9 unclassified AMQP keys (`teleframe.notify.amqp.*`, `teleframe.tstore.amqp.*`, registry size 160 vs 151) from another agent's `src/Laravel/config/notify.php` / `teleframe.php` work. `teleframe.bus.redis_client` is not implicated; `DeadKeyRegressionTest` is green.

Honest caveat: `DaemonAutoRegistrationTest` and `DaemonLiveReseatTest` inject a resolver TEST DOUBLE (`$this->app->instance(DaemonCommand::SESSION_RESOLVER_KEY, …)`), so they do **not** exercise my default binding at all — only the new test does.

## 5. Falsification
With the `bindIf(...)` block removed from the provider (everything else intact), the new test fails as intended:
`test_default_session_resolver_is_bound_and_callable — the provider binds teleclient.daemon.session-resolver by default. Failed asserting that false is true.` at `tests/Control/DaemonSessionResolverDefaultTest.php:44`. Provider restored afterwards, `php -l` clean.

## 6. Follow-ups I did NOT implement (not my files)
- `src/Laravel/config/teleframe.php:307-336` — remove the INERT/DEAD self-doc for `redis_client` once wired.
- `tests/Config/ConfigKeyRegistry.php:248` — move `teleframe.bus.redis_client` from `DEAD` to `READ` in the same change.
- `src/Laravel/Providers/TeleframeServiceProvider.php:222-229` — the redis_client honouring itself, blocked on the two above.
- `src/Laravel/Console/DoctorCommand.php` — Redis/bus probe (4 commands listed above); a consumer-group-`teleclient`-missing result should be reported as a finding, not a hard failure.
- `src/Teleframe/Bus/StreamSchema.php` consumers — `bus.stream`/`group`/`reload_channel` remain inert by design; out of scope.
- `src/Laravel/Console/DaemonCommand.php:98-101` — the `SESSION_RESOLVER_KEY` docblock still says "Unbound by default: registry-only accounts are dialed only when the host binds one." That comment is now stale and should be corrected by whoever owns the file.
