FAST, SHALLOW audit in the PHP package /home/me/Documents/projects/teleframe. Surface: the 22 console commands, `src/Laravel/Console/**` + `src/Teleframe/Notify/NotifyCommand.php`.

**BE FAST AND SHALLOW.** At most 2 narrow subagents (e.g. one for the command list, one for the "reports success, did nothing" class). A previous wave of 4-level-nesting agents ran 50 minutes and were all killed before reporting — do not repeat that. Read the code yourself and report within your normal working budget.

READ-ONLY. Do NOT write/edit any file. Do not `git add`/`commit`/`push`/`checkout`/`stash`. Do not touch `AGENTS.md`. Do not re-report what `git log --oneline -4` describes.

ALREADY FIXED, do not re-report: `teleframe:ingest` creates the consumer group; `teleframe:daemon` drains per rotation and reports per-account errors; `teleframe:routing` exists and is registered; `teleframe:backup status` fails when stale, `--list` shows per-generation history, `prune` warns without its lock; `teleframe:doctor` has `--account=` and a bus probe; `teleframe:poll` no longer spins forever on a 401; the webhook refuses 503 when unconfigured.

**ANSWER THESE FIVE:**
1. **Your #1 question — the "reports success, did nothing" class.** For each command, when the config is missing / the driver absent / the broker down / Redis empty / the account missing, does it exit 0 while printing something reassuring? List every instance. `teleframe:poll` and the webhook were two, so the class is NOT exhausted.
2. **REGISTRATION DRIFT.** Build the actual `$signature` list MECHANICALLY (`grep -rn "\$signature = '" src/Laravel/Console/ src/Teleframe/Notify/`), then diff against every provider's `$this->commands([...])` list. Report BOTH directions. (Known and correct: `teleframe:notify` lives in `src/Teleframe/Notify/`.)
3. **BLOCKING.** Which commands can block forever with no signal handling, no `--max`, and no output? (`teleframe:ingest`, notify `work`, tstore `work`.)
4. **IDEMPOTENCE + DESTRUCTIVE.** Any command that corrupts state or duplicates work when run twice? Any destructive action with no confirmation and no `--force`, or a `--force` that is silently ignored?
5. **TIME BOMBS.** Any test fixture pinning ABSOLUTE dates/times that will decay and fail on a future date. One real case was just found in `tests/Backup/`. Sweep `tests/` for the class of problem.

