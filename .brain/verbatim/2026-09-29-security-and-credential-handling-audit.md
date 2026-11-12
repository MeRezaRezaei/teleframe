You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: **SECURITY and CREDENTIAL HANDLING** across the WHOLE package. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents (vault/crypto, session lifecycle, HTTP input validation, dashboard controllers, SSRF/proxy paths, logging hygiene) in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

**FIRST STEP, MANDATORY:** run `git log --oneline -10` and read those commit messages in full — they list what was just fixed. Do NOT re-report any of it.

**ALREADY FIXED — do NOT re-report:** sessions encrypted at rest; revoked auth key is terminal and recorded as `revoked_at` with a `TelegramSessionRevoked` event; rate-limit sleeping is real and bounded; the notify AMQP path refuses stock guest/guest remotely and `auto` prefers a configured broker; the Mini App `tg.miniapp` middleware now enforces the `auth_date` replay window (it used to verify only the HMAC, so a captured `initData` URL was a permanent credential); the four Telegram event dispatchers now log a failing host listener instead of swallowing it silently; the dashboard route table was audited CLEAN (all 16 routes carry web+auth+tg.readonly, `tg.readonly` IS registered, all 5 `{id}` routes scope by owner_type/owner_id and 404 cross-tenant, null user fails closed to whereKey(0)).

**THEN AUDIT, in this priority order:**
- **SECRET LEAKS.** Any path where a session string, bot token, `access_hash`, `auth_key`, password, or encryption key reaches a log line, an EXCEPTION MESSAGE (often logged by a framework — a leak even when PSR-3 is filtered), a `var_dump`/`print_r`, a command's stdout, a debug/`--show-session` flag, an HTTP response, a `describe()`/`toArray()`/debug representation, or a test failure message. Grep for logging calls near secret-bearing variables. Quote the CODE LINE, never a value.
- **THE WEBHOOK FAILS OPEN.** `src/Laravel/Http/Controllers/TelegramWebhookController.php` returns 403 with `hash_equals` when a secret IS configured, and verifies BEFORE dispatching (both correct). But `teleframe.webhook_secret` defaults to null, so an unconfigured deployment accepts an UNAUTHENTICATED POST and dispatches it into the host's update pipeline — silently. Assess the blast radius precisely and say what the correct first-release behaviour is (refuse loudly vs. warn loudly), and where that decision belongs. ALSO check `Route::telegramWebhook` and any other webhook entry point for the same shape.
- **SSRF / OUTBOUND.** Anywhere a URL or host comes from user/config input and is dialled: the Centrifugo bridge (`HttpCentrifugoBridge`), the S3/media store gateway (`src/Laravel/Store/**`), proxy config in `StreamSocket`, webhook URLs, the RelayServer. Does anything validate scheme/host, or will it dial `file://`, `gopher://`, an internal IP, or a link-local metadata address (169.254.169.254)?
- **PATH TRAVERSAL.** The backup Restorer has traversal rejection and a symlink write-through guard — verify it holds, then find the SAME class elsewhere: the media store, the S3 gateway, the vault, temp-file handling, any `include`/`require` of a config path, the standalone-smoke/prove-host-install scripts.
- **MASS ASSIGNMENT** in `src/Laravel/Models/`. Any route that writes a model from unvalidated request input.
- **SESSION LIFECYCLE.** Is a session string ever logged, or compared with `==` instead of `hash_equals`? Cached unencrypted anywhere?
- A `catch (\Throwable)` swallowing a security-relevant error.
- A doc/AGENTS claim that a secret "is never logged" that the code contradicts — the DOC is the finding.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`read`. PROVE reachability by finding the actual call site, or prove the claim unreachable. Distinguish a REAL reachable leak from a theoretical one and SAY WHICH.

**HARD CONSTRAINTS (absolute):** **Never print a real secret value** — describe shape and location only; never read a `.env` value; quote the code line, not the value. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced) — never propose regex there; `src/Laravel/**` may use regex. Do NOT run the full suite, `composer verify`, or `php bin/scan-credentials.php`; never start a server, docker, or any background process; one focused test only, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question whose answer is discoverable in this repo — read and decide.

**REPORT (terse):** `CRITICAL` (a real, reachable secret leak, auth bypass, or trust-boundary crossing: `file:line`, exact mechanism, what an attacker/operator observes, minimal fix, whether REACHABLE or THEORETICAL) / `HIGH` / `MEDIUM` / `DEAD` / `FAKE-GREEN` / `NUGGETS` (three one-liners). Rank by blast radius × likelihood. No praise. **If you find nothing critical beyond the known webhook fail-open, say so plainly — a clean report is a valid result. Do not manufacture findings.**

I'll start with the mandatory first step.

Good. Now dispatching the L2 wave — 6 collision-free read-only slices (all read-only, disjoint file sets) in ONE message.

6 L2 slices dispatched in parallel. Collecting now (1–2 ids per call, re-armed until all terminal).

**Found a critical inversion in the webhook guard.** Verifying against the tests.
