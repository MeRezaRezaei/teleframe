READ-ONLY STATIC AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package). Other agents are editing this tree RIGHT NOW. Do NOT write/edit any file. Do NOT git add/commit/push/checkout/stash. Do NOT run the commands (no `php artisan`, no `php bin/...`, no servers, no docker). Do NOT run the full test suite or `composer verify`. Every shell command MUST have a real timeout: `timeout -k 5 N <cmd>`.

CHILD LEVEL: L2. You owe ONE thing: a precise, line-proven audit of YOUR ASSIGNED COMMANDS. You must NOT fix anything, must NOT re-plan scope, must NOT widen to other files/commands outside your assignment, must NOT spawn further agents. Read-only analysis + a report.

YOUR SLICE — the backup/vault/ingest-gate cluster:
- src/Laravel/Console/BackupCommand.php (588 lines) — actions: run|restore|verify|status|prune
- src/Laravel/Console/IngestGateCommand.php (144)
- src/Laravel/Console/IngestCommand.php (104)

ALREADY FIXED — do NOT report these as findings: `teleframe:backup status` fails when stale; `--list` prints history with per-generation restorability; `prune` warns on the console when it runs without its Redis lock; `teleframe:ingest` creates the consumer group.

WHAT TO HUNT (in priority order):
1. "REPORTS SUCCESS, DID NOTHING" — the highest-value class. For EACH `handle()` path: if config is missing, driver absent, vault empty, Redis down, account missing, key file absent — does it exit 0 while printing something reassuring? Trace it; quote the exact line with file:line.
2. EXIT CODES: is `self::FAILURE` actually returned on failure paths, or is a failure printed then 0 returned? Is `Command::SUCCESS`/`FAILURE` used consistently or raw ints?
3. IDEMPOTENCE: run twice — corrupt state, duplicate work, or refuse? A first-release host WILL run commands twice.
4. DESTRUCTIVE: `restore`, `prune`, `verify --fix`-style actions with no confirmation and no `--force`; or a `--force` silently ignored. Note: BackupCommand has NO `--force` in its signature — confirm and report.
5. BLOCKING: can any path block forever (no `--max`, no timeout, no signal handling)? `restore`/`verify` chunk reads especially.
6. OUTPUT THAT LIES: a success line printed BEFORE the work; progress with no completion line; a progress percentage that can never reach 100.
7. pcntl availability: does a command degrade SILENTLY where pcntl_* is unavailable (Windows, some PHP builds)? Quote the guard.
8. TIME-DEPENDENT FIXTURES: tests whose fixtures pin ABSOLUTE dates/times so they pass today and fail later (a real one was just fixed in tests/Backup/ManifestHistoryTest.php — look for the same class of decay in the backup/ingest tests). Find the test files for your commands.
9. FAKE-GREEN: a test asserting only the output string and not the effect; or a test that skips without saying so.

METHOD: prefer `graphify query "<question>"` (a knowledge graph exists at graphify-out/) for a scoped subgraph, then confirm with grep/read. PROVE every finding by quoting the line. Do not manufacture findings — if a class is clean, say so plainly.

