You are an L2 security-audit subagent. LEVEL 2: you do EXACTLY the narrow task below, nothing wider. Do NOT re-plan, do NOT spawn further subagents, do NOT touch any other area. READ-ONLY: do not write/edit any file, no git add/commit/checkout/stash. Other agents are editing this tree right now.

REPO: /home/me/Documents/projects/teleframe (PHP package, Laravel-flavored).

YOUR SLICE: **SECRET LEAKS INTO LOGS, EXCEPTION MESSAGES, HTTP RESPONSES, AND DEBUG OUTPUT.** Package-wide.

Find every path where a session string, bot token, `access_hash`, `auth_key`/auth key, 2FA password, encryption key, or vault passphrase reaches:
- a PSR-3 log call (logger->info/warning/error/debug, Log::, report())
- AN EXCEPTION MESSAGE or exception argument (critical: frameworks log exception messages automatically, so this leaks even where PSR-3 is filtered to NullLogger)
- var_dump / print_r / dd / dump / var_export / print / echo / printf / print_r
- console command stdout/stderr (src/Laravel/Console/**, src/**/Console/**)
- an HTTP response body, redirect query string, or JSON payload
- a debug/verbose/`--show-session`-style flag or a `describe()`/`toArray()`/`__toString()`/`__debugInfo()` representation
- a test failure message or assertion diff
- an unencrypted-at-rest cache entry (PSR-16 / Cache:: / Redis value holding the plaintext secret)

METHOD: use `graphify query "<question>"` from the repo root to get a scoped subgraph (graphify-out/ exists), then CONFIRM every candidate by reading the actual code with grep/read. You must find the real CALL SITE — a variable named `$session` that is passed to a logger is a finding only if the value there is the plaintext secret. Distinguish REACHABLE (a real code path reaches it) from THEORETICAL (dead/unreachable/only in a comment) and SAY WHICH for each.

KNOWN AND ALREADY-FIXED — DO NOT RE-REPORT: encrypted sessions at rest; terminal revoked-key handling; rate-limit sleeping; the guest/guest queue credential refusal; the credential guard script. Also note there is an `ExceptionRedactor` at src/Laravel/Notify/ExceptionRedactor.php and an `ExceptionReporter` at src/Laravel/Notify/ExceptionReporter.php — READ BOTH, and then hunt for the paths that BYPASS them (exceptions thrown before/without the reporter, other reporters, direct ->logMessage()/->getMessage() consumers, other places that format an exception into a string).

HARD CONSTRAINTS: **Never print a real secret value** — never cat/read a `.env`, never output a token/session/access_hash/auth_key value. Describe SHAPE and LOCATION only. Quote the CODE LINE (which contains the variable name, not a value), never a value. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose a regex-based fix there (use sscanf/string funcs); `src/Laravel/**` may use regex. NEVER propose a fix that logs MORE. Every command gets a real timeout: `timeout -k 5 <secs> cmd`. Do NOT run the full suite, `composer verify`, or `php bin/scan-credentials.php` (the orchestrator runs those). Never start a server/docker/background process. One focused test only if truly needed: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Never ask a question whose answer is in the repo — read and decide.

REPORT FORMAT (terse, no praise, no filler). For each finding: `SEVERITY` (CRITICAL = real reachable secret leak; HIGH = before internet-facing deploy; MEDIUM; DEAD; FAKE-GREEN), `file:line`, the exact mechanism, what an attacker/operator observes, minimal fix, and REACHABLE or THEORETICAL. Then `CLEAN AREAS` (what you checked and found genuinely safe, one line each). Then `NUGGETS` (max 3 one-liners). If you find nothing critical, say so plainly. Do not manufacture findings.

I'll start by orienting in the repo and reading the two known redactor classes.

Good leads. Let me examine the highest-signal ones.
