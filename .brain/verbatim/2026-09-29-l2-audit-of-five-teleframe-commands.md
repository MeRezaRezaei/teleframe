You are a LEVEL 2 (L2) read-only audit subagent. L2 OWES: exactly the narrow audit described below, returning a findings list. L2 MUST NOT: re-plan, widen scope, edit any file, apply fixes, run the full test suite, spawn further subagents, or touch files outside the ones named.

REPO: /home/me/Documents/projects/teleframe (PHP/Laravel package "teleframe"). READ-ONLY AUDIT. You produce a report; you change nothing.

YOUR SLICE — 5 console commands:
  1. src/Teleframe/Notify/NotifyCommand.php   (teleframe:notify)  <-- NOTE the real location: src/Teleframe/Notify/, NOT src/Laravel/Console/
  2. src/Laravel/Console/VaultAddAccountCommand.php  (teleframe:vault-add-account)
  3. src/Laravel/Console/VaultAddAppCommand.php      (teleframe:vault-add-app)
  4. src/Laravel/Console/VaultListCommand.php        (teleframe:vault-list)
  5. src/Laravel/Console/VaultUseDefaultCommand.php  (teleframe:vault-use-default)

ALREADY-FIXED — do NOT report these as findings:
  - host-install recognition of notify and routing commands
  - anything about the `teleframe.backup.scheduled` opt-in config
  - vault work already delivered (only report a vault issue you can prove still exists in the current code)

WHAT COUNTS AS A FINDING (in priority order):
  1. "REPORTS SUCCESS BUT DID NOTHING" — exits 0 and prints a success-sounding line while performing no work, silently no-oping, or swallowing the failure that made it a no-op. (Especially: an "added"/"updated"/"saved" message when nothing was written; a lookup that returns empty and is treated as success.)
  2. REGISTRATION DRIFT — a `$signature` in your slice not registered by any provider `$this->commands([...])` list, or a registered name with no matching signature. (Report raw facts only; another slice does the full bidirectional table.)
  3. WRONG EXIT CODES — inverted success/failure codes, or a caught exception still exiting 0.
  4. IDEMPOTENCE — a second identical run breaks, duplicates, or corrupts state (e.g. re-adding the same account/app silently creates a duplicate or overwrites a good secret).
  5. BLOCKING — an unbounded sleep/poll loop, a synchronous network call, or a stream read that can hang with no timeout and no signal handling.
  6. MISLEADING OUTPUT — output that does not match what happened: "connected" on a failed dial, wrong counts, a table that silently truncates, a list that hides a failed row behind a success summary.
  7. TIME BOMBS — `now()`/`today()`/`Carbon::now()`/date math compared against a hardcoded date, or a branch that only works inside a time window.
  8. SIGNAL HANDLING — SIGINT/SIGTERM ignored so Ctrl-C leaves locks, temp files, or half-written state.
  9. FAKE-GREEN TESTS — a test asserting a command "works" without exercising the path it claims to cover.

SPECIAL ANGLE FOR THIS SLICE: these commands touch the credential vault. Also flag, if and only if provable from the code: a secret printed or logged in plaintext, a secret written to a world-readable file, a secret echoed by a "list" command, or a vault write that is not atomic (partial write on failure).

METHOD (follow this order):
  1. From /home/me/Documents/projects/teleframe run a focused knowledge-graph query per command, e.g.
     `timeout -k 5 60 graphify query "how is the teleframe:notify command registered, wired and tested?"`
     Uses graphify-out/graph.json, read-only. If graphify is unavailable or returns nothing, say so and fall back to grep/read — do not stall.
  2. Read each command file fully. Then grep for its registration across src/ (providers use `$this->commands([...])`).
  3. Locate and read the corresponding tests (tests/ mirrors src by coverage area, flat under tests/).
  4. Prefer a real `grep -n` proof over recollection. Never invent a line number.

CONSTRAINTS:
  - EVERY shell command must be wrapped in a real timeout: `timeout -k 5 <seconds> <cmd>`, sized to the real expected duration. Exit 124 is a reportable named failure, not something to retry silently.
  - Do NOT read `.env` or any file that may contain session strings/credentials. Never echo, print, or quote a real credential value; if a line is credential-shaped, redact the VALUE and keep the line number and the code around it.
  - Do NOT run the console commands themselves, no servers, no Docker, no background processes.
  - Do NOT run the full test suite or `composer verify`. Only if a single test file is clearly relevant: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
  - Do NOT use git write commands (no add/commit/push/checkout/stash). Other agents are actively editing `AGENTS.md`, `docs/verbatim-goals.md`, and `tests/Bot/BotClientEmptyBodyTest.php` — do not touch those three files.
  - `src/Teleframe/**` and `src/Core/**` are strictly ZERO-REGEX (`preg_*` is banned).

