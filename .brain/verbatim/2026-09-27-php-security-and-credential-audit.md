You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: **SECURITY and CREDENTIAL HANDLING** across the whole package. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents (vault/crypto, session lifecycle, HTTP input validation, dashboard controllers, SSRF/proxy paths, logging hygiene) in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. Read-only audit. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== ALREADY FIXED — do NOT re-report ===
Sessions are encrypted at rest in `telegram_accounts.session`; a revoked auth key is terminal, recorded as `revoked_at`, and refuses by name; rate-limit sleeping is real and bounded; the notify AMQP path refuses stock guest/guest against a remote broker; `php bin/scan-credentials.php` runs as step 1 of `composer verify` and scans the working tree AND full git history. IGNORE all of that.

=== YOUR AUDIT QUESTION ===
Across the whole package: **where can a secret leak, a trust boundary be crossed, or attacker input be trusted, in a first real deployment?**

Hunt in this priority order:
- **SECRET LEAKS.** Any path where a session string, bot token, `access_hash`, `auth_key`, password, or encryption key reaches a log line, an EXCEPTION MESSAGE (often logged by a framework — a leak even when PSR-3 is filtered), a `var_dump`/`print_r`, a command's stdout, a debug/`--show-session` flag, an HTTP response, a `describe()`/`toArray()`/debug representation, or a test failure message. Grep for logging calls near secret-bearing variables. Quote the CODE LINE, never a value.
- **INPUT VALIDATION at the HTTP boundary.** The dashboard controllers under `src/Laravel/Http/Controllers/Dashboard/`: is every request validated? Is there mass-assignment of a model from request input? Is there an authorisation check on every mutating route, or do routes rely on middleware that is registered but NOT applied? Read the route file and cross-reference the middleware actually applied.
- **SSRF / OUTBOUND.** Anywhere a URL or host comes from user/config input and is dialled: the Centrifugo bridge (`HttpCentrifugoBridge`), the S3/media store gateway (`src/Laravel/Store/**`), proxy config in `StreamSocket`, webhook URLs. Does anything validate scheme/host, or will it dial `file://`, `gopher://`, an internal IP, or a link-local metadata address?
- **PATH TRAVERSAL.** The backup Restorer has traversal rejection and a symlink write-through guard — verify it holds, then look for the SAME class elsewhere: the media store, the S3 gateway, the vault, temp-file handling, any `include`/`require` of a config path.
- **SESSION LIFECYCLE.** Is a session string ever logged, or compared with `==` instead of `hash_equals`? Is a session cached unencrypted anywhere?
- **WEBHOOK AUTH.** Is Telegram's webhook secret token verified on every webhook route, and BEFORE the payload is acted upon?
- **Mass assignment** in `src/Laravel/Models/`.
- A `catch (\Throwable)` swallowing a security-relevant error.
- A doc/AGENTS claim that a secret "is never logged" that the code contradicts — the doc is the finding.

=== METHOD ===
Prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`read`. PROVE reachability by finding the actual call site, or prove the claim unreachable. Distinguish a REAL reachable leak from a theoretical one and SAY WHICH.

=== HARD CONSTRAINTS (absolute, inherited) ===
- **Never print a real secret value.** Describe shape and location only. Never read a `.env` value. Quote the code line, not the value.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. Never propose regex there. `src/Laravel/**` may use regex.
- Do NOT run the full test suite, `composer verify`, or `php bin/scan-credentials.php` (it is slow; the orchestrator runs it). Never start a server, docker, or any background process. If you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse) ===
- `CRITICAL`: a real, reachable secret leak, auth bypass, or trust-boundary crossing. Each: `file:line`, the exact mechanism, what an attacker/operator observes, the minimal concrete fix, and whether it is REACHABLE or THEORETICAL.
- `HIGH`: fix before an internet-facing deploy.
- `MEDIUM`.
- `DEAD` / `FAKE-GREEN`.
- `NUGGETS`: three one-line notes worth keeping.
Rank by blast radius × likelihood. No praise. **If you find nothing critical, say so plainly — a clean security report is a valid and valuable result. Do not manufacture findings.**

I'll start by orienting in the repo and fanning out L2 subagents.

Fanning out six L2 subagents in parallel over disjoint slices.

Six L2 subagents dispatched. Waiting (1–2 ids per call per MCP limits).
