READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe (Laravel package + raw MTProto engine). DO NOT WRITE, CREATE, EDIT OR DELETE ANY FILE. No git commit/add/push. Text report only.

YOU ARE LEVEL 4. You own EXACTLY ONE narrow sub-slot: host-HTTP-observable behaviour on a dead session, the account-lifecycle events, the event catalogue, and the test coverage of operator-visible failure. You must NOT audit durable storage internals, retry/backoff loop math, CLI commands (another agent owns those), or logging wiring (another agent owns it). Do NOT widen scope. You MAY spawn your own subagents (level 5) only for independent sub-slices (e.g. one for middleware, one for tests).

ABSOLUTE CONSTRAINTS:
- Every shell command MUST be wrapped: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you report, never a silent retry.
- Do NOT run the full test suite, `composer verify`, or any docker/S3/background process. If truly needed, ONE focused file: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- Session strings and API credentials are SECRETS. Never read .env. Never print a real session value. Never quote actual credential literals. You MAY quote CODE and operator-facing message strings.

READ (absolute paths under /home/me/Documents/projects/teleframe):
1. src/Laravel/Http/Middleware/RequireTelegramUserSession.php
2. src/Laravel/Http/Middleware/ScopeTelegramReadOnly.php
   For each: when the underlying Telegram session is DEAD / REVOKED / the session value is corrupt, what HTTP STATUS CODE and BODY does the host request observe? Cite file:line for the abort()/response code and body. State whether the operator/host can distinguish "session dead" from "no session" and from "unauthorized".
3. src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php plus AccountAdded.php, AccountRemoved.php, BotAdded.php. Are these dispatched ONLY on DB create/delete of TfAccount (i.e. row-level), or also when a live session goes dead/revoked? Cite file:line for the Eloquent event hook and for each event class definition (what payload it carries).
4. src/Laravel/Events/TelegramUpdateReceived.php, TelegramResynced.php, TelegramGapDetected.php. Read all three fully. Then grep the WHOLE src/ tree for any event, listener contract, callback, PSR-14 event, or exception type that signals "session needs re-authentication" / "session revoked" / "unauthorized" to a host app. Use e.g. `timeout -k 5 30 grep -rn "reauth\|re-auth\|SessionRevoked\|AuthKeyUnregistered\|AUTH_KEY_UNREGISTERED\|Unauthorized\|needs_login\|SessionExpired" src/ --include=*.php`. Report EXACTLY what exists with file:line. If there is NO host-observable hook for "this session needs re-authentication", state that PLAINLY and name the deepest raw exception a host can actually catch (class + file:line).
5. TESTS: grep tests/ for tests that assert on LOGGING OUTPUT or on EXIT CODES for auth/session failure, e.g. `timeout -k 5 30 grep -rn "AuthKeyUnregistered\|AUTH_KEY_UNREGISTERED\|assertSame(1\|assertSame(0\|Command::SUCCESS\|Command::FAILURE\|NullLogger\|LoggerInterface" tests/`. Report which test files exist that cover operator-visible session-failure behaviour, with file:line. Where there is a real gap (e.g. no test asserts CLI exit code on revoked session, no test asserts a 401/419 body), say so plainly.

OUTPUT FORMAT: terse bullets with file:line. No praise, no filler, no summary of what you read. Separate "WORKS" (one line each) from "PROBLEMS" (each: file:line, symptom in ONE sentence, MINIMAL concrete fix). Order PROBLEMS by blast radius, worst first.

I'll start by reading the specified files.

Now the greps. Let me run several in parallel.

The tests grep is noisy. Let me narrow it.

## Q2 — Middleware status/body on a dead session

**`RequireTelegramUserSession.php`**
- 401 + `{"message":"Unauthenticated."}` — const at `src/Laravel/Http/Middleware/RequireTelegramUserSession.php:45`, emitted at `:58`; resolver is `Auth::check()`/injected callable at `:73-75`, fails closed on throw at `:76-78`.
- It never reads the Telegram session/auth key at all — the guard is a *Laravel user* check. A dead/revoked Telegram session is invisible here.

