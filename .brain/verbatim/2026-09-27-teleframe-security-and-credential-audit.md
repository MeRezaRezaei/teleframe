You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: **SECURITY and CREDENTIAL HANDLING** across the whole package. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents to audit sub-surfaces in parallel (vault/crypto, session lifecycle, HTTP input validation, the dashboard controllers, SSRF/proxy paths, logging hygiene) — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. This is a READ-ONLY audit. Other agents are editing the tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== CONTEXT: what this project has already fixed, so you do NOT re-report it ===
A long first-release pass just landed. Already fixed, so SKIP these: session strings now encrypted at rest in `telegram_accounts.session`; a revoked auth key is terminal, recorded as `revoked_at`, and refuses by name; `Random` rate-limit sleeping is real and bounded; the notify AMQP path refuses stock guest/guest against a remote broker; a credential guard script (`php bin/scan-credentials.php`) runs as step 1 of `composer verify` and scans the working tree AND full git history. IGNORE all of that.

=== YOUR AUDIT QUESTION ===
Across the whole package: **where can a secret leak, a trust boundary be crossed, or an attacker's input be trusted, in a first real deployment?**

Hunt specifically for, in rough priority order:
- **SECRET LEAKS.** Any path where a session string, bot token, `access_hash`, `auth_key`, password, or encryption key reaches a log line, an exception MESSAGE (which is often logged by a framework), a `var_dump`/`print_r`, a command's stdout, a `--show-session` style flag, an HTTP response, a `describe()`/`toArray()`/debug representation, or a test failure message. Grep for logging calls near secret-bearing variables. Note that an exception message is a leak even when the log is PSR-3 and filtered.
- **INPUT VALIDATION at the HTTP boundary.** The dashboard controllers under `src/Laravel/Http/Controllers/Dashboard/` — is every request validated? Is there mass-assignment of a model from request input? Is there an authorisation check on every mutating route, or do the routes rely on middleware that is registered but not applied? Check the route file itself and cross-reference the middleware actually applied.
- **SSRF / outbound.** Any place a URL or host comes from user/config input and is dialled: the Centrifugo bridge (`HttpCentrifugoBridge`), the S3/media store gateway (`src/Laravel/Store/**`), proxy configuration in `StreamSocket`, webhook URLs. Does anything validate scheme/host, or will it dial `file://`, `gopher://`, an internal IP, or a link-local metadata address?
- **PATH TRAVERSAL.** The backup Restorer already has traversal rejection and a symlink write-through guard — verify it actually holds, and look for the SAME class of bug in every other place a path is built from input: the media store, the S3 gateway, the vault, any temp-file handling, any `include`/`require` of a config path.
- **SESSION LIFECYCLE.** Is a session string ever logged, compared with `==` instead of `hash_equals`, or cached somewhere unencrypted? Is the in-memory `PasswordHasher`/comparison path constant-time where it matters?
- **WEBHOOK AUTH.** Is Telegram's webhook secret token verified on every webhook route, and verified BEFORE the payload is acted upon?
- **Mass assignment / unvalidated config** in models under `src/Laravel/Models/`.
- A `catch (\Throwable)` that swallows a security-relevant error.
- An `AGENTS.md`/docs claim that a secret "is never logged" that the code contradicts — report the doc as the finding.

=== METHOD ===
Prefer `graphify query "<question>"` from the repo root for a scoped subgraph, then confirm with `grep`/`read`. For every finding, PROVE reachability by finding the actual call site, or prove the claim is unreachable. Distinguish a REAL reachable leak from a theoretical one — say which it is.

=== HARD CONSTRAINTS (absolute, inherited) ===
- **You must NEVER print a real secret value in your report.** Describe the shape and the location only. Never read a `.env` value. If you find a leak, quote the CODE LINE, not a value.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED there and phpstan enforces it. Never propose regex in those trees. `src/Laravel/**` may use regex.
- Do NOT run the full test suite or `composer verify`, and do NOT run `php bin/scan-credentials.php` (it is slow and the orchestrator runs it). Never start a server, docker, or any background process. If you need a single focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse, structured) ===
- `CRITICAL`: a real, reachable secret leak, auth bypass, or trust-boundary crossing. Each: `file:line`, the exact mechanism, what an attacker or an operator would observe, the minimal concrete fix, and whether it is REACHABLE or THEORETICAL.
- `HIGH`: needs fixing before an internet-facing deploy.
- `MEDIUM`.
- `DEAD` / `FAKE-GREEN`.
- `NUGGETS`: three one-line notes worth keeping.
Rank by blast radius × likelihood. No praise, no file-tree summary. **If you find nothing critical, say so plainly — do not manufacture findings. A clean security report is a valid and valuable result.**

I'll start with the graph and a broad sweep.

graphify isn't installed; proceeding with grep/read. Let me map the surface before splitting.

Good map. Now fanning out to 6 parallel L2 auditors, one per sub-surface.

Six L2 auditors running in parallel. Waiting.

Path-traversal auditor died (canceled, no result). Re-dispatching that slice at full width.

Two more died. Re-dispatching both slices.

Six live again. Waiting.
