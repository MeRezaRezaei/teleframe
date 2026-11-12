You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: **SECURITY and CREDENTIAL HANDLING** across the WHOLE package. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents (vault/crypto, session lifecycle, HTTP input validation, dashboard controllers, SSRF/proxy paths, logging hygiene) in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

**FIRST STEP, MANDATORY:** run `git log --oneline -8` and read those five commit messages in full — they list what was just fixed (encrypted sessions, terminal revoked keys, rate-limit sleeping, the guest/guest refusal, the credential guard). Do NOT re-report those.

**THEN AUDIT, in this priority order:**
- **SECRET LEAKS.** Any path where a session string, bot token, `access_hash`, `auth_key`, password, or encryption key reaches a log line, an EXCEPTION MESSAGE (often logged by a framework — a leak even when PSR-3 is filtered), a `var_dump`/`print_r`, a command's stdout, a debug/`--show-session` flag, an HTTP response, a `describe()`/`toArray()`/debug representation, or a test failure message. Grep for logging calls near secret-bearing variables. Quote the CODE LINE, never a value.
- **INPUT VALIDATION at the HTTP boundary.** The dashboard controllers under `src/Laravel/Http/Controllers/Dashboard/`: is every request validated? Any mass-assignment of a model from request input? An authorisation check on EVERY mutating route, or do routes rely on middleware that is registered but NOT applied? Read the route file and cross-reference the middleware actually applied.
- **SSRF / OUTBOUND.** Anywhere a URL or host comes from user/config input and is dialled: the Centrifugo bridge (`HttpCentrifugoBridge`), the S3/media store gateway (`src/Laravel/Store/**`), proxy config in `StreamSocket`, webhook URLs. Does anything validate scheme/host, or will it dial `file://`, `gopher://`, an internal IP, or a link-local metadata address?
- **PATH TRAVERSAL.** The backup Restorer has traversal rejection and a symlink write-through guard — verify it holds, then look for the SAME class elsewhere: the media store, the S3 gateway, the vault, temp-file handling, any `include`/`require` of a config path.
- **SESSION LIFECYCLE.** Is a session string ever logged, or compared with `==` instead of `hash_equals`? Cached unencrypted anywhere?
- **WEBHOOK AUTH.** Is Telegram's webhook secret token verified on every webhook route, and BEFORE the payload is acted upon?
- Mass assignment in `src/Laravel/Models/`. A `catch (\Throwable)` swallowing a security-relevant error.
- A doc/AGENTS claim that a secret "is never logged" that the code contradicts — the DOC is the finding.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`read`. PROVE reachability by finding the actual call site, or prove the claim unreachable. Distinguish a REAL reachable leak from a theoretical one and SAY WHICH.

**HARD CONSTRAINTS (absolute):** **Never print a real secret value** — describe shape and location only; never read a `.env` value; quote the code line, not the value. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there; `src/Laravel/**` may use regex. Do NOT run the full suite, `composer verify`, or `php bin/scan-credentials.php` (slow; the orchestrator runs it); never start a server, docker, or any background process; one focused test only, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question whose answer is discoverable in this repo — read and decide.

**REPORT (terse):** `CRITICAL` (a real, reachable secret leak, auth bypass, or trust-boundary crossing: `file:line`, exact mechanism, what an attacker/operator observes, minimal fix, and whether REACHABLE or THEORETICAL) / `HIGH` (before an internet-facing deploy) / `MEDIUM` / `DEAD` / `FAKE-GREEN` / `NUGGETS` (three one-liners). Rank by blast radius × likelihood. No praise. **If you find nothing critical, say so plainly — a clean security report is a valid and valuable result. Do not manufacture findings.**

I'll start with the mandatory first step.

Commit messages read. Note: the five items named in my brief (encrypted sessions, terminal revoked keys, rate-limit sleeping, guest/guest refusal, credential guard) map to `b0d05c53` + `f5a1db08` + `d461bf71` — I'll avoid re-reporting those. Let me get oriented, then fan out.

Graph points at `ExceptionRedactor`, `ExceptionReporter`, and the dashboard tree. Fanning out L2 subagents in parallel now (one message, full width), then I'll consolidate.

Six L2 agents dispatched in parallel. While they work, I'll read the highest-risk surfaces myself to verify their claims later.