**`ScopeTelegramReadOnly.php`**
- Emits **no status code and no body, ever**. `handle()` `:56-64` only conditionally opens a scope frame; `terminate()` `:66-76` closes it. There is no abort path in the file. Resolver at `:80-82`.

**Distinguishability at the host boundary**
| condition | status | body | source |
|---|---|---|---|
| anonymous (no Laravel user) | 401 | `{"message":"Unauthenticated."}` | `RequireTelegramUserSession.php:58` |
| authenticated, other user's account | 404 | `{"message":"Account not found."}` | `RelaySwitchController.php:43`, `RelayPresenceController.php:48` |
| account row has no session | 422 | `{"message":"Account has no session to render active."}` | `RelaySwitchController.php:47` |
| **session DEAD / REVOKED / corrupt** | **none — unhandled** | host's own 500 page | `src/Teleframe/Control/RelayTerminal.php:119` calls `$client->call()` with no catch |

## Q3 — AccountLifecycle events

- **Row-level only.** Hooks: `src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php:52` (`created`), `:57` (`updated`), `:62` (`deleted`); dispatch site `:101-120`. Wired model-side at `src/Laravel/Models/TfAccount.php:82-85` (`booted()` → `self::observe`).
- Daemon path is the same shape: `src/Laravel/Console/DaemonCommand.php:616` / `:644`, fired off a desired-vs-seated diff at `:511` — registry membership, never session health.
- Payloads: `AccountAdded` `(int $accountId, string $kind='account', ?string $label=null, string $change='added')` — `src/Teleframe/AccountLifecycle/AccountAdded.php:26-31`; `AccountRemoved` same shape with `change='removed'` — `AccountRemoved.php:20-25`; `BotAdded extends AccountAdded` forcing `kind='bot'` — `BotAdded.php:12-20`.
- `tf_accounts` has **no session-state column** (`src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:31` is just `enabled`), so a dead session cannot even be recorded, let alone announced.
- `AccountRemoved` therefore **never** means "session revoked" — it strictly means row deleted or dropped from the registry.

## Q4 — Re-auth signalling in the event catalogue

`TelegramUpdateReceived.php` (update payload, `:20-25`), `TelegramResynced.php` (pts/date/qts/seq, `:20-23`), `TelegramGapDetected.php` (slice/too_long/hole, `:36-39`) — none carries or signals auth state. Dispatched from `UpdatePollerService.php:380,399,414,547` and `TelegramWebhookController.php:45`.

**PLAINLY: there is NO host-observable hook for "this session needs re-authentication."** No event, no listener contract, no callback, no PSR-14 signal. `src/Core/Contracts/SignalSink.php:15-22` has exactly two methods (`gapDetected`, `resynced`).

**Deepest raw exception a host can actually catch:**
- **`MeRezaRezaei\Teleframe\Core\Exceptions\Rpc\AuthKeyException` — `src/Core/Exceptions/Rpc/AuthKeyException.php:11`**, extends `RpcErrorException` → `TelegramException`. Constructed for `AUTH_KEY_UNREGISTERED | AUTH_KEY_INVALID | SESSION_REVOKED | SESSION_EXPIRED` at `src/Core/Exceptions/Rpc/RpcExceptionResolver.php:116`, and for transport `-404` at `:177`. Its `rpcErrorMessage` field (`:13`) and `getMessage()` (`:15-21`) are the only machine-readable discriminator.
- `src/Teleframe/Passport/PassportRefusal.php:37-43` names the same tokens but is **passport-login-scoped only** (its only consumer is the passport chain).

## Q5 — Test coverage of operator-visible failure

- `tests/Laravel/Http/Middleware/RequireTelegramUserSessionTest.php:41,80,137` — asserts 401 + non-leaking body + fail-closed. **Laravel-user-absent only**; no Telegram-session-dead case.
- `tests/Core/Wire/RpcExceptionResolverTest.php:44,95` — the *only* `AuthKeyException` assertions in the repo; pure resolver unit tests (class identity, hint text).
- `tests/Control/AccountLifecycleObserverTest.php:138,164,187,209,379` + `tests/Laravel/Models/TfAccountTest.php:148` — row-level lifecycle only.
- **Real gap:** `grep -rn "AuthKeyException\|AUTH_KEY_UNREGISTERED\|SESSION_REVOKED" tests/Laravel/` returns **nothing** — zero Laravel-layer coverage of a revoked session. No test asserts a 401/419 body for it (**419 does not appear anywhere in `src/` or `tests/`**), and no test asserts a CLI exit code on a revoked session (`tests/Laravel/Console/LoginCommandSessionPrintTest.php`, `tests/Console/*`, `ConsoleCommandsCoverageTest.php` never mention it).

