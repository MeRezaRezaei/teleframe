READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe. DO NOT WRITE/CREATE/EDIT/DELETE ANY FILE. No git commands that mutate. Text report only.

YOU ARE LEVEL 4. You own EXACTLY THREE commands: DaemonCommand, IngestCommand, BackfillCommand. You must NOT touch LoginCommand, PollCommand, DoctorCommand (another agent owns them), nor logging wiring, storage internals, or retry/backoff math. Do NOT widen. You MAY spawn level-5 subagents for one command each.

HARD OUTPUT BUDGET: your final report MUST be under 2500 characters. A previous agent's report was TRUNCATED AND LOST for being too long. Brevity is mandatory. No preamble, no method narration, no file listings, no "I read X". ONLY the findings.

CONSTRAINTS:
- Every shell command wrapped: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure, report it, never retry silently.
- Never run the full suite / composer verify / docker / any background process. One focused test file max: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- NEVER read .env. Session strings and API credentials are SECRETS — never print a real value, never quote credential literals. You MAY quote code and operator-facing message strings.

READ IN FULL:
- src/Laravel/Console/DaemonCommand.php
- src/Laravel/Console/IngestCommand.php
- src/Laravel/Console/BackfillCommand.php
You may ALSO read src/Teleframe/Daemon/ (the per-account run loop) ONLY to determine whether a per-account AuthKeyException is caught and recorded, surfaced, or silently retried forever — cite file:line. Do not audit the retry math itself.

KNOWN CONTEXT (already established, do not re-derive): a dead/revoked session raises `MeRezaRezaei\Teleframe\Core\Exceptions\Rpc\AuthKeyException` (src/Core/Exceptions/Rpc/AuthKeyException.php:11) which extends RpcErrorException:14 -> TelegramException:9 -> RuntimeException. A CORRUPT/unparseable session string raises `InvalidArgumentException` from src/Core/MTProto/SessionData.php:49 or :54 — which is NOT a TelegramException.

FOR EACH of the three commands, report EXACTLY:
1. Dead/revoked session: literal operator-visible message string(s) emitted (quote them), and the process EXIT CODE. Cite file:line for the catch block and the handle() return.
2. Redis-down / persistence failure: does the operator see a message and a non-zero exit, or is it swallowed? Cite file:line.
3. Corrupt session: diagnosable message, raw stack trace, or nothing? Cite file:line.
4. Does any catch swallow the failure and still return 0/self::SUCCESS? Cite file:line. For the daemon specifically: does a per-account AuthKeyException end the run with a non-zero exit, or does the daemon log it into a lastErrors array and keep looping / exit 0?

OUTPUT FORMAT, nothing else:
WORKS
- <file>:<line> <one line>

PROBLEMS  (worst blast radius first; each: file:line | symptom in ONE sentence | MINIMAL concrete fix)
- <file>:<line> | <symptom> | <fix>

Be exact about exit codes: name whether handle() returns self::SUCCESS (0), self::FAILURE (1), or an int literal, and the line number of that return.

I'll read the three commands and the daemon run loop.

WORKS
- DaemonCommand.php:706-713 Redis group failure warned, not fatal (loopback ops)
- DaemonCommand.php:139/145, :188/190 no-accounts → self::FAILURE (1) with a clear message
- DaemonCommand.php:750, :771, IngestCommand.php:39, :68, BackfillCommand.php:356, :128 self::SUCCESS (0) only on real completion
- BackfillCommand.php:465-472 unbound cursor ledger throws a diagnosable RuntimeException
- BackfillCommand.php:91, :135 missing account/peers → self::FAILURE (1)
- Daemon.php:222 / :175 clean stop → 0; :214 all-failed → 1

PROBLEMS
- DaemonCommand.php:228 | `$daemon->run()`'s per-account failures are never read — `Daemon::lastErrors()` (Daemon.php:160) has no caller in src/Laravel/Console, so a dead-session `AuthKeyException` is retried 3× (AccountWorker.php:50,158), recorded into `lastErrors` (Daemon.php:208) and never printed; the operator sees only "Daemon stopped." and, since a single revoked account is isolated by backoff while others keep running, the process exits 0. | after `run()`, loop `$daemon->lastErrors()` and `$this->components->error()` each, and `return 1` when non-empty.
- Daemon.php:204-209 | catch records `$e->getMessage()` only — no class name, so "AUTH_KEY_UNREVOKED" is indistinguishable from a socket error, and the daemon retries the dead session indefinitely. | record `get_class($e).': '.$e->getMessage()`, and stop re-seating a worker whose `lastErrors()` names an `AuthKeyException`.
- IngestCommand.php:34, :54 | no try/catch anywhere: a Redis-down `consumeOnce()` throws a raw `Predis/Connection` stack trace out of the loop, killing the long-running drain; a corrupt session's `InvalidArgumentException` (SessionData.php:49/54) is likewise only a raw trace with no account id. | wrap `consumeOnce()` per iteration, print `$e->getMessage()` with the tenant, sleep, and count consecutive failures → `return self::FAILURE` past a cap.
- DaemonCommand.php:721 | `new LaravelRedisAdapter(Redis::connection())` is outside any try/catch in `--ingest-only`, so Redis-down aborts boot with a raw connection exception instead of a message. | catch `Throwable` around it, `components->error('Redis unavailable: ...')`, `return self::FAILURE`.
- DaemonCommand.php:317 | `catch (\Exception)` in `registryAccountConfigs()` also swallows a *live DB outage* as "table not migrated", silently falling back to the config seed — no operator message, no exit impact. | rethrow when the cause is not a missing-table `QueryException`; else warn "tf_accounts unreadable: ...".
- DaemonCommand.php:534-540 | seat failures (including a corrupt `SessionData` from the resolver seam) degrade to `components->warn` each rotation — an unresolvable account is retried forever with a growing warn flood and exit 0. | count consecutive seat failures for the id and `unseat()`/skip it after a few, or record it for a non-zero exit.
- BackfillCommand.php:240-247 | a dead session's `AuthKeyException` escapes `BackfillWorker` uncaught → raw stack trace, no peer/account context; the operator cannot tell which of N peers died. | catch `Throwable` per peer in the queue loop, record it in `$deadPeers` with the peer key, and print `account=%d peer=%s: <message>`.