OUTPUT FORMAT — return exactly this, terse, no praise, no narrative:
For each finding:
  SEVERITY: CRITICAL | HIGH | MEDIUM | LOW
  FILE:LINE: <path>:<line>
  CATEGORY: <one of the 9 categories, or "SECRET HANDLING">
  EVIDENCE: <exact quoted line(s), verbatim, with line numbers; redact any credential VALUE>
  TRIGGER: <the exact condition/args/state that makes it fire>
  SEEN: <what the operator actually observes — literal output/exit code>
  IMPACT: <one line>
  MINIMAL FIX: <one line>

Then:
  NOT-FINDINGS: <candidates you checked that are actually correct, one clause each>
  RAN: <every command you ran, one per line, with its timeout>

If you find nothing, say "NO FINDINGS" for that command rather than inventing something. An empty finding list is a valid, useful answer.

I'll start with graphify queries and reading the files.

Audit complete. Findings below.

---

**SEVERITY: HIGH**
**FILE:LINE:** `src/Teleframe/Notify/NotifyCommand.php:169-170`
**CATEGORY:** REPORTS SUCCESS BUT DID NOTHING
**EVIDENCE:**
```
169:            $watchdog->register($register, $every);
170:            $this->info("Registered watchdog topic \"{$register}\" (expect a heartbeat every {$every}s — no-show lands on {$register}.missing).");
```
`NoShowWatchdog::register()` (`src/Teleframe/Notify/NoShowWatchdog.php:97-100`) writes only to the in-memory `$this->registrations` array — no cache write, no durable row. The in-code comment at `NotifyCommand.php:166-168` states this is "deliberately per-process".
**TRIGGER:** `php artisan teleframe:notify watch --register=backup --every=3600` (any `--register`), then the process exits.
**SEEN:** Exit 0. stdout: `Registered watchdog topic "backup" (expect a heartbeat every 3600s — no-show lands on backup.missing).` followed by a status table listing `backup` as a live registration. The next `teleframe:notify watch --check` (or `--install`) in any other process reports `No watchdog registrations.`
**IMPACT:** The operator believes the no-show watchdog is armed; it is structurally never armed, so a silent backup outage can never alert. The status table printed in the same run makes the phantom registration look real.
**MINIMAL FIX:** Either persist the registration through the same `WatchState` PSR-16 seam `touch()` uses, or make `--register` print that it is process-local and non-durable (and exit non-zero or require `--install` to persist).

---

**SEVERITY: MEDIUM**
**FILE:LINE:** `src/Teleframe/Notify/NotifyCommand.php:282-283`
**CATEGORY:** REPORTS SUCCESS BUT DID NOTHING
**EVIDENCE:**
```
280:        $cache = $app->bound(CacheInterface::class) ? $app->make(CacheInterface::class) : null;
281:        if (! $cache instanceof CacheInterface) {
282:            $cache = new InMemoryCache;
283:        }
```
Used by `touch()` (`NotifyCommand.php:175-176`), which prints `Recorded heartbeat for "backup" (last-seen = now).` and then reads the same throwaway instance back in `watchStatus()` (`:317`).
**TRIGGER:** `teleframe:notify watch --touch=backup` on a host where no `Psr\SimpleCache\CacheInterface` is bound to the container.
**SEEN:** Exit 0, `Recorded heartbeat for "backup" (last-seen = now).` and a status row with a concrete `last_seen` timestamp and `status=ok`. The timestamp is gone when the process exits.
**IMPACT:** A durable-heartbeat confirmation for a heartbeat that was written to process memory and discarded; a real no-show is masked by a self-confirming read-back.
**MINIMAL FIX:** When falling back to `InMemoryCache`, warn that heartbeats will not survive the process (or refuse `--touch` with a non-zero exit).

---

