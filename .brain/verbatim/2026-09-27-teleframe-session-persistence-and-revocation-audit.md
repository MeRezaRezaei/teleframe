READ-ONLY AUDIT of the SESSION surface in the PHP package at /home/me/Documents/projects/teleframe (Laravel + raw MTProto engine). You are a LEVEL 2 specialist: you own ONE narrow surface (SESSION PERSISTENCE + EXPIRY/REVOCATION) and must NOT widen into backup, notify, or anything else. You MAY spawn your own subagents if you find independent sub-slots (nesting depth <= 5 allowed).

ABSOLUTE CONSTRAINTS (inherited, non-negotiable):
- READ-ONLY. Do NOT write, create, edit, or delete ANY file. Do not run `git commit`/`git add`/`git push`. Do not touch AGENTS.md. Your deliverable is a text report, nothing on disk.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (phpstan bans preg_* there). Never propose adding regex in those paths. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` MAY use regex.
- Session strings and API credentials are SECRETS. Never print a real session value, never read .env values, never propose committing any. Tests must never require real credentials.
- Do NOT run the full test suite or `composer verify`. Never start S3/docker/any background process. If you need a focused test: `timeout -k 5 200 vendor/bin/phpunit <single-file>` only.
- Every shell command you run MUST be wrapped in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a named failure you report, never a silent retry.

SCOPE — start from `src/Core/MTProto/SessionData.php` (a single class file, NOT a directory). Then trace every consumer/producer of session data: the `TeleframeClient` entry points in `src/Laravel/Services/` (user / fromSession / bot / botMtproto), `src/Laravel/Services/TeleframeAuthService` (phone/QR/bot login), the Vault module (`src/Teleframe/Vault/` + `src/Teleframe/Backup/VaultInterface.php` + `src/Laravel/Console/VaultAddAccountCommand.php`, `VaultAddAppCommand.php`, `VaultListCommand.php`, `VaultUseDefaultCommand.php`), and any Redis/database/file persistence of session strings. Also relevant: `src/Teleframe/AccountLifecycle/`, `src/Teleframe/Backfill/`, `src/Teleframe/Daemon/`, and `src/Core/Services/UserAccountScope.php`.

ANSWER THESE FOUR QUESTIONS with exact file paths and LINE NUMBERS as evidence:

1. DURABLE STORE — where is MTProto session data actually persisted? Is it a real durable store (Redis / database / S3-backed vault) or file-on-disk only? Name the concrete backend(s) and the file:line that does the write. Is there a Redis-backed session store, and what is its failure mode when Redis is down? Is the session string written in PLAINTEXT anywhere (config, cache, DB column, log)?

2. RESTORE — how is a saved session read back and turned into a live client? Is there a real code path (e.g. `TeleframeClient::fromSession()`), and is it exercised by a test? What happens if the stored session is corrupt or truncated — is it detected and reported, or does it silently produce a broken client?

3. ROTATION / EXPIRY / REVOCATION — this is the important one. Telegram revokes sessions server-side (AUTH_KEY_UNREGISTERED, AUTH_KEY_INVALID, SESSION_REVOKED, and the account's session can be terminated from another device). Find out:
   a) Does the package DETECT a revoked/dead session? Search for those RPC error codes, and for `DcMigrationException`, `auth_key`, `AUTH_KEY_UNREGISTERED`, `AUTH_KEY_INVALID`, `session` expiry, and the auth-key regeneration path.
   b) When a session IS detected as dead, does the package (i) surface a distinct re-auth signal to the host app (a specific exception type, an event, a return value, a log line the host can hook), or (ii) silently re-auth, or (iii) SPIN FOREVER retrying against the dead session?
   c) Is there a retry/backoff cap, or does a dead session produce an infinite loop of reconnects? Give the file:line that proves whichever it is.
   d) Is there any session EXPIRY proactive check (a TTL, an expiry timestamp read from auth.exportedAuthorization / auth.importAuthorization), or is expiry only discovered reactively on first failure?

4. WHAT A FIRST-TIME USER OF THE HOST APP ACTUALLY OBSERVES WHEN IT FAILS — silent (nothing), exception bubbling, or a log line? Cover: dead session, unrecoverable auth error, Redis-down persistence, corrupt session. State plainly whether the engine is NullLogger-by-default (total silence) and whether `teleframe:login` / `teleframe:poll` (src/Laravel/Console/LoginCommand.php, PollCommand.php, DoctorCommand.php) surface the failure to the operator's terminal or not.

Useful context: tests live in `tests/` mirroring src by coverage area (flat under tests/, not a literal tree) — search for session/auth/vault-related test files. `docs/verbatim.md` + `docs/verbatim/*.md` are the user's raw words (byte-for-byte, never edit).

RETURN a compact, terse, structured report — NO praise, no filler, no summary of what you read. Use exactly these three sections:

WORKS: genuinely functional, with file:line evidence (one line each).
DANGEROUS: each way a first deployment SILENTLY LOSES A SESSION, silently spins forever on a dead session, or cannot re-auth. Each entry: file:line, the symptom in one sentence, a MINIMAL concrete fix. Order by blast radius (worst first).
MISSING: what a real first release needs that does not exist.

Be specific and terse. If something is genuinely fine, one line is enough. If something is dangerous, be precise about the failure.

I'll start by mapping the session surface.

Anchored on `SessionData`. Now fanning out 4 independent sub-slots as parallel subagents.
