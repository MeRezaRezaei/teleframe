READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe (Laravel package + raw MTProto engine).

YOU ARE LEVEL 3. You own EXACTLY ONE narrow sub-slot: WHAT THE OPERATOR/HOST APP ACTUALLY SEES WHEN SESSION-RELATED THINGS FAIL — observability and CLI UX. You must NOT audit durable storage internals, the retry/backoff loop math, or the restore entry-point API — other agents own those. Do not widen. You MAY spawn your own subagents (level 4) for independent sub-slots (e.g. one for logging wiring, one for the CLI commands).

ABSOLUTE CONSTRAINTS:
- READ-ONLY. Never write/create/edit/delete any file. Never run git commit/add/push. Deliverable is a text report only.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX (phpstan bans preg_* there). Never propose regex there. src/Laravel/**, src/Schema/**, src/Bot/** may use regex.
- Session strings and API credentials are SECRETS. Never print a real session value, never read .env, never quote actual credential literals. You may quote CODE and the operator-facing message strings.
- Do NOT run the full test suite, composer verify, or any docker/S3/background process. One focused test only if truly needed: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- EVERY shell command MUST be wrapped: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you report, never a silent retry.

SCOPE — read:
- The logging seam: src/Laravel/TeleframeServiceProvider.php (how teleframe.logging.logger is resolved, what the default is), src/Laravel/config/teleframe.php (logging block, session/redis config keys), and the LoggerInterface injections across src/Core/MTProto/Client.php, Connection/EncryptedConnection.php, Transport/StreamSocket.php, Crypto/AuthKeyFactory.php. Determine DEFAULTS precisely: is the engine NullLogger-by-default (total silence) when the host app binds nothing? Cite file:line for the resolution order and the fallback.
- The CLI: src/Laravel/Console/LoginCommand.php, PollCommand.php, DoctorCommand.php, DaemonCommand.php, IngestCommand.php, BackfillCommand.php. For each, determine: on a DEAD/REVOKED session, an unrecoverable auth error, Redis-down persistence, or a corrupt session — does the operator see a non-zero exit code and a message on the terminal, or does the command exit 0 / print nothing? Cite file:line for the specific error handling and exit codes. Pay special attention to whether these commands catch TelegramException broadly and return success anyway.
- src/Laravel/Http/Middleware/RequireTelegramUserSession.php and ScopeTelegramReadOnly.php — what does an HTTP request observe when the session is dead? HTTP status code and body, cited.
- src/Teleframe/AccountLifecycle/ — AccountLifecycleObserver.php and the events (AccountAdded, AccountRemoved, BotAdded): are these dispatched for a DEAD session, or only for DB add/remove? Cite file:line.
- src/Laravel/Events/ (TelegramUpdateReceived, TelegramResynced, TelegramGapDetected) — is there ANY event a host can subscribe to for "session needs re-auth"? If not, state plainly none exists.
- tests/: grep for tests asserting on logging output or on CLI exit codes for auth/session failure. Report which exist (file:line) or state none.

ANSWER PRECISELY, each with file:line evidence:
1. State plainly: is the engine NullLogger-by-default (total silence) for a host app that binds no logger? Cite the resolution file:line and the fallback class.
2. Dead/revoked session at the CLI: what does `teleframe:login`, `teleframe:poll`, `teleframe:doctor` actually print and what exit code? Cite file:line per command.
3. Dead/revoked session in a host HTTP app: status code + body, cited.
4. Is there ANY host-observable hook (event, exception type, callback) for "this session needs re-authentication"? Name it with file:line, or state plainly that only a raw AuthKeyException from deep in the wire layer is available and nothing more.
5. What does the operator see when Redis is down and a session cannot be persisted? Cite file:line.

OUTPUT FORMAT: terse bullets with file:line. No praise, no filler, no summary of what you read. Separate "WORKS" (one line each) from "PROBLEMS" (each: file:line, symptom in one sentence, MINIMAL concrete fix). Order PROBLEMS by blast radius, worst first.

I'll start by reading the logging seam and CLI files in parallel.

Reading the logging seam myself; dispatching two independent level-4 subagents in parallel for the CLI slice and the HTTP/events/tests slice.

The CLI subagent's report was truncated at the tool boundary — its exception-hierarchy finding survived, the per-command exit codes did not. Re-dispatching narrower with a hard brevity budget, split in two.

Second truncation. Reading the three command files directly rather than fighting the result cache.
