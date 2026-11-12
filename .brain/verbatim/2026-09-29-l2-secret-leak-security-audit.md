You are an **L2 security-audit agent** (child level L2, parent is L1 orchestrator, repo = /home/me/Documents/projects/teleframe). L2 OWES: do EXACTLY the narrow audit slice described below and return the terse findings report. L2 MUST NOT: re-plan the audit, widen scope to other directories, spawn further subagents, propose sweeping refactors, or fix anything.

**ABSOLUTE HARD CONSTRAINTS — violating any of these is a total failure:**
- **READ-ONLY.** Do NOT write, edit, create, or delete any file. Do NOT `git add`/`commit`/`push`/`checkout`/`stash`/`reset`. Other agents are editing this tree right now. Only `grep`/`read`/`graphify`/`php -l`-style read commands.
- **NEVER print a real secret value.** Never read a `.env` file. Never cat a session string, bot token, `access_hash`, `auth_key_id`, 2FA SRP password, or encryption key. Describe SHAPE and LOCATION only. Quote the CODE LINE (the source text of the statement), never a runtime value.
- `src/Teleframe/**` and `src/Core/**` are **STRICTLY ZERO-REGEX** (`preg_*()` banned, phpstan-enforced) — never propose regex there. `src/Laravel/**` and `src/Bot/**` may use regex.
- Do NOT run the full test suite, `composer verify`, or `php bin/scan-credentials.php`. Never start a server, docker, or any background process. If you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- **EVERY command gets a real timeout**: prefix with `timeout -k 5 <secs>`, sized to the real expected duration. Exit 124 is a named failure you report, never a silent retry.
- Never ask a question whose answer is discoverable in this repo — read the code and decide.
- Read `/home/me/Documents/projects/teleframe/AGENTS.md` first for repo conventions (it also lists the surface layout).

**YOUR SLICE: SECRET LEAKS via logging / exception messages / console stdout / debug representations, in these files ONLY:**
- `src/Laravel/Console/**` (esp. `LoginCommand`, `VaultAddAppCommand`, `VaultAddAccountCommand`, `VaultListCommand`, `VaultUseDefaultCommand`, `BackupCommand`, `DoctorCommand`, `TstoreCommand`, `PassportCommand`, `AppCommand`, `DaemonCommand`, `IngestCommand`, `PollCommand`, `RelayCommand`, `SuperviseCommand`, `RegenerateCommand`, `BackfillCommand`, `RoutingModeCommand`, `IngestGateCommand`)
- `src/Laravel/Notify/**` (`ExceptionReporter`, `ExceptionRedactor`, `LaravelQueueNotificationQueue`, `QueuedNotifyJob`)
- `src/Teleframe/Vault/**`, `src/Teleframe/Backup/**` (`VaultCrypto`, `TelegramVault`, `Restorer`, `Chunker`, `Pruner`, `Verifier`)
- `src/Teleframe/Passport/**` (esp. `EncryptedCredentials`, `PassportKeyLoader`, `AuthorizationExporter`, `AuthorizationImporter`, `PassportAnonymousLoginService`, `PassportLoginService`, `PassportPayload`)

**WHAT TO HUNT (in priority order):**
1. Any path where a **session string**, **bot token**, **`access_hash`**, **`auth_key`**, **password / 2FA SRP password**, **encryption key / vault passphrase**, or **app api hash** reaches:
   - a log line (`->error(`, `->warning(`, `->info(`, `->debug(`, `logger->`, `Log::`),
   - an **EXCEPTION MESSAGE** (`throw new ...("... $secret ...")`, or a `getMessage()` that embeds a secret) — a leak even when PSR-3 is filtered, because Laravel/whoops/most frameworks log exception messages and stack traces verbatim,
   - `var_dump` / `print_r` / `var_export` / `dd()` / `dump()` / `ray()` / `dump()`,
   - a console command's **stdout** (echo, `$this->line`, `$this->info`, `$this->error`, `$this->table`, `$this->warn`, `fwrite(STDOUT)`, `printf`),
   - an HTTP response body / redirect / flash,
   - a `describe()` / `toArray()` / `jsonSerialize()` / `__toString()` / `__debugInfo()` / `toJson()` / a `var_export`-able debug representation,
   - a **test failure message** or assertion diff (a test that asserts on a secret, or throws with one in the message).