**SEVERITY: MEDIUM**
**FILE:LINE:** `src/Teleframe/Notify/NotifyCommand.php:217-221`
**CATEGORY:** REPORTS SUCCESS BUT DID NOTHING
**EVIDENCE:**
```
216:        $registrations = $this->watchdog()->registrations();
217:        if ($registrations === []) {
218:            $this->warn('No watchdog registrations — nothing to install. Register first: teleframe:notify watch --register=backup --every=3600.');
219:
220:            return self::SUCCESS;
221:        }
```
**TRIGGER:** `teleframe:notify schedules --install` with no derived registration source (no store-backup provider / `teleframe.store.backup.schedule.*` off) — the common case, and the only reachable case given the `--register` finding above.
**SEEN:** Exit 0, one warning line, no schedule table.
**IMPACT:** An install that installed nothing reports success; combined with the ephemeral `--register`, there is no way from the CLI to arm a recurring watchdog, and nothing signals that.
**MINIMAL FIX:** Return `self::FAILURE` when there is nothing to install, and point at the durable path (`--install` after a persistent registration) rather than the ephemeral `--register`.

---

**SEVERITY: HIGH**
**FILE:LINE:** `src/Core/Support/EnvFile.php:52` (via `src/Laravel/Console/VaultUseDefaultCommand.php:36,53`)
**CATEGORY:** REPORTS SUCCESS BUT DID NOTHING
**EVIDENCE:**
```
src/Core/Support/EnvFile.php
52:        file_put_contents($path, implode("\n", $lines)."\n");
```
Return value discarded; the method is `void`. Caller:
```
src/Laravel/Console/VaultUseDefaultCommand.php
35:            EnvFile::upsert(base_path('.env'), 'TELEFRAME_DEFAULT_ACCOUNT_ID', $idOrLabel);
36:            $this->components->info("Default vault account is now user_id {$idOrLabel} (saved to .env).");
```
and identically at `:52-53` for the label path.
**TRIGGER:** `php artisan teleframe:vault-use-default <idOrLabel>` where `.env` is absent-from-writable-path, read-only (the normal read-only-container deploy), or the process lacks write permission on the directory.
**SEEN:** Exit 0 with `Default vault account is now user_id 12345 (saved to .env).` Nothing is written; `TELEFRAME_DEFAULT_ACCOUNT_ID` is unchanged. (A PHP warning is emitted, which the command neither checks nor reports.)
**IMPACT:** The command tells the operator the default account was repointed when it was not, so traffic keeps resolving to the previous account.
**MINIMAL FIX:** Have `EnvFile::upsert` return `bool` (check `file_put_contents` and `file_exists` after), and have the command `return self::FAILURE` with the path named on false.

---

**SEVERITY: MEDIUM**
**FILE:LINE:** `src/Core/Support/EnvFile.php:52`
**CATEGORY:** SECRET HANDLING
**EVIDENCE:**
```
52:        file_put_contents($path, implode("\n", $lines)."\n");
```
No `LOCK_EX`, no write-to-temp + `rename()`, no backup. `file_put_contents` truncates in place.
**TRIGGER:** Any `teleframe:vault-use-default` run interrupted between the truncate and the final write (SIGINT, OOM, ENOSPC) — or a concurrent reader.
**SEEN:** A truncated / half-written `.env`. Every key after the truncation point is silently gone, including any session-string values, and no error is reported.
**IMPACT:** A partial write to the credential file loses unrelated `.env` keys with no diagnostic.
**MINIMAL FIX:** Write to `{$path}.tmp` in the same directory, then `rename()` over the original (atomic on POSIX), and set `0600` on the temp before the rename.

---

**SEVERITY: HIGH**
**FILE:LINE:** `src/Laravel/Console/VaultAddAccountCommand.php:72-86`
**CATEGORY:** IDEMPOTENCE
**EVIDENCE:**
```
72:        $telegramId = (string) ($this->option('telegram-id') ?: '');
73:        $telegramIdValue = ($telegramId !== '' && ctype_digit($telegramId) && (int) $telegramId > 0)
74:            ? (int) $telegramId
75:            : null;
76:
77:        TelegramAccount::query()->updateOrCreate(
78:            ['label' => $label],
79:            [
80:                'user_id' => $telegramIdValue,
```
followed unconditionally by
```
88:        $this->components->info("Account '{$label}' ({$type}) stored in the vault (encrypted).");
```
**TRIGGER:** A logged-in `user` account (its `user_id` set by `finalizeLogin`), then any re-run of `teleframe:vault-add-account <same-label> --app=<app>` to change `--dc` or the type, without repeating `--telegram-id`.
**SEEN:** Exit 0, `Account 'main' (user) stored in the vault (encrypted).` — and `user_id` is now `NULL`. `teleframe:vault-list` shows `Telegram ID: —`. `Vault::defaultAccount()` (`src/Teleframe/Vault/Vault.php:41-49`) can no longer resolve the id, so a `.env` pointing at that `TELEFRAME_DEFAULT_ACCOUNT_ID` stops resolving.
**IMPACT:** Re-running an "add" command silently destroys the account's canonical identity, breaking default-account resolution, with a success message.
**MINIMAL FIX:** Only include `user_id` (and `bot_token`) in the update array when the corresponding option was actually supplied; omit the key otherwise so the existing value is preserved.