**METHOD:** `graphify query "<question>"` once or twice, then grep/read directly. Do not do broad sweeps.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. Session strings and credentials are SECRETS — never print a real value, never read `.env`. Do NOT run the full suite or `composer verify`. **Do NOT actually execute any command** — no `php artisan ...`, no `php bin/...`, no servers, no docker, no background processes. Static audit only. At most ONE focused test, `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question.

**REPORT (terse):** number 1-5. For #1 give a table of command → verdict. For #2 give the full drift table. Then one line of NUGGETS. No praise, no narrative.

I'll start with mechanical greps to build the ground truth, then read the risky files.

Dispatching 2 narrow subagents in parallel while I read #3/#4 myself.

Audit complete. Both subagents returned; results integrated.

---

## 1. "Reports success, did nothing" — the class is **NOT** exhausted

| command | verdict | exit on silent path |
|---|---|---|
| `teleframe:app` | **SILENT** — empty `teleframe.app.apps` → `"No apps defined … nothing to register."` | 0 |
| `teleframe:backfill` | **SILENT ×2** — all peers terminal-incl-**dead** → `"…already terminal in the cursor ledger (nothing to crawl)"`; run ending with N dead peers still SUCCESS | 0 |
| `teleframe:backup` | NONE (all 5 actions fail loud) | — |
| `teleframe:daemon` | **SILENT** — `--ingest-only --once` on empty stream → `"Ingested 0 entries (0 forwarded)."` | 0 |
| `teleframe:doctor` | **SILENT** — `DoctorCommand.php:216` `if (! bound(RedisConnectionContract)) return 0;` → bus probe skipped, **prints nothing**, exits green | 0 |
| `teleframe:ingest` | **SILENT** — `IngestCommand.php:48` `ensureGroup()` failure prints an error then **falls through** to `"processed 0 entries"` + SUCCESS | 0 |
| `teleframe:ingest:gate` | **SILENT** — non-FK `clues` warned at :111, then :123 prints `'Integrity OK — full schema is correct for this chunk'` + SUCCESS | 0 |
| `teleframe:login` | **SILENT** — `:382` `"unknown vault account '…' — session kept in .env flow only."` is a **warn printed after `"✅ Successfully Authenticated"`**; returns SUCCESS | 0 |
| `teleframe:notify` | **SILENT ×4** — `--check` with **zero registrations** → `"no no-show alerts — every watched topic is within its expected window"`; `topics` → `"No topics registered yet."`; `work` sync → `"Queue driver is sync — nothing to drain."`; `schedules --install` → `"No watchdog registrations — nothing to install."` | 0 |
| `teleframe:passport` | **SILENT** — `flush` → `"Nonce registry flushed"` having flushed nothing | 0 |
| `teleframe:relay` | **SILENT** — `RelayCommand.php:284` `"Relay terminal stopped."` + SUCCESS after a *fatal* `runPass` throw swallowed into the default `NullLogger` — nothing printed at all | 0 |
| `teleframe:routing` | NONE | — |
| `teleframe:schema-audit` | NONE (returns 1 on any diff) | — |
| `teleframe:schema-update` | NONE | — |
| `teleframe:supervise` | **SILENT** — `:102` `return self::SUCCESS` unconditionally; every child can be exhausted/crash-looping and a systemd unit sees green | 0 |
| `teleframe:tstore` | **SILENT ×5** — `ls` on a **nonexistent** bucket → `"No objects in {bucket}."` (existence never checked); `index` → `"Indexed 0 media rows"`; `work` sync → `"Queue driver is sync — nothing to drain."`; `schedules` → `'Watchdog: "backup" is NOT registered'`; `buckets` → `"No buckets registered yet"` | 0 |
| `teleframe:regenerate` | **WEAK** — `:56` SUCCESS on `"regenerated: 0 files, 0 types…"`; no assertion on `$c['files']` | 0 |
| `teleframe:poll` | NONE (401 fixed) | — |
| `teleframe:vault-use-default` | **SILENT** — sets a **revoked** account as default, no `isRevoked()` check (`VaultListCommand.php:66` surfaces the same flag) | 0 |
| `teleframe:vault-list` / `-add-account` / `-add-app` | NONE | — |

**Worst three:** `doctor:216` (exits green having checked no bus at all), `relay:284` (dies fatal, prints "stopped"), `supervise:102` (green with every child dead).

---

## 2. Registration drift — **0 unregistered, 1 duplicate**

22 signatures, 23 registration sites, 22 unique classes. No orphans in either direction.

| signature | file | registered at |
|---|---|---|
| app | `AppServiceProvider.php:95` | ✅ |
| backfill, backup, daemon, doctor, ingest, ingest:gate, login, poll, regenerate, relay, routing, schema-audit, schema-update, vault-add-account, vault-add-app, vault-list, vault-use-default (18) | `TeleframeServiceProvider.php:829-848` | ✅ |
| **tstore** | `TstoreCommand.php` | ⚠️ **TWICE** — `TeleframeServiceProvider.php:846` **and** `StoreBackupServiceProvider.php:116` |
| passport | `PassportServiceProvider.php:102` | ✅ |
| supervise | `SupervisorServiceProvider.php:52` | ✅ |
| notify | `NotifyServiceProvider.php:327` | ✅ (correct per your note) |

**Direction A (registered but no signature):** none.
**Direction B (signature but unregistered):** none.
**Finding:** the only drift is `TstoreCommand` double-registered by two providers. Harmless today (Laravel dedupes by class), but it means the command is live whenever *either* provider boots — `StoreBackupServiceProvider` is likely a deferred/optional provider, so `teleframe:tstore` availability is unintentionally coupled to backup-provider registration.

---

## 3. Blocking forever — your hypothesis is **wrong for two of the three**

- `teleframe:notify work` — **NOT a blocker.** `--max=1` default, one job per run.
- `teleframe:tstore work` — **NOT a blocker.** `--max=1` default, same.
- `teleframe:backfill --full` — **REAL BLOCKER.** `while (true)` at `BackfillCommand.php:224` with **no `--max` and no pcntl handler**. `--full` enumerates *every* dialog into an unbounded queue. `fetchDialogsPage` retries `FloodWaitException` up to 5×, each `sleep(min(seconds, 3600))` — **up to 1 hour per attempt, 5 hours total**, with no cancel path other than a signal the process never handles.
- `teleframe:supervise` — **REAL BLOCKER.** `maxTicks: $this->maxTicks()` is unbounded by default. Prints exactly one line (`"Supervising %s (tick %ds…)"`), then is **completely silent for the whole run** — no per-tick output. Has `--once` and pcntl, but the silence is the defect: a hung child and a healthy run are indistinguishable from the console.
- `teleframe:ingest` — bounded only by `--max=0`; has pcntl and warns without it (`:64`), but likewise **prints nothing during the loop**.
- `teleframe:relay` — `while(true)` at `:274`; has pcntl, but breaks on `!$alive` (see #1 #3 — it breaks *because* errors are swallowed).
- `teleframe:daemon` — has `--once` + SIGTERM/SIGINT. OK.

---

## 4. Idempotence + destructive

**Destructive, no confirmation, no `--force`:**

| command | action | finding |
|---|---|---|
| `teleframe:backfill --restart` | "Forget every durable cursor for this account and crawl from offset 0" | Destroys all backfill progress for the tenant. No confirm, no `--force`. A mistyped flag re-crawls the entire history against a metered API budget. |
| `teleframe:tstore backup --prune=0` | `TstoreCommand.php:530` — *"$keep = 0 deletes everything"* | Deletes every backup run in the bucket (chunk docs + `TFSTORE1` metadata + ledger rows). The only guard is post-rights (`:546`). Zero confirmation, zero `--force`. |
| `teleframe:backup prune` | `BackupCommand.php:251` | Deletes chunks + manifest. Warns when the lock is missing (known fix) but still deletes. No confirm, no `--force`. |
| `teleframe:vault-use-default` | writes `TELEFRAME_DEFAULT_ACCOUNT_ID` into `.env` | No confirm; accepts a **revoked** account (see #1). |
| `teleframe:passport flush` | clears the nonce registry | Replay-protection state; flushing it re-opens a nonce-replay window. |

**Work duplication on re-run:**
- `teleframe:backfill --no-persist` + non-zero exit = cursors discarded, second run re-crawls from 0. Not just duplicated work — **duplicated messages land in the P2 truth**. The signature documents "progress is LOST on exit" but the command still exits SUCCESS.
- `teleframe:login` re-run mints a **new** session string, overwrites `.env`, and orphans the previous server-side session with no CLI revocation path. Combined with #1's success-on-warn, a run that printed `✅` may have left the old session live.

**`--force` handling:** `teleframe:regenerate --force` is correctly wired (`:32` → `$engine->force()`). No silently-ignored `--force` found. But the *inverse* is true: `regenerate` has no assertion on `files === 0`, so the ±30% gate can be bypassed into a green no-op.

---

## 5. Time bombs — **0 found, 26 candidates checked, all benign**

- **`tests/Backup/ManifestHistoryTest.php` is already repaired.** Its hardcoded `'2026-09-26T00:00:00+00:00'` fixtures are a **benign static fixture**: `InMemoryVault::listManifests()` sorts by `generation`, passes `created` through as an opaque string, and never touches a clock. The file has a `hoursAgo()` helper (`:122`) for every fixture that *does* reach the clock, and the docblock at `:108-121` documents the exact incident that prompted it. Do not re-fix.
- `BackupStalenessTest.php` — uses `manifestAged(int)` → `gmdate('c', time() - age*3600)`. Self-decaying, correct forever.
- `isPast()` / `isFuture()` — **zero** occurrences in `tests/`. That whole class does not exist here.
- `TelegramWebAppGuardTest.php:131`, `MiniAppGuardIntegrationTest.php:77` — `auth_date` is `time() - 30` / `-3600`. Self-decaying.
- Relay ticket TTL — expiry simulated by dropping the cache entry, never by waiting.
- `StreamSocketPeerNameTest.php:539` — certs minted at runtime with `-days 2` via `openssl`, never committed.
- `PostgresDumperTest.php:91` / `MysqlDumperTest.php:99` — `gmdate()` applied to the *same* `startedAt` the code used; cannot disagree across midnight.
- No `Carbon::setTestNow` anywhere; no hardcoded year ≥2027 in `tests/` or `src/`; no cron/weekday assertions.

---

**NUGGETS:** the false-success bug is a *culture* here, not an instance — `IngestGateCommand:123` literally prints "Integrity OK" about a check that failed, and `doctor:216` exits 0 having checked nothing; meanwhile `tstore ls` cannot tell an empty bucket from a nonexistent one. Registration is clean (only `TstoreCommand` is double-registered across two providers). Your two blocking candidates (`notify work`, `tstore work`) are actually **bounded at `--max=1`** — the real unbounded-silent ones are `backfill --full` (5h of uninterruptible flood-sleep) and `supervise` (unbounded, zero output). No time bombs remain. The most dangerous single line is `backfill --restart`: it wipes a tenant's durable cursors on a bare flag with no confirm.
