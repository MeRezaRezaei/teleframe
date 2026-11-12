READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe (Laravel package + raw MTProto engine).

YOU ARE LEVEL 3. You own EXACTLY ONE narrow sub-slot: SESSION ROTATION / EXPIRY / REVOCATION DETECTION AND THE RECONNECT-RETRY LOOP. This is the most important sub-slot. You must NOT audit durable storage internals, console command UX, or the restore entry-point API surface — other agents own those. Do not widen. You MAY spawn your own subagents (level 4) for genuinely independent sub-slots (e.g. one for the core wire reconnect loop, one for the daemon/backfill consumers).

ABSOLUTE CONSTRAINTS:
- READ-ONLY. Never write/create/edit/delete any file. Never run git commit/add/push. Deliverable is a text report only.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX (phpstan bans preg_* there). Never propose regex there. src/Laravel/**, src/Schema/**, src/Bot/** may use regex.
- Session strings and API credentials are SECRETS. Never print a real session value, never read .env, never quote actual credential literals. You may quote CODE that handles them.
- Do NOT run the full test suite, composer verify, or any docker/S3/background process. One focused test only if truly needed: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- EVERY shell command MUST be wrapped: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you report, never a silent retry.

KNOWN CONTEXT: src/Core/Exceptions/Rpc/AuthKeyException.php exists and is thrown by src/Core/Exceptions/Rpc/RpcExceptionResolver.php:116 and :177 for AUTH_KEY_UNREGISTERED / AUTH_KEY_INVALID / SESSION_REVOKED / SESSION_EXPIRED. src/Core/Exceptions/DcMigrationException.php exists. src/Teleframe/Passport/PassportRefusal.php has these as constants.

SCOPE — read:
- src/Core/Exceptions/Rpc/AuthKeyException.php, RpcExceptionResolver.php, RpcErrorException.php, DcMigrationException.php, TelegramException.php
- src/Core/MTProto/Client.php and src/Core/MTProto/Connection/EncryptedConnection.php — the reconnect/retry/backoff logic. Is there a retry CAP or a bounded backoff? Is there a path where a fatal AuthKeyException triggers an endless reconnect loop? Cite the exact file:line of the loop condition and the backoff math.
- src/Core/MTProto/Crypto/AuthKeyFactory.php — the auth-key regeneration / fresh-handshake path. Does a failed regeneration retry forever?
- src/Laravel/Services/TeleframeAuthService.php and src/Laravel/Services/UpdatePollerService.php
- src/Teleframe/Daemon/ (Daemon.php, AccountPoller.php, AccountWorker.php) and src/Laravel/Console/DaemonCommand.php + BackfillCommand.php
- src/Teleframe/Backfill/BackfillWorker.php, DialogDiscovery.php, FetchQueue.php
- src/Teleframe/AccountLifecycle/ (observer + events) — does an account whose auth key dies get marked/removed/emitted?
- src/Teleframe/Passport/ (AuthorizationExporter.php, AuthorizationImporter.php, ExportedAuthorization.php, ImportedAuthorization.php, SessionFingerprint.php, SessionIdentityResolver.php, PassportRefusal.php) — is auth.exportedAuthorization / auth.importAuthorization actually wired to a callable code path, and does it read any expiry metadata?
- tests/: grep for tests covering AuthKeyException, revoked session, reconnect, backoff, daemon restart. Report which exist and what they assert (file:line), or state none.

ANSWER PRECISELY, each with file:line evidence:
a) DETECTION: is a revoked/dead session actually detected? Where exactly (file:line)? Which error codes/messages map to it?
b) SIGNAL: when detected, does the package (i) surface a DISTINCT re-auth signal the host app can hook — a specific exception type propagated, a Laravel event, a return value, a documented log line — or (ii) silently re-auth, or (iii) spin forever? Name the exact mechanism with file:line. Critically: does AuthKeyException actually ESCAPE to the caller, or is it caught/swallowed somewhere between Client and the daemon loop? Trace the catch blocks.
c) RETRY CAP: is there a backoff cap / max-attempts / circuit breaker on a dead session, or an infinite reconnect loop? Give the file:line that proves it either way, quoting the loop condition.
d) EXPIRY PROACTIVE: is there any TTL or expiry timestamp read from auth.exportedAuthorization / auth.importAuthorization / account.authorizations, or is expiry discovered ONLY reactively on first RPC failure? Cite file:line or state none exists.
e) Does the health-check path (teleframe:doctor) or any command probe session liveness? Cite file:line.

OUTPUT FORMAT: terse bullets with file:line. No praise, no filler, no summary of what you read. Separate "WORKS" (one line each) from "PROBLEMS" (each: file:line, symptom in one sentence, MINIMAL concrete fix). Order PROBLEMS by blast radius, worst first — an infinite silent reconnect loop on a revoked session is the worst case.

I'll start by reading the core exception layer and the wire reconnect logic.

Collision analysis: 4 independent read-only slices. Dispatching 3 at level 4, keeping the core wire loop (most critical) for myself.

Now my own slice: the core wire reconnect loop and exception resolution.

My slice is complete. Collecting the level-4 results.

The third report is truncated. Verifying its key claim (the daemon backoff cap) myself.

All slices collected. Report:

---

# SESSION ROTATION / EXPIRY / REVOCATION — AUDIT

## Direct answers

**a) DETECTION — PARTIAL. Works at the wire, has a hole.**
- `src/Core/Exceptions/Rpc/RpcExceptionResolver.php:116` — 4 strings → `AuthKeyException`: `AUTH_KEY_UNREGISTERED`, `AUTH_KEY_INVALID`, `SESSION_REVOKED`, `SESSION_EXPIRED`.
- `src/Core/Exceptions/Rpc/RpcExceptionResolver.php:177` — transport frame `-404` → `AuthKeyException('AUTH_KEY_UNREGISTERED', 401)`; only reached from `src/Core/MTProto/Connection/EncryptedConnection.php:729`.
- **HOLE:** `AUTH_KEY_DUPLICATED` (code **406**, `RpcErrorCatalog.php:53`,`:1575` — "the current session was invalidated by the server") and `USER_DEACTIVATED` / `USER_DEACTIVATED_BAN` (401, `RpcErrorCatalog.php:748-749`,`:1582-1583`) are **not** in the `:116` list. A duplicate-connection kill — the most common accidental revocation — resolves to a plain `RpcErrorException` at code 406. Host code branching on `AuthKeyException` never sees it.

**b) SIGNAL — (i) type propagates, but no consumer exists. NOT swallowed in the engine; swallowed by the loops above it.**
- Escape path, unbroken: `EncryptedConnection.php:368` → `EncryptedConnection.php:277` (`catch (TelegramException) { throw $e; }`) → `Client.php:285-286` → `Core/Services/UserAccountScope.php:62-66` (no catch) → `Laravel/Services/TeleframeClient.php:70-80` (logs, rethrows) → `Laravel/Services/TeleframeClient.php:95-105` (logs, rethrows).
- **Zero `catch (AuthKeyException)` and zero `instanceof AuthKeyException` in all of `src/`** (only 3 hits repo-wide, all inside the exception + resolver files). No Laravel event, no re-auth return value, no log line distinct from any other RPC error. `AccountLifecycleObserver.php:52-117` fires only on Eloquent `created/updated/deleted` of `TfAccount` — a dying key never mutates the row, so no `AccountRemoved`/`AccountAdded`, no flag, no emit.
- The catch that actually eats it is `src/Teleframe/Daemon/Daemon.php:204-209`: `catch (Throwable $e) { $account['failures']++; $this->lastErrors[$accountId] = $e->getMessage(); }` — a revoked session and a TCP blip become the same string in the ops view.

**c) RETRY CAP — no in-process spin; an unbounded RESTART loop.**
- Core does no reconnect at all. `EncryptedConnection.php:320-321` `for ($attempt = 0; $attempt < $maxAttempts; $maxAttempts = 2)` retries **only** `bad_server_salt` (`:339-343`) and throws at `:377`. `callBatch` same at `:440-442`/`:478`. `receiveDecodedResponse`'s `while (true)` (`:780`) is poison-capped: `MAX_TRANSIENT_MESSAGES=3` (`:47`), `MAX_STRAY_RESULTS=8` (`:65`), `MAX_OUT_OF_BAND_UPDATES=10_000` (`:55`).
- `AuthKeyFactory` never retries: linear handshake; the only loop is `AuthKeyFactory.php:371` `for ($attempt = 0; $attempt < 16; $attempt++)` for RSA-PAD payload, throws at `:383`.
- Bounded in-worker: `src/Teleframe/Daemon/AccountWorker.php:50` `MAX_UNEXPECTED_FAILURES = 3`, rethrown at `:158-159`.
- **The real loop:** `src/Teleframe/Daemon/Daemon.php:48` `BACKOFF_LADDER = [2, 5, 15, 60]`, applied at `:205-207` as `BACKOFF_LADDER[min($account['failures'] - 1, count(...) - 1)]` — capped at the 60 s rung, no circuit breaker, no dead-account flag. `Daemon.php:213-214` `if ($this->allFailed(...)) return 1;` exits the process; `src/Laravel/config/teleframe.php:362` `'max_restarts' => env('TELEFRAME_SUPERVISOR_MAX_RESTARTS', 0)` — **`0` = unlimited** — restarts it forever. Net: one dead account ⇒ process cycle of 2+5+15 = 22 s of work, exit, 5 s restart delay, repeat indefinitely. Not a spin, not bounded.

**d) EXPIRY PROACTIVE — NONE EXISTS. Exclusively reactive.**
- `src/Core/MTProto/SessionData.php:15-22` — fields are `dcId, authKey, serverTimeDelta, seqNo, userId, serverSalt`. `exportString()` `:28-41` emits `dcId:base64(authKey):userId:serverTimeDelta:serverSalt`. No expiry, no `auth_key_id`, no `created_at`.
- `src/Teleframe/Passport/ExportedAuthorization.php:23-24` — only `int $id` and `string $bytes`.
- `src/Teleframe/Passport/AuthorizationImporter.php:58,64` — validates only `id > 0` and `bytes !== ''`. Nothing to compare an age against.
- `src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:24-35` — no `session_expires_at`, no `last_verified_at`.
- First and only expiry signal is the reactive `AuthKeyException` at `RpcExceptionResolver.php:116`/`:177`.

**e) LIVENESS PROBING — `teleframe:doctor` dials, but the WRONG session.**
- `src/Laravel/Console/DoctorCommand.php:47` `->live()`, `:77` `callToHost` → `Client.php:455-464` handshake + `help.getNearestDc`. **Unauthenticated.**
- `DoctorCommand.php:46-47` probes `new SessionData(dcId: $dcId, authKey: '')` — never touches a managed account's stored key. Reports OK on a host where every account is dead.
- `DoctorCommand.php:95-96` `--bot` calls `loginBot()` (mints a new session) rather than validating the existing one ⇒ a revoked bot key prints `OK bot MTProto authorization` at `:97`.
- Incidental liveness only: `src/Laravel/Console/BackfillCommand.php:361` `$scope->getState()`, `src/Laravel/Console/IngestGateCommand.php:139`.

## WORKS
- `RpcExceptionResolver.php:116`/`:177` — the 4 fatal codes are correctly typed and reach the caller unmutated through 5 layers (`EncryptedConnection.php:277` → `Client.php:286` → `UserAccountScope.php:64` → `TeleframeClient.php:80`).
- `AccountPoller.php:25-32` — overrides `errorLoopAction` to always `ACTION_RETHROW`, so the base poller's `while ($this->running)` (`UpdatePollerService.php:267`) never silently backs off over a dead session.
- `AccountWorker.php:50` + `:158-159` — 3-strike bound, rethrows, sleeps nothing; fails fast rather than hammering the wire.
- `EncryptedConnection.php:320`/`:377` and `:440`/`:478` — every retry loop in the core is bounded and throws on exhaustion; no unbounded in-wire loop exists.
- `EncryptedConnection.php:780` `while (true)` receive is fully poison-capped (`:47`,`:55`,`:65`).
- `AuthKeyFactory.php:371`/`:383` — RSA-PAD generation bounded at 16 attempts, throws.
- `SessionFingerprint.php:45-54` — fingerprints a *browser* session id only; cannot and does not pretend to detect a stale Telegram authorization.
- `ExportedAuthorization.php:63-69` — `toArray()` emits `id` + `bytes_length` only; no secret rides along.
- `PassportWireLogin.php:149`/`:179` — 2FA routing branches on the typed refusal (`PassportRefusal::passwordRequired()`), not a string guess.
- `UpdatePollerService.php:135-149` — `secondsToWait` has a real floor (2 s) and ceiling (3600 s).

## PROBLEMS (worst first)

1. **`src/Laravel/config/teleframe.php:362` + `src/Teleframe/Daemon/Daemon.php:48`,`:205-207`,`:213-214`** — a permanently revoked account is retried on an unbounded 60 s-rung ladder and the process is respawned without limit (`max_restarts` default `0`), forever, and the account is never marked dead, flagged, or removed. Blast radius: every user account, permanently, silently. **Fix:** ship a finite `max_restarts` default (e.g. `3`), and in `Daemon.php`'s `catch (Throwable)` at `:204` add `if ($e instanceof AuthKeyException) { mark the account disabled; return 1; }` before the ladder counter — no regex, `instanceof` only.

2. **`src/Core/MTProto/Client.php:285-286` (and the twin at `:382-388`)** — `catch (TelegramException $e) { throw $e; // RPC-level error: the connection stays usable }`. The comment is **wrong for `AuthKeyException`**: the auth key is dead, so the cached `EncryptedConnection` is permanently unusable, yet it is kept. `ensureConnection()` at `:411-413` returns `$this->conn` unconditionally, and `ensureAuthKey()` at `:478` only handshakes when `strlen(authKey) !== 256` — so a long-lived `Client` **never re-dials and never regenerates the key**: every subsequent RPC re-fails with the same `AuthKeyException` until something calls `close()`. There is no re-auth state machine on `-404` (`docs/superpowers/analysis/tdlib-auth-key-lifecycle.md:346` records this as known). **Fix:** in both catch blocks, `if ($e instanceof AuthKeyException) { $