---

**SEVERITY: MEDIUM**
**FILE:LINE:** `src/Laravel/Console/VaultAddAppCommand.php:45-55`
**CATEGORY:** REPORTS SUCCESS BUT DID NOTHING
**EVIDENCE:**
```
45:        $apiHash = (string) ($this->option('api-hash') ?: text(
46:            'Telegram API Hash',
47:            placeholder: 'from https://my.telegram.org',
48:            validate: static fn (string $v): ?string => strlen($v) >= 30 ? null : 'API Hash looks too short.',
49:        ));
50:
51:        if ($apiId <= 0 || $apiHash === '') {
52:            $this->components->error('API ID and API Hash are required.');
```
The `>= 30` validation is attached only to the interactive `text()` prompt; the `--api-hash=` option path bypasses it, and the post-check at `:51` tests only emptiness.
**TRIGGER:** `php artisan teleframe:vault-add-app mylabel --api-id=12345 --api-hash=x` (any short or garbage value passed as the option).
**SEEN:** Exit 0, `App 'mylabel' stored in the vault (encrypted).` The invalid `api_hash` is written and encrypted; the failure surfaces only later as an MTProto auth failure.
**IMPACT:** A non-interactive (CI/scripted) caller can poison the vault with an unusable api_hash and is told it stored correctly.
**MINIMAL FIX:** Move the length/format check out of the `text()` closure into a shared validation applied to the resolved value at `:51`.

---

**NOT-FINDINGS:**
- **REGISTRATION DRIFT:** all five are registered — `NotifyCommand` at `src/Laravel/NotifyServiceProvider.php:328`; the four vault commands at `src/Laravel/Providers/TeleframeServiceProvider.php:835-838`. Signatures match; no orphans either way.
- **Secret echoed by a list command:** `VaultListCommand` selects an explicit allow-list (`['label','type','user_id','app_id','dc_id']`, `src/Laravel/Console/VaultListCommand.php:39,55`) — no `session`, no `bot_token`, no `api_hash`; `api_id` is not a secret.
- **Secret printed by the add commands:** neither `VaultAddAppCommand` nor `VaultAddAccountCommand` prints the value it was given; the bot token is read via `text()`/`--bot-token` and only reaches `updateOrCreate` (`:83`, `:59`).
- **Secrets in models:** `TelegramAccount::$hidden = ['session','bot_token']` and `TelegramApp::$hidden = ['api_hash']`, both with `encrypted` casts — correct.
- **`work` action blocking:** bounded by `max(1, (int) $this->option('max'))` at `NotifyCommand.php:136` and by each driver's `consume()` `$handled < $max` loop — no unbounded drain.
- **Sync-driver false success in `work`:** `NotifyCommand.php:129-133` explicitly says `Queue driver is sync — nothing to drain` and returns SUCCESS — that is an accurate message, not a phantom result.
- **`NullSchedulePublisher` "skipped" status:** `NotifyCommand.php:236-239` prints the publisher's own `skipped (null schedule driver)` string in the status column — honest, not a fake install.
- **Time bombs:** no `now()`/`Carbon`/date-math branch in any of the five; `NotifyCommand.php:313` uses `time()`/`date('c', ...)` only for display of a computed age.
- **Exit-code inversions:** all five return `self::FAILURE` on every error branch I could find (`NotifyCommand.php:81,95,162,220`; `VaultAddAccountCommand.php:36,44,49,66`; `VaultAddAppCommand.php:54`; `VaultUseDefaultCommand.php:32,46`); no caught exception returns 0.
- **Zero-regex:** no `preg_*` in any of the five files; `EnvFile` uses `str_starts_with`/`str_replace`/`strspn`.
- **Signal handling:** none of the five write a lock, temp file, or multi-step state; `VaultUseDefaultCommand`'s single `file_put_contents` is covered by the atomicity finding above rather than as a signal-handling gap.
- **Fake-green:** `tests/Vault/VaultCommandTest.php:17-39` really does assert the DB rows and the table output after each command. Note for the record: `teleframe:vault-use-default` has **no test at all** (`grep -rn "vault-use-default" tests/` returns only a comment in `tests/Core/Support/EnvFileTest.php:71`), which is why the swallowed-`false` write above is uncaught.

