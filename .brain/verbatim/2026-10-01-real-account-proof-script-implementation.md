You are CHILD LEVEL L2 in a nested agent stack. Repo: /home/me/Documents/projects/teleframe (PHP 8.3/8.4). There is a real host app at /home/me/Documents/projects/teleframe-app which consumes this package via a composer path repository.

YOUR EXACT JOB (do exactly this, nothing wider):
Build ONE new script, `bin/prove-real-account.php`, that proves end to end — from a REAL host app's .env, through the package as a customer consumes it — that a real Telegram account is reachable with a stored session. It must be safe by construction and honest by construction.

YOU OWN EXACTLY ONE FILE: bin/prove-real-account.php (create it). Do not edit any other file in the repo. Another agent owns .gitlab-ci.yml and .opencode-ci/, a third owns tests/. Never touch those, and never edit src/ — if you believe src/ has a bug, REPORT it, do not fix it.

=== MEASURED FACTS (verified by me; do not re-derive) ===
1. The session IS ALIVE. A previous agent session concluded it was dead (AUTH_KEY_UNREGISTERED) and that conclusion was WRONG — it came from a probe that failed on TL encoding (`TLEncoder: missing field 'id' for users.getUsers`), not on auth, and the agent read an encoding error as an auth failure. I then ran the correct probe and it returned the real account:
   parsed: dcId=1 authKeyLen=256 userId=1724372757
   `$scope->call("users.getUsers", ["id" => [["_" => "inputUserSelf"]]])` -> `[{"_":"user","self":true,"id":1724372757,...}]`
   So: do NOT assume the session is dead. Do NOT write a script that expects failure. And do NOT let a script report "session dead" on the basis of an encoding or transport error — that exact misreading is the bug we are killing.

2. How the host app actually hands the session to the package (this is the contract your script must mirror):
   /home/me/Documents/projects/teleframe-app/config/teleframe.php does:
       'session_string' => base64_decode((string) env('TELEGRAM_SESSION_1', ''))
   i.e. the .env holds a base64 string; config decodes ONE layer; what reaches the client is 508 chars; decoding THAT yields the canonical `dcId:base64(authKey):userId:serverTimeDelta:serverSalt` colon format, which `SessionData::importString()` parses into dcId=1, a 256-byte authKey, userId=1724372757.
   The client's own heuristic is in src/Laravel/Services/TeleframeClient.php around lines 138-149: if `base64_decode($s, true)` contains ':' -> `SessionData::importString()`, else treat the string as a raw auth key. For the host app's shape that heuristic takes the importString branch and is CORRECT. (A previous session added a "fix" here on a false premise and I reverted it. Do not reintroduce it.)

3. The right live probe is `users.getUsers` with `["id" => [["_" => "inputUserSelf"]]]` — an authenticated, read-only, harmless call that proves the auth key is registered. `help.getNearestDc` is UNAUTHENTICATED: it succeeds even with a dead key, so it proves nothing about auth and must not be the script's success criterion.

=== WHAT THE SCRIPT MUST DO ===
1. Read a real host app's `.env` by path given as argv[1] (default `/home/me/Documents/projects/teleframe-app/.env`). Parse it WITHOUT booting Laravel, the same way /home/me/Documents/projects/teleframe-app/scripts/verify-seed.php does (read that file first and follow its conventions). This package is plain-PHP-constructible on purpose; keep it that way.
2. Reconstruct the session EXACTLY as config/teleframe.php does — `base64_decode(env('TELEGRAM_SESSION_1'))` — and feed it to `TeleframeClient` the way the app does. Use the app's TELEGRAM_API_ID / TELEGRAM_API_HASH.
3. Print the parsed shape: dcId, authKey length (NOT the key), userId. Assert dcId is 1..5 and authKey length is 256 — those are the two invariants that, when wrong, silently produce an unauthenticated client.
4. Make ONE authenticated read-only live call (`users.getUsers` with `inputUserSelf`) and print the returned user id and `self` flag.
5. CLASSIFY THE OUTCOME HONESTLY. This is the most important requirement. Distinguish, and never conflate:
   - SUCCESS: an account came back with self=true.
   - SESSION_INVALID: a Telegram RPC error whose code is genuinely an auth-key rejection (e.g. AUTH_KEY_UNREGISTERED / 401). Only THIS may be reported as "session dead".
   - HARNESS_ERROR: anything else — TL encoding errors, missing class, unreadable .env, DNS/connect timeouts. This must NEVER be reported as "session dead". Print which exception class and message occurred and say explicitly that it says nothing about the session's validity.
   A script that reports "the session is dead" when its own harness is broken is the exact failure we are removing, so make that classification explicit and obvious in the output.
6. NEVER print, log, echo, or include the session value, the auth key, the api_hash, or any part of them. Only lengths and ids. If an exception message could contain credential material, scrub it. A grep-able secret in CI output is a leak.
7. Bounded: the script sets its own internal socket timeouts (look at how the package's transport takes a timeout) so it cannot hang forever. Print a clear message and exit non-zero if it exceeds them.
8. Exit codes must be distinct and documented in the file's docblock: 0 success, 2 session invalid, 3 harness error, 4 usage/config error. A caller must be able to tell the three apart from the exit code alone.

=== HARD CONSTRAINTS ===
- Every command YOU run must be bounded: `timeout -k 5 <secs> <cmd>`.
- Create the file with the repo's existing style: a substantial docblock explaining WHY (this repo's convention is that comments explain the reason a thing exists, not what it does), `declare(strict_types=1)`, and zero-regex discipline is relaxed for bin/ but prefer string functions anyway.
- Do NOT push or commit. Leave it in the working tree.
- Do NOT run `composer verify` or the full test suite (long-running, and CI's job).
- Do not modify `src/`. If you find a genuine bug there, describe it precisely with file:line and leave the code alone.

=== VERIFY BEFORE YOU CLAIM DONE ===
- `php -l bin/prove-real-account.php` clean.
- ACTUALLY RUN IT against /home/me/Documents/projects/teleframe-app/.env with a timeout, and paste the real output. Success or failure, report what really happened. Do NOT claim a result you did not observe.
- Run it a SECOND time to show the classification is stable and not a coin flip.
- `git status --short` showing exactly one new file.

=== RETURN FORMAT ===
1. The full source of the file you created (or the path + a summary if very long).
2. The real command you ran + its REAL output (both runs).
3. The exit code observed.
4. Your classification: is the real account reachable through the host app right now, yes or no — and what evidence supports that?
5. Any bug you found in src/ with file:line, described but NOT fixed.
6. What you deliberately did not do, and why.

Evidence before assertions. If the live call fails, say so plainly and classify it correctly.

I'll start by reading the conventions I must mirror.

Now the package side: client API, session parsing, and transport timeouts.
