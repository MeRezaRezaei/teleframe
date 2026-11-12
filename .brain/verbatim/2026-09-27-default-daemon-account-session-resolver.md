You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal end to end: give the daemon a working default account session resolver, so a first-release host that adds an account to the database actually gets a dialing daemon instead of a silent skip. You may spawn L2 subagents for independent slices, but depth <= 5 and you must not widen beyond the files listed below.

=== GOAL: `teleframe:daemon` must dial accounts that exist in the database ===

You own EXACTLY these files and may write in no other file under src/:
- src/Laravel/TeleframeServiceProvider.php

You may create or edit ONE new test file: `tests/Control/DaemonSessionResolverDefaultTest.php`.

NOT YOURS (other agents own these RIGHT NOW; READ them, never write): src/Laravel/Console/** (DaemonCommand, IngestCommand, TstoreCommand, NotifyCommand, SuperviseCommand, DoctorCommand), src/Teleframe/Bus/** (LaravelRedisAdapter, IngestConsumer, RedisStreamSink), src/Laravel/config/**, composer.json, bin/teleframe-worker, src/Teleframe/Store/**, src/Teleframe/Notify/**, src/Laravel/NotifyServiceProvider.php, AGENTS.md, docs/**, and every other existing test file.

=== THE DEFECTS ===

S1. **The daemon has no default session resolver, so database accounts are silently skipped.** `DaemonCommand::SESSION_RESOLVER_KEY = 'teleclient.daemon.session-resolver'` (`src/Laravel/Console/DaemonCommand.php:101`) is NEVER bound by the package — a repo-wide grep finds only the constant itself and one test that injects a test double. Consequently `resolveAccounts()` at `DaemonCommand.php:285-294` skips EVERY registry row with the message "has no dialable credentials (config seed) and no session resolver — skipped." The user-visible symptom is the worst kind: an operator adds an account through `tf_accounts` or the dashboard, runs the daemon, and it is silently skipped. The ONLY working configuration is `config('teleframe.daemon.accounts')` with an inline `session_string`, which means credential-bearing env vars — and that directly contradicts this repo's own hard rule that a `.env` containing session values must never be committed.
FIX: add the missing default binding in `TeleframeServiceProvider::register()`. The correct loader logic ALREADY EXISTS, is correct, and is documented at `src/Laravel/Services/RelaySessionResolver.php:86-98` — read it first and REUSE its approach rather than writing a second one. It resolves an account reference to a `MeRezaRezaei\Teleframe\Core\MTProto\SessionData` via the Eloquent `encrypted` session column on `src/Teleframe/Vault/TelegramAccount.php:60-71`. Bind it so it only activates when the host has NOT already bound the key, so a host that supplies its own resolver still wins.

S2. **`teleframe.bus.redis_client` is inert dead config.** `src/Laravel/config/teleframe.php:334-336` declares `redis_client => env('TELEFRAME_REDIS','predis')`, and a repo-wide grep finds NO reader anywhere. The provider uses only `teleframe.bus.connection` (`TeleframeServiceProvider.php:225-229`). The config file's own comment at `:307-322` already self-documents the key as dead. So an operator who sets `TELEFRAME_REDIS=phpredis` gets predis anyway, silently. The audit also confirms the bus DOES honour both drivers regardless — so this is a UX/doc defect, not a runtime bug. YOU DO NOT OWN `src/Laravel/config/teleframe.php`, so do NOT edit or delete the key. Instead, make the provider HONOUR it if it is non-default: thread the declared client into the Redis connection resolution at `:225-229` so the key stops being a lie, using whatever mechanism the provider already uses to obtain the connection. If honouring it cleanly is not possible without touching files you do not own, DO NOT half-implement it — instead report the exact file:line of the dead key and the exact change needed, and state clearly that the docs still tell users to set `TELEFRAME_REDIS=phpredis` where that env var currently changes nothing.

S3. **`teleframe:doctor` has no Redis or bus check, so a first-release operator has no way to learn any of this.** A grep for `redis|bus|stream` in `src/Laravel/Console/DoctorCommand.php` returns NOTHING. Combined with the separate finding that the daemon's default mode never drained the bus, a first-release operator is blind. YOU DO NOT OWN `DoctorCommand.php`, so do NOT edit it. Report the precise probe set that should be added, as a literal list of Redis commands, so the orchestrator can route it: `PING`; `XLEN tg:stream:updates`; `XINFO GROUPS tg:stream:updates` (specifically: is the consumer group `teleclient` present?); and the size of `tg:stream:dead-letter`. Give the exact file:line where the probe belongs.

=== A CRITICAL COORDINATION CONSTRAINT ===
Another agent is concurrently editing `src/Teleframe/Bus/LaravelRedisAdapter.php` to add a NON-BLOCKING pub/sub with EXACTLY this signature:
    `psubscribe(array $channels, callable $onMessage): object`
returning a handle exposing `stop(): void` only; `$onMessage(string $channel, string $payload): void`.
They are ALSO adding `xpending`, `xautoclaim`, `xrange`, `xdel`, `hdel` to that adapter, and changing `xadd` to accept a 4th options array (`['maxlen' => int]`).
Your edits to `src/Laravel/TeleframeServiceProvider.php` must NOT depend on methods that do not exist yet, and must not conflict with that agent's work. Do not touch `LaravelRedisAdapter.php`. If S2 can only be done by touching it, report instead of doing.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l src/Laravel/TeleframeServiceProvider.php` passes.
2. `tests/Control/DaemonSessionResolverDefaultTest.php` (new, yours) proves the default binding exists and WORKS: resolve the container key `teleclient.daemon.session-resolver` from a booted provider and assert it is callable; assert that a host-supplied binding of the same key WINS over the default (the default must not clobber a host override — that is a real footgun and a real first-release bug); and assert the resolver returns null for an unknown account reference rather than throwing. Follow the style of `tests/Control/DaemonAutoRegistrationTest.php`, which already injects a resolver double — READ it for the harness and reuse it. No database connection and no real credentials: use a non-existent account id and assert the null path.
3. `vendor/bin/phpstan analyse --level=5 src/Laravel/TeleframeServiceProvider.php` is clean.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Control/DaemonSessionResolverDefaultTest.php` is green. ONLY that file, ALWAYS behind a timeout. Then re-run and report `tests/Control/DaemonAutoRegistrationTest.php` and `tests/Control/DaemonLiveReseatTest.php` — they must stay green, and note honestly that they use a resolver TEST DOUBLE and therefore do not prove your default binding; the only proof is your new test.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*()` is BANNED there and phpstan enforces it. `src/Laravel/**` MAY use regex.
- Session strings and credentials are SECRETS. Never print a real session value, never read a `.env` value into your report, never propose committing one, and never require a real credential for a test. Tests must pass with zero credentials present.
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT `git add`, `git commit`, or `git push`. Other agents are working in this same tree RIGHT NOW.
- Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any file under `src/Teleframe/`.
- The public bind key `teleclient.daemon.session-resolver` is FIXED and must not be renamed — it is a documented forward-compatibility key. It also sits alongside three other frozen public bind keys: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backup.vault-factory`.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE (refuse loudly rather than silently degrade) and state the decision.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
For S1, S2, S3: FIXED / PARTIAL / BLOCKED with the file:line changed and the exact reason if not fully fixed. Then: phpstan result, your new test's result line, the two re-run result lines WITH the honest note that they are double-based, and the precise file:line list of the follow-ups you did NOT implement because they live in files you do not own. No praise, no narrative.

I'll start by reading the relevant files to understand the existing patterns.