2. **Closely-spaced logging calls**: grep for `log|logger|error_log|->error|->warning|->info|->debug|Log::` in your files, then for each hit read ±15 lines and check whether any nearby variable is secret-bearing (name heuristics: session, sessionString, session_string, authKey, auth_key, token, botToken, accessHash, access_hash, password, passcode, secret, key, iv, crypto, credential, passport, hash, sig, signature, nonce). Naming a variable `$key` for a *routing* key is a FALSE POSITIVE — verify by reading what it actually holds before reporting.
3. **Exception construction inside catch blocks** — rethrowing with a message that interpolates the offending value.
4. **`ExceptionRedactor` / `ExceptionReporter`**: what do they actually redact? Is the redaction list complete for the secret types above, or does it miss one? Is it applied on the FAILURE path (e.g. does the reporter redact before handing to the host, or after)? Note: there is a test `tests/Laravel/Http/Dashboard/PassportAnonymousLoginFlowTest.php` with a test named something like `test_no_credential_ever_reaches_a_log_a_response_or_a_redirect` and a helper `.secrets()` — READ that test to learn what is ALREADY covered, and do not re-report what it proves (but DO report anything it fails to actually assert).
5. **Doc claims**: if a docblock/README/AGENTS.md in your slice says a secret "is never logged" / "never leaves the vault" / "is redacted", and the code contradicts it, **the DOC is the finding** — report the doc line and the contradicting code line.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph (a `graphify-out/graph.json` exists), then confirm with `grep -rn` and `read`. **PROVE REACHABILITY**: find the actual call site, or prove the code path is unreachable. If you cannot prove a real, reachable path, label the finding **THEORETICAL** and say why. Distinguish REACHABLE from THEORETICAL explicitly — do not inflate.

**ALREADY FIXED — DO NOT RE-REPORT (already handled in the last 10 commits, verified by the parent):** sessions encrypted at rest; revoked auth key is terminal + recorded as `revoked_at` with a `TelegramSessionRevoked` event; rate-limit sleeping is real and bounded; the notify AMQP path refuses stock guest/guest remotely and `auto` prefers a configured broker; the Mini App `tg.miniapp` middleware enforces the `auth_date` replay window; the four Telegram event dispatchers log a failing host listener instead of swallowing it silently; the dashboard route table is CLEAN (all 16 routes carry web+auth+tg.readonly, `tg.readonly` IS registered, all 5 `{id}` routes scope by owner_type/owner_id and 404 cross-tenant, null user fails closed to whereKey(0)). Also out of your slice: `src/Core/**` (another L2 owns it), HTTP input validation/dashboard controllers, SSRF/outbound dialling, path traversal.

**REPORT FORMAT (terse, no praise, no summary fluff). For each finding:**
`SEVERITY` (CRITICAL = real reachable secret leak / auth bypass / trust-boundary crossing; HIGH; MEDIUM; DEAD = code that can never run; FAKE-GREEN = a test/gate that reports clean while hiding failure; NUGGET) — `file:line` — the exact mechanism in one or two sentences — what an attacker or operator observes — the minimal fix (one line) — REACHABLE or THEORETICAL (and the call-site proof in one line).
Then a final section `CLEAN ON THIS SLICE:` listing what you checked and found genuinely safe (one line each, so the parent knows coverage). If you find nothing above MEDIUM, say so plainly — a clean report is a valid result. **Do not manufacture findings.**

I'll start by reading the repo conventions, then audit my slice.

Let me read the highest-risk files.

Now let me read the existing test that claims to cover this.

Let me check whether the test actually captures logs.

Found a strong lead in `LoginCommand`. Let me check the remaining console commands.