**RAN:**
```
timeout -k 5 60 graphify query "how is the teleframe:notify command registered, wired and tested?"
timeout -k 5 60 ls src/Teleframe/Notify/ src/Laravel/Console/
timeout -k 5 60 grep -rn "NotifyCommand\|VaultAddAccountCommand\|VaultAddAppCommand\|VaultListCommand\|VaultUseDefaultCommand" src/ (minus the five files)
timeout -k 5 60 find src -name EnvFile.php
timeout -k 5 30 sed -n '825,845p' src/Laravel/Providers/TeleframeServiceProvider.php
timeout -k 5 60 ls tests/ | head -50
timeout -k 5 60 grep -rln "vault-list\|vault-add-account\|vault-add-app\|vault-use-default\|teleframe:notify" tests/
timeout -k 5 60 sed -n '1,120p' src/Teleframe/Vault/TelegramAccount.php
timeout -k 5 60 sed -n '1,80p' src/Teleframe/Vault/TelegramApp.php
timeout -k 5 60 grep -n "public function log" -A 30 src/Teleframe/Notify/NotifyService.php
timeout -k 5 60 sed -n '1,90p' src/Teleframe/Notify/SyncNotificationQueue.php
timeout -k 5 60 grep -n "class\|function \|catch\|throw" src/Teleframe/Notify/NotificationSender.php
timeout -k 5 60 cat src/Teleframe/Notify/NotifyException.php
timeout -k 5 60 grep -n "function enqueue" -A 25 src/Teleframe/Notify/NotifyService.php
timeout -k 5 60 grep -n "function register\|function touch\|function registrations\|function check\|function lastSeen\|function effectiveRegistrations" -A 30 src/Teleframe/Notify/NoShowWatchdog.php
timeout -k 5 60 cat src/Teleframe/Notify/WatchState.php
timeout -k 5 60 grep -n "function handle" -A 40 src/Teleframe/Notify/NotifyService.php
timeout -k 5 60 sed -n '280,340p' src/Laravel/NotifyServiceProvider.php
timeout -k 5 60 grep -n "CacheInterface::class\|WATCHDOG_KEY" (3 files)
timeout -k 5 60 sed -n '185,215p' src/Laravel/NotifyServiceProvider.php
timeout -k 5 60 grep -rn "WATCHDOG_KEY\|teleclient.notify.watchdog" src/ (minus FacadeSupport)
timeout -k 5 60 sed -n '198,250p' src/Laravel/StoreBackupServiceProvider.php
timeout -k 5 60 grep -n "defaultAccount" -A 40 src/Teleframe/Vault/Vault.php
timeout -k 5 60 ls tests/Notify/ tests/Console/ tests/Vault/
timeout -k 5 60 grep -rn "teleframe:notify" tests/
timeout -k 5 60 cat tests/Vault/VaultTestServiceProvider.php
timeout -k 5 60 grep -n "commands(\[" -A 30 src/Laravel/Providers/TeleframeServiceProvider.php
timeout -k 5 60 grep -c "commands(\[" src/Laravel/Providers/TeleframeServiceProvider.php
timeout -k 5 60 grep -n "fromPsr3" -A 20 src/Teleframe/Notify/Level.php
timeout -k 5 60 grep -n "function consume" -A 45 src/Teleframe/Notify/AmqpNotificationQueue.php
timeout -k 5 60 cat src/Teleframe/Store/Schedules/NullSchedulePublisher.php
timeout -k 5 60 grep -n "timeout" src/Teleframe/Notify/BotApiTransport.php   (no output)
timeout -k 5 60 sed -n '560,690p' src/Laravel/NotifyServiceProvider.php
timeout -k 5 60 grep -n "Http\|timeout\|withOptions\|post(" src/Teleframe/Notify/BotApiTransport.php
timeout -k 5 60 grep -rln "class LaravelQueueNotificationQueue" src/
timeout -k 5 60 grep -n "function consume\|function isAsync" -A 30 src/Laravel/Notify/LaravelQueueNotificationQueue.php
timeout -k 5 60 grep -rn "vault-use-default\|VaultUseDefault" tests/
timeout -k 5 60 grep -n "function get\b\|function get(" -A 20 src/Teleframe/Notify/AmqpNotificationQueue.php
timeout -k 5 60 grep -n "function adapter" -A 20 src/Teleframe/Notify/AmqpNotificationQueue.php
timeout -k 5 60 sed -n '1,80p' src/Teleframe/Notify/BotApiTransport.php
```

No test suite, `composer verify`, console command, server, or git write command was run; no `.env` or credential file was read.
