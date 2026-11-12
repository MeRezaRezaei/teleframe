READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel MTProto library). ABSOLUTE RULES: do NOT modify/create/delete any file, do NOT git add/commit/stash/checkout. Read/grep only. Instrument only in /tmp. Never hand-edit generated artifacts.

TASK: hunt for "SILENT GREEN" defects in the Laravel console/schedule/backup surface — the same shape of bug that was already found once in this repo. The definition: a schedule, artisan command, or worker tick that REPORTS SUCCESS (prints "armed ... recurring every Ns", returns exit code 0, writes a green/success status line, or records a successful run) while ACTUALLY DOING NOTHING — or while a collaborator it depends on is a stub/null substitute that silently no-ops.

METHOD — inspect these, in order:
1. All of src/Laravel/Console/ (especially TstoreCommand.php, BackupCommand.php, TstoreCommand's backup/schedule subcommands, DoctorCommand.php). For each command: what does it print on success, and what did it actually execute? Trace any success path that could be reached without real work.
2. The schedule status surface: grep -rn "armed" src/ — find every site that prints an "armed" or success line, and prove what real work it did (or did not) do before printing.
3. src/Teleframe/Store/Schedules/ (NullSchedulePublisher, TemporalSchedulePublisher, TemporalClientResolver, TemporalScheduleClient) — does any publisher report success while arming nothing?
4. The backup service path: src/Teleframe/Store/Backup/DatabaseBackupService.php — is there any path where a "successful" BackupRunReport is produced with zero real bytes uploaded, or where a null/stub store collaborator makes backup() report success?
5. Also check src/Teleframe/Backup/ (TelegramVault.php, InMemoryVault.php, Pruner.php, Restorer.php, Verifier.php) for a null/in-memory vault that could be bound in a shipped install and make a backup look successful.

CRITICAL: distinguish (a) an UNCONFIGURED posture that is loud (throws, or prints "skipped/refused" naming what to do) from (b) a genuinely SILENT success. Only (b) is a defect.

RULES: A claim you did not verify by reading code is NOT a finding. Distinguish VERIFIED from UNVERIFIED. Never invent a line number; quote real code. You may run `timeout -k 5 20 php -r ...` for tiny introspection in /tmp only. Do NOT run the full test suite.

RETURN: a table of each command/schedule/status surface -> LOUD-UNCONFIGURED / SILENT-GREEN / REAL. Then each SILENT-GREEN as a defect with file:line, the falsifiable claim, and the minimal fix. Be concise and factual.

I'll audit these surfaces systematically. Let me start by orienting in the repo.

Prior findings are referenced in these files — this bug was found once already. Let me read the core schedule surface myself.

Publisher is heavily hardened. Now the actual arming client — does `armed ... recurring` correspond to a real server call?

Schedule seam looks genuinely hardened. Now the backup path — the real question.

Backup CLI is hardened too. Now the service path the task specifically names.

Now the store seam — can a put return "success" with zero bytes?

Potential seam at `fromPut`. Let me verify whether `StoreService::put()` can return a non-queued result lacking `object`/`manifest`.

StoreService::put always returns real data. Now TstoreCommand's success paths.

Found a candidate at TstoreCommand.php:719. Let me fan out the remaining surfaces while I verify provider wiring myself.

While those run, let me verify the backup/vault path myself.

Highly hardened. Let me verify the BackupRunner success path and the statusAction (the "green status line" surface).

Now BackupRunner::run — can it report `uploaded:0` and still print success?

Potential finding: `files:0`. Let me verify `collectFiles` behavior for non-existent/empty paths.

Found a candidate. Let me verify the vault collaborator can't silently no-op, and check on my running agents.

While waiting, let me verify my candidate empirically in /tmp.

Confirmed. Let me check whether any other guard in `runAction` catches it.

Strong candidate confirmed. Let me test the exclude-everything variant and its effect on `status`.

Confirmed — and worse than a single run: each run rewrites the manifest with a fresh `created` stamp, so `status` stays green permanently. Let me collect my agents.

While they finish, let me verify the `TstoreCommand::backup()` success line against a zero-byte dump.

Let me verify the claim that a non-zero dump exit actually throws — that's exactly the shape of this bug.

Let me verify the exit-code check at the call site — this is the critical guard.

`MysqlDumper` is genuinely loud (line 86). Let me collect the agents.

Let me collect the agents again.

Still working. Let me verify the Pruner/Verifier null-vault question myself.

Let me verify my own schedule finding directly while they finish.

My schedule candidate is weaker than expected — rows name "skipped (null schedule driver)". Let me confirm the agents' findings.

Both are finalizing. Let me verify my primary finding's blast radius — is `files:0` reachable from shipped config?

Agent 2 returned two findings. Per my own rules, let me verify them directly rather than trust the report.

Verified — finding #1 is real. Let me confirm the session is unauthenticated and check `finalizeLogin`'s success print.

Verified — and worse: it prompts to write the dead session to `.env` (default **yes**). Let me check finding #2.

Both verified. Let me spot-check the DoctorCommand claim myself since it was explicitly named.

DoctorCommand is clean. Let me collect the last agent.

Agent 1 found a dead-config claim. Let me verify it myself.

Let me pin exact line numbers for my primary finding.

Audit complete. Both delegated lanes returned; I verified every claim below by reading the code myself (and ran two probes in `/tmp`).

## Verdict table

| Surface | Verdict |
|---|---|
| `teleframe:backup run` | **SILENT-GREEN** (finding1) |
| `teleframe:backup status / prune / verify / restore` | REAL — staleness→FAILURE (`:647`), no-manifest→FAILURE (`:593`), lock-skipped warned (`:355`), volatile vault refused (`:187`) |
| `teleframe:tstore backup` | REAL — `MysqlDumper:86` throws on non-zero exit |
| `tstore schedule/schedules --install` | REAL + LOUD — per-row `skipped (null schedule driver)` printed |
| `TemporalSchedulePublisher` / `NullSchedulePublisher` / `SdkTemporalScheduleClient` / `TemporalClientResolver` | REAL — throws rather than degrades (`TemporalClientResolver:98`) |
| `DatabaseBackupService::backup()` | REAL — `StoreService::put` always returns real data; `MysqlDumper` loud |
| `TelegramVault` / `InMemoryVault` / `Pruner` / `Restorer` / `Verifier` | REAL — memory vault **cannot** be bound silently (`BackupCommand:187` refuses unless `allow_volatile_vault`) |
| `DoctorCommand` | REAL — unbound bus prints SKIPPED and **returns 1** (`:224`) |
| `Ingest`/`IngestGate`/`Poll`/`Daemon`/`Backfill`/`Relay`/`Clues`/`RoutingMode`/`Schema*`/`Vault*` | REAL — every unconfigured path exits non-zero |
| `LoginCommand --qr` | **SILENT-GREEN** (finding 2) |
| `PassportCommand flush` | **SILENT-GREEN** (finding 3) |

## Findings

**1. `teleframe:backup run` reports green while capturing zero files — and permanently greens `status`**

`src/Teleframe/Backup/BackupRunner.php:317` returns `'files' => count($files)`, which is `0` whenever `collectFiles()` (`:737`) yields nothing; the manifest is still written at `:313`, and `TstoreCommand`/`BackupCommand` print success and return `SUCCESS` (`BackupCommand.php:135-144`).

Falsifiable claim: *a backup set pointing at an existing-but-empty directory, or one whose `excludes` match every file, returns exit 0 and prints `backup set=… {uploaded:0, skipped:0, files:0, bytes:0}` while writing a real manifest generation.*

Proven in `/tmp`:
```
RESULT: {"uploaded":0,"skipped":0,"files":0,"bytes":0}
manifest_written: YES   manifest_files_count: 0   manifest_generation: 1
```

The compounding part: `nextGeneration()` (`:675`) advances and `created` is stamped `time()`, so every subsequent cron run rewrites the manifest — `status` computes `age_hours=0` against `max_age_hours=24` and returns SUCCESS forever. The set looks permanently healthy while holding nothing restorable.

This directly contradicts the command's own stated contract at `BackupCommand.php:167`: *"A backup that captures no files is not a backup, so this refuses rather than reporting success."* `assertPathsConfigured()` (`:155`) only checks the `paths` **list** is non-empty, never the collected file count.

Minimal fix: in `BackupRunner::run`, after `collectFiles()`, throw when `$collected === []` naming the paths and excludes; or minimally in `runAction`, treat `$stats['files'] === 0` as `FAILURE` with the same message style as `assertPathsConfigured`.

**2. `teleframe:login --qr` prints "✅ Successfully Authenticated" before any QR is scanned**

`src/Laravel/Console/LoginCommand.php:233-237`:
```php
$this->components->task('Waiting for QR code confirmation in Telegram...', function () {
    return true;
});
return $this->finalizeLogin($session, 'TELEGRAM_USER_SESSION', 'User Account (QR)');
```
Falsifiable claim: *the QR authorization is never awaited, so `finalizeLogin` persists an unauthenticated session.* `pollQrLoginToken()` (`TeleframeAuthService.php:477`) — the method that waits for `auth.loginTokenSuccess` — has zero callers repo-wide (verified by grep across `src/ tests/ bin/`). The session is built at `TeleframeAuthService.php:420` as `new SessionData(dcId: $dcId, authKey: '')`. The green `✅` is then printed at `LoginCommand.php:286` alongside a table reading `AuthKey Length: 0 bytes`, and the command **offers to write that dead session to `.env`, defaulting to yes** (`:313`).

Minimal fix: call `pollQrLoginToken()` and apply its authorization before `finalizeLogin`; drop the `return true` closure.

**3. `teleframe:passport flush` prints "flushed" after deleting nothing** (weaker — partly self-disclosing)

`src/Laravel/Console/PassportCommand.php:145-149` calls `clear('')`. `NonceRegistry::clear()` is documented as *"Forget a nonce without consuming it"* (`NonceRegistry.php:79`), and both implementations are per-nonce: `MemoryNonceRegistry::clear('')` runs `unset($this->nonces[''])` (`:93`) and `CacheNonceRegistry::clear('')` runs `delete(keyPrefix.'')` (`:90`) — while `issue()` mints `bin2hex(random_bytes(16))` (`:68`). Neither key can ever exist, so the sweep removes exactly zero rows and exits 0.

Minimal fix: implement a real `clearAll()` prefix sweep, or change the verb to name the truth and return `FAILURE`.

## Secondary (not silent-green, but a real defect)

`BackupScheduleSpec::describe()` (`src/Teleframe/Store/Backup/BackupScheduleSpec.php:86`) instructs: `Set teleclient.store.backup.schedules=temporal`. That is a **container** key (`BackupSupport.php:50`), not a config key — the provider actually reads `teleframe.store.backup.schedule.publisher` (`StoreBackupServiceProvider.php:398`), and `grep -rn "backup.schedules" src/Laravel/config/` returns nothing. An operator can follow this text to the letter and get nothing. `NullSchedulePublisher`'s own docblock (`:29-38`) names this exact failure as "the dead-config failure in its worst shape"; it survived in the sibling class, and `SchedulePublisherDescriptionTest` doesn't cover this string.

Also noted but *not* a defect: `armBackupSchedules()` prints "N schedule(s) handed to" using `count($rows)` from the spec (`:714`, `:724`), so the count is 2 even when 0 were armed — but the per-row status column above it honestly prints `skipped (null schedule driver)`, so the failure is loud.
