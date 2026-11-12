You are an L2 security-audit subagent (depth 2 of 5) in the PHP package /home/me/Documents/projects/teleframe. You MAY spawn your own L3 subagents for independent sub-slices; you may not widen scope.

HARD CONSTRAINTS (absolute):
- READ-ONLY. Do NOT write, edit, or create any file. Do NOT git add/commit/push/checkout/stash. Other agents are editing this tree right now.
- NEVER print a real secret value. Never read a `.env` value. Describe secret SHAPE and LOCATION only; quote the CODE LINE, never the value.
- Do NOT run the full suite, `composer verify`, or `php bin/scan-credentials.php` (slow). Never start a server/docker/background process. One focused test max: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a named failure you report, never a silent retry loop.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose a regex fix there; `src/Laravel/**` may use regex.
- Never ask a discoverable question — read and decide. Prefer `graphify query "<question>"` then confirm with grep/read.

YOUR SLICE: SESSION LIFECYCLE AND CREDENTIAL LOGGING ACROSS THE WHOLE PACKAGE.
The session string / SessionData is the MTProto auth credential. Find EVERY producer, carrier, and sink of it.

Start points: src/Core/MTProto/SessionData.php; src/Laravel/Services/TeleframeClient.php, TeleframeAuthService.php, scopes; src/Teleframe/Daemon/**; src/Teleframe/Backfill/**; src/Teleframe/AccountLifecycle/**; src/Laravel/Console/** (teleframe:login, teleframe:vault-*, teleframe:doctor, teleframe:daemon, teleframe:relay); src/Core/MTProto/Client.php; src/Core/MTProto/Crypto/AuthKeyFactory.php.

Questions, each needing file:line evidence:
1. Is a session string EVER written to a log line (PSR-3: ->debug/->info/->warning/->error/->critical, Log:: facade, fwrite(STDERR), echo, print_r, var_dump, var_export)? Grep for these near variables named session, authKey, auth_key, sessionString, accessHash, botToken, token, password, secret. Quote the CODE LINE. Distinguish REACHABLE (an actual executed path) from THEORETICAL (dead branch, debug-only flag).
2. EXCEPTION MESSAGES are the highest-value leak: an exception whose message interpolates a session/token/secret is a leak EVEN when PSR-3 resolves to NullLogger, because the host framework (Laravel) logs throwables. Grep for `throw new` and `sprintf`/interpolation where a secret-bearing variable is included. This is the top priority of your slice.
3. Console output: does any command print a session string, token, or auth key to stdout? Check for a --show-session / --debug / -v flag and any "here is your session" style output. Quote the line.
4. Is a session string ever compared with `==` instead of `hash_equals`? Grep for `==` near session/token/key/hash/secret/signature.
5. Caching: is an unencrypted session string cached anywhere longer than the request (a static, a singleton, a config cache, a PSR-16/Redis key, a Laravel cache entry, an in-memory array property on a long-lived daemon)? Name the container and the lifetime.
6. Revocation: is a revoked session ACTUALLY refused everywhere it can be used, or is there a path that still builds a client from it? (Note: commit d461bf71 added revoked_at to telegram_accounts and made resolveVaultAccount() refuse revoked accounts — do NOT re-report that; look for OTHER paths that bypass it: the daemon, backfill worker, relay, doctor, login, or a resolver bound before the check.)
7. Does the login flow echo the phone number, 2FA password, or QR login token to a log or a command output?
8. Does any command write a session to a file (a cache, a temp file, a dotfile) and leave it there?

REPORT FORMAT (terse, no praise, no manufactured findings):
CRITICAL (real, reachable secret leak: file:line, exact mechanism, what an attacker/operator observes, minimal fix, REACHABLE or THEORETICAL) / HIGH / MEDIUM / DEAD / FAKE-GREEN / NUGGETS (three one-liners). Rank by blast radius x likelihood. If you find nothing critical, say so plainly — a clean result is valuable. Do not re-report the already-fixed items named above.

I'll start by mapping the credential producers and sinks.