CONSTRAINTS: `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there; `src/Laravel/**` may use regex. Session strings and credentials are SECRETS: never print a real value, never read a `.env` value. Never ask a question whose answer is discoverable in this repo — read it and decide.

REPORT FORMAT (terse, no praise). For each finding: severity (CRITICAL/FRICTION/FAKE-GREEN), `command`, `file:line`, the exact condition, what the operator actually sees, and a minimal fix. Then a short "CLEAN" list of what you checked and found honest. Then three NUGGET one-liners. Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT.

I'll start with graphify and reading the three assigned commands.

Audit complete. All findings line-proven; no files touched.

# AUDIT — teleframe:backup / teleframe:ingest / teleframe:ingest:gate

## FINDINGS

### 1. CRITICAL — `teleframe:ingest:gate`
**`src/Laravel/Console/IngestGateCommand.php:117,123-127`**

`if ($report['fkClues'] !== [])` is the *only* failure condition. `clues` — the schema-**coverage** failures — is printed as a red `warn` and then contradicted one line later by a green success + exit 0:

- `IngestGateCommand.php:110-112` — `foreach ($report['clues'] as $clue) { $this->warn("  clue: {$clue}"); }`
- `IngestGateCommand.php:123-125` — `$this->info(... 'Integrity OK — full schema is correct for this chunk; watermark persisted.')`
- `IngestGateCommand.php:127` — `return self::SUCCESS;`

`clues` is populated by the decomposer with exactly the conditions that prove the schema is *in*complete:
- `src/Schema/Mirror/MirrorChunkDecomposer.php:121` — `"{$tfName}: constructor '{$ctor}' not found in catalog — cannot place the fact"`
- `MirrorChunkDecomposer.php:48,60,72` — `"new_messages|users|chats: entry without a constructor — cannot place the fact"`

**Operator sees:** a wall of `clue: tf_messages: constructor 'messageX' not found in catalog` lines, then `Integrity OK — full schema is correct for this chunk`, **exit 0**. The command whose entire stated purpose (class docblock `:26-28`, the owner verbatim) is "this is the way i can make sure my app is working" certifies a schema it just admitted it could not map. On a real layer-229 chunk, unknown constructors are the *normal* case, not the edge case — the 227-wire vs 229-catalog gap in `AGENTS.md` guarantees it.

**Fix:** fail (or at minimum refuse the "full schema is correct" wording) on non-empty `clues`, not just `fkClues` — e.g. `if ($report['clues'] !== [] || $report['fkClues'] !== [])` → FAILURE with a distinct message per class.

---

### 2. CRITICAL — `teleframe:ingest:gate` — watermark advanced *before* the failure check
**`src/Laravel/Console/IngestGateCommand.php:93-95` vs `:117`**

```php
if (! $this->option('only')) {
    $watermark->put($accountId, $report['state']);   // :94
}
...
if ($report['fkClues'] !== []) {                    // :117
    ... return self::FAILURE;
}
```

The watermark is persisted at `:94` and the failure evaluated at `:117`. On the exact condition the command exits FAILURE for, the cursor has already been advanced.

**Operator sees:** `exit 1` + `Schema integrity NOT reached`. Re-running `teleframe:ingest:gate <account>` to diagnose the failure now reads the *advanced* watermark (`:83 $watermark->get($accountId)`) and re-fetches a **different, later** chunk — the failing chunk is unreachable. The gate is single-shot against its own failure, and the output at `:123` on a *later* run will likely read `Integrity OK` for data it never examined.

Also note the docblock claim at `:35` ("success persists the new pts watermark so the daily daemon resumes where the gate left off") is **false**: `tg:pts:{id}` is written and read only by this command — `UpdatePollerService` keeps `sequenceState` in memory and is seeded via `setSequenceState()` (`src/Laravel/Services/UpdatePollerService.php:628-639`), never from `PtsWatermark`.

**Fix:** move the `put()` to after the `fkClues`/`clues` check, and gate it on a clean report; or, for a re-runnable gate, skip `put()` whenever the report is dirty.

---

### 3. CRITICAL — `teleframe:backup restore` is destructive with no confirmation and no `--force`
**`src/Laravel/Console/BackupCommand.php:59-65` (signature), `src/Teleframe/Backup/Restorer.php:71`**

Confirmed: `grep -n "force\|confirm"` over all three commands returns **nothing**. `BackupCommand`'s signature offers only `--set`, `--passphrase-file`, `--target`, `--sample`, `--list`.

`Restorer.php:71` — `if (file_put_contents($destination, $content) === false)` — overwrites unconditionally, and the design comment says so deliberately:
- `Restorer.php:107-108` — *"A pre-existing regular file stays overwriteable — that is what restore means."*

`restoreAction` (`BackupCommand.php:194-209`) never checks whether the target is non-empty, never prompts, and `--target=` a typo lands inside an existing tree and silently replaces files. There is no `--force` to add, and no `--dry-run`.

**Operator sees:** `restored set=default {files:N, bytes:M} -> /path` and exit 0, with live files at `/path` already replaced. The only pre-flight checks are manifest-internal (`Restorer.php:43-48`) and symlink-safety (`:109-128`) — never target-emptiness.

**Fix:** require `$this->confirm()` when the target exists and is non-empty, and add `{--force}` to skip the prompt (and `{--dry-run}` listing what would be written).

---

### 4. FRICTION — `teleframe:backup prune` reports SUCCESS on a skip, and is destructive with no `--force`
**`src/Laravel/Console/BackupCommand.php:277-286`, `src/Teleframe/Backup/Pruner.php:83-85`**

The Redis-unavailable case warns (that was the already-fixed item). The **held-lock** case does not:

```php
// Pruner.php:83-85
if (! $lock['acquired'] && ! $lock['unavailable']) {
    return ['stats' => ['scanned' => 0, 'pruned' => 0], 'lock' => $verdict];
}
```
`BackupCommand.php:284` then prints `prune set=… {scanned:0, pruned:0}` and `:286` returns `self::SUCCESS`. The only branch that would explain it (`:277 if ($stats['lock']['unavailable'])`) is false here.

This is *deliberately* pinned by a test — `tests/Backup/BackupStalenessTest.php:283-284`:
```php
->expectsOutput('prune set=default {scanned:0, pruned:0}')
->assertExitCode(0);
```

**Operator sees:** a clean green prune line every night while a nightly prune is silently doing nothing because a backup happened to be in flight. There is no way to tell "nothing to prune" from "pruned nothing because it was locked" — and both exit 0. Compounded by: no confirmation, no `--force`, no `--dry-run` on a command that permanently deletes every chunk outside the newest manifest's keep-set (`Pruner.php:104 $vault->delete($name);`).

**Fix:** add an else-branch mirroring `:277-282` (`elseif (! $stats['lock']['acquired'])` → warn "prune SKIPPED: a backup of set=X is in flight"), and add `--dry-run`/`--force`.

---

### 5. FRICTION — `teleframe:backup prune` derives its lock key from the *manifest*, not the *config set id*
**`src/Laravel/Console/BackupCommand.php:265`, `src/Teleframe/Backup/Pruner.php:161-171`, `src/Teleframe/Backup/BackupRunner.php:145,314`**

`run` locks on the **config** set id (`BackupRunner.php:145 $setId = $setConfig['set']`, key at `:314 LOCK_KEY_PREFIX.$setId`). But `pruneAction` calls `Pruner::pruneReportingLock($vault, $keepHashes)` with **no** `$setId`, so `Pruner.php:161-171 setIdOf()` reads it from the manifest's `set` field and **falls back to `''`** when absent:
```php
return is_string($setId) ? $setId : '';   // Pruner.php:167
```

A manifest with no `set` key (a pre-`set` generation, a hand-built or foreign manifest, or any set renamed in config between run and prune) makes the prune lock `tg:backup:lock:` while every run locks `tg:backup:lock:default`. The two never exclude each other — which is the *entire* race the lock exists to prevent (`:268-273` comment states it). `BackupCommand` already has `$setId` in hand at `:251`; it is simply not passed.

**Operator sees:** nothing. Intermittent, unreproducible chunk loss after a rename.

**Fix:** `Pruner::pruneReportingLock($this->vault($setId), $keepHashes, $setId)` at `BackupCommand.php:265`.

---

### 6. FRICTION — `teleframe:backup run` never surfaces that it ran without the mutual-exclusion lock
**`src/Laravel/Console/BackupCommand.php:116-134`, `src/Teleframe/Backup/BackupRunner.php:301-307,161`**

`prune` prints its lock verdict to the console (`:277-282`). `run` does not — `runAction` (`:108-135`) has no equivalent. `BackupRunner::run` swallows the unavailable verdict into a PSR-3 `warn`:
```php
// BackupRunner.php:301-307
if ($connection === null) {
    self::warn(sprintf('per-set backup lock unavailable (no Redis-backed cache store); running WITHOUT the lock for set "%s"', $setId));
    return ['acquired' => false, 'unavailable' => true, 'token' => null];
}
```
and the engine binds `NullLogger` by default (`AGENTS.md`, *Logging seam*). `lockConnection()` returns null whenever the cache store is not Redis-backed — i.e. Laravel's own **`file` / `database` / `array` default** is enough to trigger it.

**Operator sees:** `backup set=default {uploaded:…}` + exit 0 while the lock is permanently absent; two overlapping cron backups of one set both write manifests, and prune's keep-set (derived from "the latest manifest") can then reference chunks a concurrent run has not uploaded.

**Fix:** have `BackupRunner::run` return the lock verdict alongside the stats and `runAction` `warn()` on `unavailable` exactly as `pruneAction` does at `:277-282`.

---

### 7. FRICTION — `teleframe:ingest` prints an error and can still exit 0
**`src/Laravel/Console/IngestCommand.php:47-49,54,83`**

```php
if (! $consumer->ensureGroup()) {
    $this->components->error('Could not create the Redis consumer group — check the Redis connection.');
}
// …no return…
```
`ensureGroup()` returns false for any non-`BUSYGROUP` throw (`IngestConsumer.php:230-240`). The command prints a red line and then proceeds; `--once` returns `self::SUCCESS` at `:54` and the loop returns `self::SUCCESS` at `:83`. When the follow-up `consumeOnce()` also fails the exception escapes uncaught (raw stack trace), but on any failure mode where the *read* succeeds — e.g. a Redis ACL that permits `XREADGROUP` but denies `XGROUP CREATE` against an already-existing group — the operator gets a red error line **and** a green exit 0.

**Untested:** `tests/Console/IngestCommandTest.php:185-196` `FakeIngestConsumer::ensureGroup()` only ever returns the `=== 'OK'` comparison, so the `false` branch has **zero** coverage.

**Fix:** `return self::FAILURE;` inside the `if` block; add a test double whose `ensureGroup()` returns false.

---

### 8. FRICTION — `teleframe:backup verify` prints a byte-identical line for full-integrity and keyless runs
**`src/Laravel/Console/BackupCommand.php:220-227` vs `:233-240`**

Both branches emit the same `verify set=… {checked:N, ok:N, missing:N, corrupt:N}` format string and `$this->line(...)`. Which one ran is not in the output. `Verifier.php:22-25` documents the gap the operator cannot see:

> *"A LEGACY manifest … gives a keyless reader nothing to compare against; those samples stay availability-only … full integrity for them is verifyWithKey()'s job."*

**Operator sees:** `verify set=default {checked:5, ok:5, missing:0, corrupt:0}` + exit 0 after a keyless run, and reads it as proof the backup decrypts. It only proves the chunks are *fetchable*. On a legacy manifest the `corrupt` counter is structurally always 0.

**Fix:** append a mode token to both lines (e.g. `{… , mode:keyed}` / `mode:availability-only`).

---

### 9. FRICTION — `restore` / `run` emit nothing at all for an unbounded operation
**`src/Laravel/Console/BackupCommand.php:116-134,204-208`**

`Restorer::restore` fetches every chunk of every file with no progress, no `--max`, no timeout, no signal handling (`Restorer.php:55-78`). `BackupRunner::run` does the same over the whole path set. Both print **zero** bytes until the end, then one summary line — so a multi-hour restore is indistinguishable from a hung one over SSH. (`verify` is bounded by `--sample`, default 5 — clean.)

**Fix:** emit a per-N-file progress line to STDERR from the command wrapper, and honour `--max`/`SIGINT` between chunks.

---

### 10. FRICTION — `teleframe:ingest:gate` watermark write is outside the try/catch
**`src/Laravel/Console/IngestGateCommand.php:82-83,93-95`**

`try` wraps only `:86`. `->make(PtsWatermark::class)` (`:82`), `->get()` (`:83`) and `->put()` (`:94`) are unguarded, so a Redis outage at persist time throws a raw stack trace *after* `MirrorChunkSync::sync` has already committed its rows to Postgres — the command dies half-applied. It does fail loudly (exit 1), so this is the mild end of the scale.

---

## CLEAN (checked, found honest)

- **Staleness** — `statusAction:298-374` is genuinely honest: no-manifest → FAILURE (`:307-317`), unparseable `created` → FAILURE (`:350-359`), over-bound → FAILURE (`:361-371`), and the age is *printed* in the same line. Default bound falls back to `DEFAULT_MAX_AGE_HOURS=24` rather than `0` (`:480-485`).
- **`verify` exit codes** — keyless `:242` (`missing>0 || ok<checked`) and keyed `:229` (`missing>0 || corrupt>0`) are both correct for their respective counter sets; `max(1, …)` at `:214` pre-empts `Verifier`'s `InvalidArgumentException`.
- **`prune` keep-set correctness** — `Pruner.php:135-150` maps plaintext→wire names via `wireNamesFor()` and does **not** swallow a mapping failure. The "compare plaintext to ciphertext and delete everything" footgun is correctly avoided.
- **`prune` idempotence** — `tests/Console/BackupCommandTest.php:227-233` proves a second prune is `{scanned:5, pruned:0}`; `delete()` is a no-op on absent names.
- **`run` idempotence** — `BackupCommandTest.php:123-129` proves a second run is `{uploaded:0, skipped:7}`. Lock-held `run` throws → FAILURE (`BackupRunner.php:153-159`), not a silent no-op.
- **Pre-flight guards on `run`** — `assertPathsConfigured:145-161` (empty `paths` → FAILURE, names the key), `assertVaultPersists:171-192` (memory driver refused unless explicitly acked, **and** warns on the console even when acked), `assertManifestSecretConfigured:508-527` (telegram driver without a config passphrase → FAILURE). These are genuinely good.
- **Passphrase handling** — never argv (`:62`), hidden prompt gated on `isInteractive() && hasTerminal()` (`:554`, `:565-572`) so cron can never block; unreadable `--passphrase-file` → FAILURE (`:546`). No secret is ever printed.
- **pcntl degradation** — `IngestCommand.php:91-93` guards on `function_exists('pcntl_signal') && function_exists('pcntl_async_signals')` and `:63-64` **warns** on the console when the loop is unbounded. Not silent. (Minor: with `--max=N` on a pcntl-less build the warning is suppressed — correct, the loop is bounded.)
- **Exception coverage** — `handle()` catches `RuntimeException` (`:100-104`) and `TelegramException extends RuntimeException`, so auth/network failures in `TelegramVault` are caught, not leaked as stack traces.
- **Time-dependent fixtures** — the decay class fixed in `ManifestHistoryTest.php` does **not** recur in this slice's tests. `tests/Backup/BackupStalenessTest.php:178` builds `created` **relatively** (`gmdate('c', time() - ($ageHours*self::HOUR))`); `IngestCommandTest.php:159` uses live `time()`. `IngestGateCommandTest.php:63,82` pin `1726000000` as message *data*, never compared to now — inert.
- **FAKE-GREEN** — `IngestGateCommandTest.php:106-107` asserts the actual DB rows (`tf_messages` count, `tf_chats.title`) in addition to the output string; `:128` asserts the real Redis hash. `BackupCommandTest.php` asserts exact counters *and* exit codes on both success and failure paths. The one real gap is #7 (uncovered `ensureGroup()===false`).
- **`--sample`** default 5 keeps `verify` bounded; `Verifier::sample` is `$n = min($sampleN, count($hashes))` — no over-read.

---

## NUGGETS

1. `teleframe:ingest:gate` prints `Integrity OK — full schema is correct for this chunk` **immediately after** listing the constructors it could not map — it fails only on FK clues, never on coverage clues.
2. The gate's watermark is written *before* its own failure check, so a failed gate re-run fetches a different chunk and the original failure becomes unreproducible; the docblock's "the daily daemon resumes where the gate left off" is also untrue — nothing but the gate reads `tg:pts:{id}`.
3. `restore` and `prune` both permanently destroy data with **no confirmation, no `--force` and no `--dry-run`** anywhere in the command, and `prune` prints an indistinguishable green `{scanned:0, pruned:0}` line when it skips because a backup holds the lock.
