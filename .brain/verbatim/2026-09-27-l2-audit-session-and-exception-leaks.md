YOU ARE AN L2 READ-ONLY SECURITY AUDITOR in the PHP package /home/me/Documents/projects/teleframe. Level: L2. Do EXACTLY the slice below. Do not re-plan, do not widen scope, do not spawn subagents. Be efficient and decisive: a prior attempt at this slice died, so read specific files directly, do not explore broadly, and return your report within roughly 25 tool calls.

ABSOLUTE CONSTRAINTS:
- READ-ONLY. DO NOT WRITE/EDIT/CREATE ANY FILE (other agents are editing concurrently). NEVER run git add/commit/push/checkout/stash/restore.
- NEVER print a real secret value. Shape + location only. Never read a .env value. Quote the CODE LINE, never a value.
- EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT run the full test suite, `composer verify`, or `php bin/scan-credentials.php`. Never start a server/docker/background process.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*` banned). NEVER propose regex there. `src/Laravel/**` may use regex.
- `graphify` is NOT installed — use grep/read only.
- Never ask a question answerable from this repo.
- Prove reachability with a real call site, or prove the claim unreachable.

ALREADY FIXED — DO NOT RE-REPORT: session strings encrypted at rest in telegram_accounts.session; revoked auth key terminal (revoked_at); Random rate-limit sleeping; notify AMQP guest/guest refusal; credential guard bin/scan-credentials.php.

YOUR SLICE — **SESSION LIFECYCLE + LOGGING HYGIENE + EXCEPTION-MESSAGE LEAKS**. Prioritize in this order:

**TASK A (highest value) — EXCEPTION MESSAGE LEAKS.** An exception message leaks even when PSR-3 is filtered, because Laravel's handler logs `getMessage()` and monolog context often carries the whole exception object. Grep `throw new` across `src/` and read the base classes `src/Core/Exceptions/**` (TelegramException, DcMigrationException, Rpc/RpcExceptionResolver, Rpc/AuthKeyException, Rpc/PasswordHashInvalidException). Report every interpolated message that can contain a session string, bot token, access_hash, auth_key, phone number, private key, or password. Check each exception for a `getMessage()` override, `__toString()`, `toArray()`/`jsonSerialize()`/`__debugInfo` carrying a token, and a context/property bag. `DcMigrationException.php` claims its debug rendering excludes the token — VERIFY and report the comment as the finding if code contradicts it.

**TASK B — LOG CALLS NEAR SECRETS.** Read these exact lines and judge the context array / sprintf args: `src/Laravel/Services/TeleframeClient.php:73` and `:96`; `src/Laravel/Services/RelayVaultTerminalFactory.php:189` and `:207` (sprintf'd — check exactly what is interpolated); `src/Laravel/Notify/ExceptionReporter.php:104`; `src/Laravel/Notify/QueuedNotifyJob.php:141`; `src/Laravel/Notify/LaravelQueueNotificationQueue.php:158`; `src/Laravel/Realtime/UpdateStoredCentrifugoListener.php:56`; `src/Core/MTProto/Transport/StreamSocket.php:205,219,322,350,638,652`. Then grep `src/` for any remaining `->log(`/`error_log(`/`Log::` and check context keys.

**TASK C — SESSION STRING IN PLAINTEXT ELSEWHERE.** The DB column is encrypted (fixed). Is a session string ALSO logged, cached, put in a PSR-16 store (`src/Teleframe/Handler/EchoEliminator.php` PSR-16 registry, `src/Laravel/Services/RelayActiveAccount.php`, AccountLifecycle reload signal), placed in a Laravel session/cookie, written to a lock or temp file, echoed to stdout, or carried on an event object a listener logs? Grep every read of the `session` column and of `getSession()`, and trace each.

**TASK D — CONSTANT-TIME COMPARISON.** Any `==`/`===` on a session string, access_hash, auth_key, bot token, or password where `hash_equals` belongs. Also confirm the PasswordHasher path is constant-time where it matters.

**TASK E — CONSOLE COMMANDS.** Read `src/Laravel/Console/DoctorCommand.php` FIRST (a diagnostic command is the most likely secret-to-stdout leak), then `LoginCommand.php`, `VaultAddAccountCommand.php`, `VaultAddAppCommand.php`, `PassportCommand.php`, `TstoreCommand.php`, `BackupCommand.php`. Report any `--show-session`/`--dump`/`-v` flag or diagnostic path that prints a session string, token, or key to stdout (a CI log would capture it). Also read `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php` and `src/Laravel/Events/TelegramSessionRevoked.php` for a secret on an event object or in a response.

**TASK F — DOC CLAIMS.** `AGENTS.md` claims the engine is "byte-for-byte silent" via NullLogger and that session strings are credentials never logged. VERIFY both against the code; report the DOC as the finding if the code contradicts it. Also grep `docs/` and docblocks for "never logged" / "never leaves the process" style claims and check each.

**TASK G — SWALLOWED ERRORS.** Any `catch (\Throwable)` in the above files that swallows a decrypt/auth/signature failure, or logs at debug and continues as if the check passed.

REPORT FORMAT (terse, no praise, no file-tree summary). Each finding:
- Severity: CRITICAL / HIGH / MEDIUM / DEAD-or-FAKE-GREEN
- `file:line` + exact mechanism (quote the code line, never a value)
- What an operator/attacker observes, and the sink (stdout / log line / exception message / HTTP response / event)
- Minimal concrete fix
- REACHABLE or THEORETICAL + the call site proving it
Then `NUGGETS:` up to 3 one-liners. If nothing critical, say so plainly — do not manufacture findings. Rank by blast radius x likelihood.

I'll start by reading the highest-value files directly.
