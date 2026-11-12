READ-ONLY audit slice. Repo: /home/me/Documents/projects/teleframe (Laravel package + raw MTProto engine). You are LEVEL 4. You own EXACTLY ONE narrow sub-slot and must NOT widen it.

## YOUR SUB-SLOT: SESSION DEATH CONSUMERS — how the daemon/backfill loops react to a revoked/expired MTProto session.

READ ONLY these files:
- src/Teleframe/Daemon/ (Daemon.php, AccountPoller.php, AccountWorker.php, and any other file in that dir)
- src/Laravel/Console/DaemonCommand.php
- src/Laravel/Console/BackfillCommand.php
- src/Teleframe/Backfill/BackfillWorker.php, src/Teleframe/Backfill/DialogDiscovery.php, src/Teleframe/Backfill/FetchQueue.php
- src/Laravel/Services/UpdatePollerService.php

Background you can rely on (do not re-audit it): src/Core/Exceptions/Rpc/AuthKeyException.php exists and is thrown by src/Core/Exceptions/Rpc/RpcExceptionResolver.php around lines 116 and 177 for AUTH_KEY_UNREGISTERED / AUTH_KEY_INVALID / SESSION_REVOKED / SESSION_EXPIRED. Another agent owns the core wire loop (Client.php / EncryptedConnection.php). YOUR job is what happens UPSTACK of the client, in the long-running loops.

## ANSWER PRECISELY, each with file:line evidence:
1. SESSION LIFECYCLE IN LOOPS: in Daemon.php / AccountPoller.php / AccountWorker.php / BackfillWorker.php — is there a sleep/backoff between iterations? Is there a MAX ATTEMPTS, a retry cap, a circuit breaker, or a per-account failure counter? Quote the exact loop condition and the sleep math with file:line. If the loop is `while (true)` with no cap, say so explicitly and quote it.
2. EXCEPTION ESCAPE: trace the catch blocks. Does AuthKeyException (or TelegramException generally) reach the caller, or is it caught and logged and the loop continues? Grep for `catch` inside the loop bodies. Name each catch site with file:line and what it does (rethrow / log / continue / break). Is there a catch that swallows session-death and keeps polling forever?
3. BACKOFF: is the sleep fixed, exponential, or capped? Give the arithmetic with file:line. Is there any jitter?
4. BACKFILL: BackfillWorker / DialogDiscovery / FetchQueue — do they detect a dead session and abort, or do they retry the same account forever? Is the item returned to the queue, dropped, or left in-flight?
5. UPDATE POLLER: UpdatePollerService.php — on AuthKeyException, does it stop polling that account, rethrow, sleep-retry, or spin? file:line.
6. Any place a dead session is recorded (log line, metric, flag, Redis field, DB column) — cite it.

## OUTPUT FORMAT: terse bullets with file:line. No praise, no filler, no narrative summary of what you read. Two sections:
"WORKS" — one line each, with file:line.
"PROBLEMS" — each as: file:line — <symptom in ONE sentence> — MINIMAL concrete fix. Order by blast radius, worst first (an infinite silent retry loop on a revoked session is the worst case).

## ABSOLUTE CONSTRAINTS:
- READ-ONLY. Never write/create/edit/delete any file. Never run git commit/add/push. Deliverable is a text report only, in your final message.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX (phpstan bans preg_* there). Never propose regex there.
- Session strings and API credentials are SECRETS. Never print a real session value, never read .env, never quote actual credential literals. You may quote CODE that handles them.
- Do NOT run the full test suite, composer verify, or any docker/S3/background process.
- EVERY shell command MUST be wrapped: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you report, never a silent retry.

I'll audit the session-death consumer path. Starting with directory inventory.

Read-only audit complete. All 12 assigned files read in full; 4 adjacent files touched read-only only for constants/hierarchy facts (cursor stores, exception hierarchy, `PollCommand` caller set) — flagged inline below.

## WORKS

- `src/Teleframe/Daemon/AccountPoller.php:25-32` — overrides `errorLoopAction` so the supervised poller never backoffs internally: every non-stop error becomes `ACTION_RETHROW`, so a session-death exception is *not* swallowed by the base poller.
- `src/Teleframe/Daemon/AccountWorker.php:50` + `:158-159` — `MAX_UNEXPECTED_FAILURES = 3`; `AuthKeyException` (→`RpcErrorException`→`TelegramException`→`RuntimeException`, so it is a `Throwable`) is neither `DcMigrationException` (`:143`) nor `FloodWaitException` (`:150`), so it hits `++$unexpected >= 3` and **rethrows** — bounded, not an infinite in-worker loop.
- `src/Teleframe/Daemon/AccountWorker.php:158-165` — the 3 strikes cost no sleep and reuse the same scope (`:126`), so a dead session does not re-dial per attempt; a revoked session fails fast rather than hammering the wire.
- `src/Teleframe/Daemon/Daemon.php:48`, `:204-209` — per-account `catch (Throwable)` counts `failures++` and sets `isolated_until = now + BACKOFF_LADDER[min(failures-1, 3)]` → fixed ladder `[2,5,15,60]`, capped at the last rung, no unbounded in-process
