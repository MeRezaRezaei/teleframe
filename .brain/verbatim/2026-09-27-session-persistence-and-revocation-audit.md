You are a READ-ONLY audit sub-agent (LEVEL 2) in the PHP package /home/me/Documents/projects/teleframe. Your name/number/level is: LEVEL 2. You owe exactly ONE narrow slice and must NOT widen it, must NOT re-plan, must NOT touch other surfaces. You MAY spawn your own LEVEL 3 sub-agents if a slice splits further, but do not for this one.

ABSOLUTE CONSTRAINTS (you will be violated as a failure if you break them):
- Do NOT write, edit, create, or delete ANY file. Do NOT run `git add/commit/push/checkout/stash/reset`. Read-only commands only. Other agents are editing this same tree RIGHT NOW.
- Do NOT touch AGENTS.md. Do NOT modify .env. Session strings and API credentials are SECRETS: never print a real session value, never read a .env value into your output, never propose committing one. Tests must never require real credentials.
- Do NOT run the full test suite and do NOT run `composer verify`. Do NOT start S3, docker, Redis, RabbitMQ, a Temporal server, or ANY background process. You do NOT need to run any test — reading is enough. If you truly must run one test file: `timeout -k 5 200 vendor/bin/phpunit <single-file>`. Prefer not to.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Keep commands CHEAP. Exit 124 is a named failure you must report, never silently retried.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is banned there (phpstan enforces). NEVER propose adding regex in those paths. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` may use regex.
- Never ask a question whose answer is discoverable in this repo — read it and decide. Report findings, do not ask for approval.
- Prefer the repo knowledge graph: `graphify query "<question>"` from the repo root returns a scoped subgraph far smaller than raw grepping. `graphify-out/GRAPH_REPORT.md` only for broad architecture context.

YOUR SLICE — THE SESSION PERSISTENCE / RESTORATION / REVOCATION PATH ONLY. Relevant places: `src/Core/MTProto/SessionData.php`, `src/Core/MTProto/Client.php`, `src/Core/MTProto/Connection/EncryptedConnection.php`, the client/session factory in `src/Laravel/Services/TeleframeClient.php` (`user`, `fromSession`, `bot`, `botMtproto`, `resolveVaultAccount`, `defaultAccount`), the console command `src/Laravel/Console/` for `teleframe:login`, `teleframe:vault-add-account`, `teleframe:doctor`, the Vault at `src/Teleframe/Vault/`, and any DB/Eloquent model holding session rows (look in `src/Laravel/Models/` and `src/Schema/Generated/Models/` for a session or account model). Tests under `tests/` matching Session / Vault / Auth.

ANSWER THESE, with exact `file:line` evidence for every claim:

1. PERSISTENCE — how is MTProto session data actually persisted and restored? Is there a REAL DURABLE store (database row, Redis, or the encrypted S3/Telegram vault), or is it FILE-ON-DISK ONLY? Name the concrete store class(es) and the file:line where the session string is written and where it is read back. If session data is only ever handed to the caller as a string from a config/env/file and never durably written by the package itself, say so plainly — a first-time user would have to hand-manage it.

2. ROTATION / EXPIRY — is there a session rotation or expiry path? Does anything detect that a session is near expiry, or refresh/rotate it, or record when it was last validated? If not, say so plainly.

3. REVOCATION — this is the most important question. What happens when the server REVOKES a session (e.g. `auth_key_perm_denied`, `AUTH_KEY_UNREGISTERED`, `SESSION_REVOKED`, a 401, or a "session password required" error)? Does the package DETECT it and surface a RE-AUTH signal to the host app (an exception type, an event, a status flag, a non-zero exit from `teleframe:doctor`), or does it SPIN FOREVER retrying / reconnecting? Trace the actual error handling. Grep for `auth_key_perm_denied`, `AUTH_KEY`, `revoked`, `SESSION_REVOKED`, `unauthorized`, `reauth`, `re-auth`, `expired`, `relogin`. Prove the behaviour with file:line: where the error is raised, what is caught, and whether any loop retries it.

4. SPIN FOREVER — is there any retry / reconnect / polling loop that, on a permanently-dead session, loops without bound and without giving up? Name the loop and its file:line, and state whether it has a bound.

5. USER-VISIBLE FAILURE (required for every finding): for each failure mode, state precisely what a FIRST-TIME USER of the host Laravel app OBSERVES — silence (nothing at all), an exception, or a log line. Trace the real code path. AGENTS.md says the provider resolves to `NullLogger` by default and the engine is byte-for-byte silent by default — if a failure path only calls `$logger->error(...)` with no other surfacing, say explicitly that the failure is SILENT and name the file:line proving it. Also state what `php artisan teleframe:doctor` would report for a revoked session, if you can determine it.

ALREADY-FIXED, DO NOT RE-REPORT (a separate audit covered these; fixes are already in the tree): the store AMQP queue acking in a `finally` and unlinking the source file on failure; the notify AMQP path having no reconnect; the notify AMQP path having no credential guard / guest-guest defaults; the notify `auto` driver preferring Laravel's queue over a configured broker; the Temporal SDK in require-dev and /bin excluded from dist; the worker hardcoding its task queue with no env fallback. SKIP all of these entirely. (Session-string secrets being in git history is a known, separately-tracked exposure — do not re-report the credential-guard baseline itself, only the runtime SESSION behaviour asked about above.)

RETURN a compact structured report with these four headings, and nothing else (no praise, no tree summary, no preamble):
- `WORKS`: genuinely functional, each with file:line.
- `DANGEROUS`: ways a first deployment silently spins on a dead session or silently loses the session. RANKED by blast radius. Each entry: file:line, the user-visible symptom (silent / exception / log line), and the MINIMAL concrete fix.
- `MISSING`: what a real first release needs that does not exist.
- `TESTS`: which findings have ZERO coverage, and which have LOADLESS coverage (passes without the real dependency — e.g. a fake transport, a skipped branch, an in-memory double, or a hand-written session string that is not a real one). Give the test file path and test method name where you can.
Be terse and specific. Every claim needs a file:line.

I'll start by orienting on the graph and key files.

# WORKS

- **Durable store exists and is real.** `telegram_accounts.session` is a `text` column (`src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:31`) cast `'encrypted'` at `src/Teleframe/Vault/TelegramAccount.php:96`, so the auth key is encrypted at rest by Laravel's cast (not plaintext). `credentials()` reads it back at `src/Teleframe/Vault/TelegramAccount.php:128`.
- **Write happens at login, and only at login.** `LoginCommand::finalizeLogin()` → `exportString()` at `src/Laravel/Console/LoginCommand.php:281` → `storeSessionInVault()` writes the row at `src/Laravel/Console/LoginCommand.php:386`. The HTTP dashboard login does the same at `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:187`. `.env` fallback via `EnvFile::upsert()` at `src/Laravel/Console/LoginCommand.php:314`.
- **Restore path is correct.** `TeleframeClient::user()` rehydrates via `SessionData::importString()` at `src/Laravel/Services/TeleframeClient.php:141` (and `:253` for bots); vault read at `src/Laravel/Services/TeleframeClient.php:283`+`288`. `importString` is 5-field round-trip-safe (`src/Core/MTProto/SessionData.php:57-63`).
- **Revocation IS typed at the boundary.** `AUTH_KEY_UNREGISTERED|AUTH_KEY_INVALID|SESSION_REVOKED|SESSION_EXPIRED` → `AuthKeyException` at `src/Core/Exceptions/Rpc/RpcExceptionResolver.php:116`; a bare `-404` encrypted frame also maps there via `fromTransportCode()` at `src/Core/Exceptions/Rpc/RpcExceptionResolver.php:177`, raised from `assertNotTransportErrorFrame()` at `src/Core/MTProto/Connection/EncryptedConnection.php:729`. The class carries an actionable hint per error at `src/Core/Exceptions/Rpc/AuthKeyException.php:15-19`.
- **`Client::call()` does not evict the socket on an RPC error** — `catch (TelegramException) { throw; }` at `src/Core/MTProto/Client.php:285-286`, so a revoked session raises once rather than churning connections.
- **Credential hygiene is genuinely good.** `$hidden` on `session`/`bot_token` (`src/Teleframe/Vault/TelegramAccount.php:85-88`), `toArray()` never emits the auth key unless explicitly asked (`src/Core/MTProto/SessionData.php:79-92`), and the login command prints the session string only behind `--show-session` (`src/Laravel/Console/LoginCommand.php:307-311`).
- **Wire-level retry is bounded.** `maxAttempts = 2` in `EncryptedConnection::runCall()` at `src/Core/MTProto/Connection/EncryptedConnection.php:320-321` and the batch twin at `:440-442`; the `while (true)` read loops at `:780` and `:551` are poison-capped (`MAX_TRANSIENT_MESSAGES=3` `:47`, `MAX_STRAY_RESULTS=8` `:65`, `MAX_OUT_OF_BAND_UPDATES=10000` `:55`).
- **The daemon supervisor eventually stops** — `AccountWorker::MAX_UNEXPECTED_FAILURES=3` (`src/Teleframe/Daemon/AccountWorker.php:50`, enforced at `:158-160`) then `Daemon::allFailed()` → `return 1` (`src/Teleframe/Daemon/Daemon.php:213-215`).

# DANGEROUS

**1. Revoked session → infinite 2-second spin, completely silent. (highest blast radius)**
`UpdatePollerService::pollUser()` loop at `src/Laravel/Services/UpdatePollerService.php:265`; catch at `:284` calls `errorLoopAction()` (`:326-337`). `AuthKeyException` extends `TelegramException` extends `RuntimeException` (`src/Core/Exceptions/Rpc/RpcErrorException.php:14` → `src/Core/Exceptions/TelegramException.php:9`) — NOT `UnexpectedValueException` — so `errorLoopAction()` falls through to `ACTION_BACKOFF` at `:336`. `secondsToWait()` returns the 2-second floor for it (`src/Laravel/Services/UpdatePollerService.php:149`, FloodWait is the only special case at `:138`).
**Symptom: TOTAL SILENCE.** The `catch` block at `:284-293` contains no `$logger->call` and no `$this->line()` — the poller has no PSR-3 logger at all. A host app calling `pollUser()` directly (the documented public API) watches a dead session spin at 2 s/iteration indefinitely with zero output.
**Minimal fix:** in `errorLoopAction()` (`src/Laravel/Services/UpdatePollerService.php:326`), add one line above the `ACTION_BACKOFF` return: `if ($e instanceof AuthKeyException) { return self::ACTION_RETHROW; }` — plus the `use` import. One line, zero-regex, `src/Laravel/**` anyway.

**2. The daemon's bounded give-up is invisible: green "Daemon stopped.", exit 1, no reason.**
`Daemon::run()` catches the rethrown `AuthKeyException` at `src/Teleframe/Daemon/Daemon.php:204` and stores only `$e->getMessage()` into `$this->lastErrors` (`:208`). `DaemonCommand::handle()` **never reads `lastErrors()`** — grep confirms the only hits in `src/Laravel/Console/DaemonCommand.php` are lines 133 and 139 (a comment and `handle(): int`). After the ~82 s ladder (2+5+15+60 s from `BACKOFF_LADDER` at `src/Teleframe/Daemon/Daemon.php:48`) the user sees exactly:
- `Starting Teleframe daemon with N account(s)...` (`DaemonCommand.php:165`)
- ~82 seconds of nothing
- `✅ Daemon stopped.` (`DaemonCommand.php:231`) — printed unconditionally, even on the all-failed exit
- exit code 1

**Symptom: a SUCCESS-STYLED LINE masking a revoked session, plus exit 1 with no diagnostic.** Under systemd `Restart=always` or Docker `restart: always` — the standard deployment for a daemon — this is an unbounded restart cycle, re-dialling a permanently-dead session every ~82 s, printing the same two lines forever.
**Minimal fix:** in `DaemonCommand::handle()` between `:211` and `:231`, loop `$daemon->lastErrors()` and `$this->components->error("Account {$id}: {$msg}")`; move the `info('Daemon stopped.')` at `:231` behind `if ($exitCode === 0)`.

**3. `teleframe:doctor` reports OK for a revoked session. It never touches the user's session.**
`DoctorCommand::handle()` hardcodes a throwaway `new SessionData(dcId: $dcId, authKey: '')` at `src/Laravel/Console/DoctorCommand.php:46`, so `Client::ensureAuthKey()` (`src/Core/MTProto/Client.php:478`, `strlen(...) === 256` is false) always runs a **fresh handshake** and then probes `help.getNearestDc` (`src/Core/MTProto/Client.php:460`) — a method that needs no authorization. It then prints `OK handshake+getNearestDc {host}:{port} in {ms}ms` at `src/Laravel/Console/DoctorCommand.php:79` and returns 0.
**Symptom: actively misleading.** A first-time user whose only symptom is "my bot stopped receiving messages" runs the package's own health-check tool, sees a green OK, and concludes Telegram is fine. There is no flag on the command (`--dc`, `--bot` only, `src/Laravel/Console/DoctorCommand.php:19-21`) to check a stored session.
**Minimal fix:** add a `--account=` option; when present, load `TelegramAccount::query()->where('label',$label)->value('session')` and probe with `SessionData::importString()` on it instead of the blank one at `:46` — the resolver then surfaces `AuthKeyException` through the existing `probeConnectivity` catch at `:86`.

**4. `live_mode` defaults to `false` — a first deploy gets fabricated success, not an error.**
`src/Laravel/config/teleframe.php:68` → `'live_mode' => env('TELEFRAME_LIVE', false)`. `Client::call()` then returns a synthetic `['_'=>'rpc_result','_offline'=>true,'method'=>…,'params'=>…]` at `src/Core/MTProto/Client.php:258-264` for any encodable method.
**Symptom: SILENT WRONG DATA.** A new user who sets up `TF::user()->call('messages.getDialogs')`, gets `[]`/`0`, and has no error, no log, and no warning that nothing was ever sent. `TeleframeClient::dispatch()` (`src/Laravel/Services/TeleframeClient.php:60-82`) logs nothing on this path because no exception is thrown.
**Minimal fix:** in `Client::call()`'s offline branch (`src/Core/MTProto/Client.php:251`), emit one `$this->logger->warning('teleframe.mtproto.offline_marker_returned', ['method'=>$method])` before the return at `:258`. The class already holds `$this->logger` (`:77`).

**5. No rotation, no expiry, no last-validated record — the persisted session is write-once-forever.**
`exportString()` is called at exactly three sites in the whole package: `src/Laravel/Console/LoginCommand.php:281`, `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:87`, `:127`, `:174`. Nothing re-exports after a call. `serverSalt` is refreshed in memory only (`src/Core/MTProto/Connection/EncryptedConnection.php:800`, `:965`) and `absorbGeneratedKey()` mutates the `SessionData` in place (`src/Core/MTProto/Client.php:511-515`) — all discarded at process exit. `telegram_accounts` has no `status`, `last_validated_at`, or `revoked_at` column (`src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:23-36`).
**Symptom: the vault row is a tombstone.** The moment a key is revoked, the encrypted blob stays in the DB, still decryptable, still served by `userFromVault()` (`src/Laravel/Services/TeleframeClient.php:280-294`) to every future request, with no marker that distinguishes "works" from "revoked". Nothing in the package can tell an operator which accounts need re-login.
**Minimal fix:** add a `revoked_at` nullable timestamp to `telegram_accounts`, and in `UpdatePollerService::errorLoopAction()` (same one-line change as DANGEROUS 1) set it via the `SignalSink` alongside the existing `gapDetected()` hooks at `:385`/`:404`/`:420`. Then `resolveVaultAccount()` (`src/Laravel/Services/TeleframeClient.php:328`) can throw a named "needs re-login" `RuntimeException` next to its existing unknown-account throw at `:359`.

**6. `teleframe:backfill`'s flood retry is bounded but a revoked session is not distinguished from a flood wait.**
`fetchPage()`'s retry at `src/Laravel/Console/BackfillCommand.php:404` catches only `FloodWaitException` (`:407`) and caps at 4 (`:408`), so `AuthKeyException` propagates out of the `while (true)` peer loop at `:224` and kills the command. **Symptom: exception + non-zero exit** — acceptable, but the raw `RpcErrorException` message reaches the user with no "run teleframe:login" framing. Cheap improvement: catch `AuthKeyException` at `:240` and `$this->components->error('Session revoked for account …; re-run teleframe:login.')` + `return self::FAILURE`.

# MISSING

- **No `AuthKeyException` handler anywhere outside the resolver.** `grep -rn AuthKeyException src/` returns only its own definition plus the two construction sites in `RpcExceptionResolver.php:116,177`. The type is created and then never distinguished by a single consumer.
- **No re-auth event.** `src/Laravel/Events/` holds `TelegramUpdateReceived`/`TelegramResynced`/`TelegramGapDetected`; there is no `SessionRevoked`/`ReauthRequired` event and no entry in `UpdatePollerService`'s `SignalSink` (`:90-101` exposes only `gapDetected()`/`resynced()`).
- **No `logout`/`auth.logOut` on revocation.** A revoked key stays in the vault row.
- **No session-health command.** `teleframe:doctor` checks the wire, not a session; nothing lists which vault accounts have dead keys (DANGEROUS 5).
- **No expiry detection.** Telegram gives no expiry signal for auth keys, so the honest minimum — a last-validated timestamp plus a staleness warning in `vault:list` — does not exist.
- **No unhandled-revocation guard in `Client`.** A long-lived host process holding a `UserAccountScope` across a revocation gets no signal beyond the thrown exception; nothing flips a health flag on the scope.

# TESTS

**ZERO coverage (no test anywhere references these):**
- Revocation inside the poller loop — `tests/Laravel/UpdatePollerTest.php` has 18 methods (`testSecondsToWait*`, `testPollBotBacksOffForFloodWaitSeconds:143`, `testPollUserBacksOffForFloodWaitSeconds:193`) and **none** throws an `AuthKeyException`. Worse, `testSecondsToWaitGenericThrowableDefaultsToTwo:133` and `testSecondsToWaitNon429WithRetryAfterTextDefaultsToTwo:123` actively **pin the 2-second-forever behaviour as intended**. DANGEROUS 1 is load-bearing-as-tested.
- `AccountWorker::MAX_UNEXPECTED_FAILURES` against an auth-key failure — `grep -rn MAX_UNEXPECTED_FAILURES tests/` → **no hits at all**. The one bound that does exist is untested.
- `Daemon::allFailed()` / the `return 1` give-up path for a revoked session — `tests/Daemon/` and `DaemonAllFailedW42Test` (referenced at `src/Teleframe/Daemon/Daemon.php:270`) cover the empty-set case, not a real auth-key failure.
- `DaemonCommand` printing `lastErrors` — no test asserts the give-up is visible. DANGEROUS 2 is untested.
- `DoctorCommand` with a stored session — `tests/Laravel/Wire/DoctorCommandTest.php` has exactly one method, `testProbeConnectivityFailsCleanlyOnDeadHostWithoutApp:17`. It cannot reach Telegram, so DANGEROUS 3 is structurally untestable today.
- Vault write-back after login-via-HTTP (`TelegramLoginController.php:187`) — `tests/Laravel/Http/Dashboard/TelegramLoginFlowTest.php` exercises the flow but nothing asserts the row is re-written after a revocation.
- `telegram_accounts` lacking `revoked_at`/`status` — `tests/Vault/VaultMigrationTest.php` asserts the current shape, so adding the column is a one-test change.

**LOADLESS / double coverage:**
- `AuthKeyException` itself is covered only as a **string→type mapping**, never as runtime behaviour: `tests/Core/Wire/RpcExceptionResolverTest.php:44` (`assertInstanceOf(AuthKeyException::class, RpcExceptionResolver::resolve('SESSION_REVOKED'))`) and `:94-97` (`fromTransportCode(-404)`). Both call the resolver **directly with a hand-typed string** — no wire, no socket, no session. Nothing proves a real 4-byte `-404` frame from a socket reaches `assertNotTransportErrorFrame()` at `src/Core/MTProto/Connection/EncryptedConnection.php:724` and surfaces as an `AuthKeyException` to a caller.
- `tests/Core/MTProto/ClientOfflineContractTest.php` is a genuine and well-built test of DANGEROUS 4 — but it *asserts the offline marker is correct* (`test_offline_valid_method_returns_the_marked_offline_result:35`, `test_offline_marker_is_absent_from_a_real_wire_answer:45`). The fabrication is pinned as a contract, so fixing it is a deliberate breaking change, not a bug fix.
- `tests/Laravel/Console/LoginCommandSessionPrintTest.php` (4 methods, `:31/:47/:62/:76`) covers only the *print* behaviour of the session string. The vault write at `src/Laravel/Console/LoginCommand.php:386` — and the silent no-op when `--account` is absent, which returns `false` at `:376` and leaves the session `.env`-or-lost-only — is untested.
- `tests/Vault/VaultModelTest.php` (4 methods) covers encryption-at-rest and `$hidden`, but no test round-trips a real `exportString()` through the encrypted cast and back, so a cast-key rotation in the host app would silently break every stored session undetected.