---

## WORKS

- `RequireTelegramUserSession.php:58` — anonymous request → 401 with a fixed, leak-free body; controller never reached.
- `RequireTelegramUserSession.php:76-78` — a throwing auth backend fails closed, never allows.
- `RequireTelegramUserSessionTest.php:137` — 401 proven end-to-end through the real stack.
- `RequireTelegramUserSessionTest.php:156-161` — `tg.auth` provably ordered before `tg.readonly`.
- `TfAccount.php:82-85` — lifecycle observer wired model-side, provider never observes.
- `AccountLifecycleObserver.php:94-98` — a bus-redis failure never hard-fails an account write; events still fire (`:232-256`).
- `AuthKeyException.php:15-21` — the dead-session hint is specific and actionable per token (`SESSION_REVOKED` names the re-login remedy).
- `RpcExceptionResolver.php:116,177` — both the rpc_error path and the raw `-404` transport frame resolve to the same typed class.

## PROBLEMS

1. **`src/Core/Contracts/SignalSink.php:15-22` + `src/Core/Exceptions/Rpc/RpcExceptionResolver.php:116`** — no event/callback signals "session needs re-auth"; a host can only catch a thrown `AuthKeyException`, so an operator must wrap every call site to learn their account died.
   *Fix:* add `sessionUnusable(AuthKeyException $e, int $accountId): void` to `SignalSink`, a `TelegramSessionUnusable` event, and dispatch it from the single catch that already sees it — `src/Laravel/Services/UpdatePollerService.php:284` and `src/Core/MTProto/Client.php:285`.

2. **`src/Teleframe/Control/RelayTerminal.php:119`** — `$client->call()` is unguarded, so a dead Telegram session reaches the host as an unhandled 500 with a host-authored body, not a 401.
   *Fix:* wrap line `:119` in `catch (AuthKeyException $e)`, dispatch the event from problem 1, and rethrow as a `RelaySessionUnusableException` carrying `$e->rpcErrorMessage`.

3. **`src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:74,136,161`** — all three login endpoints map *every* `TelegramException` to 422, so a revoked session, a wrong phone code and a bad app hash are one indistinguishable status.
   *Fix:* insert `catch (AuthKeyException $e) { return response()->json(['message' => 'Session no longer valid. Log in again.'], 409); }` above each of the three `TelegramException` catches.

4. **`src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php:52-62`** — a live session going dead emits nothing, so a subscriber cannot tell "revoked" from "still running"; and `tf_accounts` has no column to record it (`2026_09_22_000100_create_tf_accounts_table.php:31`).
   *Fix:* land problem 1's event; do **not** overload `AccountRemoved` — it already means "left the registry" and reusing it breaks `docs/handlers.md:37-39`.

5. **`tests/Laravel/Http/`** — no test drives `AuthKeyException` through any HTTP endpoint, so problems 2-3 would regress silently.
   *Fix:* one test in `tests/Laravel/Http/Dashboard/TelegramLoginFlowTest.php` (fake auth service throwing `AuthKeyException` → assert 409) and one in `tests/Control/` asserting the new event fires.

6. **`src/Laravel/Http/Middleware/ScopeTelegramReadOnly.php:80-82`** — `hasUserSession()` has no `try/catch`, unlike its sibling guard at `RequireTelegramUserSession.php:76-78`; a throwing auth backend turns into an unhandled 500 instead of a closed frame. Masked on `/tg` by the `tg.auth`-first ordering but exposed on host routes carrying only `tg.readonly` (`src/Laravel/Providers/TeleframeServiceProvider.php:65-68`).
   *Fix:* wrap `:80-82` in `try { … } catch (\Throwable) { return false; }`.
