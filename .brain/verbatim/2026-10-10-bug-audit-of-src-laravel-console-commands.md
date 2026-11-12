You are an L3 read-only bug-hunting subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES (violating any is a FAILURE):
- NEVER edit, create, stage, commit, revert, stash, or checkout ANY file. Read-only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- NEVER read `.env` contents.
- Bot tokens and session strings are CREDENTIALS: never print a real one. If you find one in code output, redact it in your report.
- Bound EVERY command with a timeout: `timeout -k 5 <secs> <cmd>` — use 10-40s for reads. Exit code 124 is a NAMED FAILURE to report, never a silent retry.
- Work in /home/me/Documents/projects/teleframe.

YOUR SLUG: src/Laravel/Console/ — every command under it (SuperviseCommand, BackfillCommand, DaemonCommand, TstoreCommand, VaultUseDefaultCommand, SchemaUpdateCommand, LoginCommand, RoutingModeCommand, RegenerateCommand, PollCommand, VaultListCommand, RelayCommand, VaultAddAppCommand, AppCommand, SchemaAuditCommand, ReindexSearchCommand, IngestGateCommand, IngestCommand, VaultAddAccountCommand, BackupCommand, DoctorCommand, CluesCommand, PassportCommand — note there are more than the 17 named in the project AGENTS.md; read the whole directory).

Read each command's full source. Hunt for REAL, REACHABLE defects in this priority order:

1. A command that EXITS 0 ON FAILURE — i.e. a failure path that returns success, or a try/catch that swallows an error and lets the command finish with exit code 0, so CI cannot detect failure. Also: `return self::SUCCESS` used on a path where work actually failed.
2. DESTRUCTIVE PATHS WITH NO CONFIRMATION — a command with an option like `--force`, `--purge`, `--delete`, `--drop`, `--overwrite`, `--reset`, or that truncates/overwrites/regenerates data, where the destructive branch runs with no confirmation prompt, or where the confirmation is non-interactive-safe (e.g. it prompts but then proceeds anyway when stdin is not a TTY, or the default is destructive).
3. LONG-RUNNING COMMANDS WITH NO SIGNAL HANDLING — commands that loop forever (`while (true)`), poll, supervise, or run as a daemon: DaemonCommand, PollCommand, SuperviseCommand, RelayCommand, BackfillCommand, TstoreCommand. Look for: no SIGTERM/SIGINT handling, so Ctrl-C / container stop leaves locks, half-written state, or leaked child processes; also unbounded loops with no sleep; also a lock file acquired and never released on the error/exit path.
4. ARGUMENTS ACCEPTED BUT NEVER VALIDATED — an argument or option passed straight into a filesystem path, a shell command, a SQL/DB query, an HTTP URL, or an array index. Look for `escapeshellarg`/`Process` misuse, path traversal via `..`, an id interpolated into a query or a filename without validation, a URL built by string concatenation from an option.
5. Also check: `src/Laravel/Console/` for any `preg_*()` call is ALLOWED here (not a finding). But DO check whether a `call()` into a service can throw an exception that escapes uncaught with a stack trace leaking a token, and whether any command prints a token/session string to stdout, into an exception message, or into a log line.

METHOD — this is the part that matters:
- For every candidate, build a CONCRETE failure scenario (exact command line or option combo, and what happens).
- Then TRY TO REFUTE it by reading further: is the failure caught by an outer handler? Does Laravel's Command base class convert it? Is there a gate upstream? Is the path actually reachable given the signature/options/defaults?
- Report a candidate as CONFIRMED only if you could not refute it. If you could not fully resolve it, report as SUSPECTED with your confidence and the exact refutation attempt you made.
- NEVER invent a defect. A class that merely looks suspicious without a reachable trigger is not a finding. "Looks odd but is guarded" belongs in RULES OUT, not findings.

BOUNDARIES OF YOUR SCOPE: another agent covers src/Teleframe/Vault, another covers Providers/Http/Stage, another covers Bot/BotMap/Identity/Notify. If you see a defect clearly outside src/Laravel/Console/, mention it in one line under "CROSS-BOUNDARY NOTES" but do not investigate it.

RETURN FORMAT — a numbered findings list. Each finding:
- SEVERITY (critical/high/medium/low) and CONFIDENCE (confirmed/suspected)
- `file:line`
- ONE-SENTENCE defect
- CONCRETE TRIGGER (the exact invocation/sequence)
- REFUTATION ATTEMPT (what you checked that could have made it a non-defect, and why it does/doesn't hold)
- A short REAL QUOTE of the offending code (redact any credential-looking literal)

Then a section "RULES OUT" listing what you checked and found CORRECT (be specific: file + what you verified), so the parent knows this ground was covered.

Be rigorous and honest. Fewer, real findings beat many speculative ones.

I'll start by reading the directory structure and then each command's source.

Let me verify several candidates against vendor code and the services they call.

Now let me verify the highest-value candidates. First, Laravel's `confirm()` in non-interactive mode:

Let me verify the key candidates.

Let me verify whether `pcntl_async_signals` is globally enabled inside artisan (which would refute a candidate about PollCommand).

Strong candidate found in DaemonCommand. Let me verify it rigorously.

Now let me verify the `tstore work` exit-code finding — does a failed job still count as "handled"?

Confirmed two real defects in DaemonCommand. Let me verify against the documented contract.

Both findings confirmed against docs. Now let me finish checking the remaining candidates.

I have enough verified material. Let me do a final confirmation on the RelayCommand `--once` path and the IngestGate clue-write ordering.

I have verified material. Let me do a final check on the RelayCommand `--once`/loop and lock-release paths.

I have verified enough material. Writing the report.

## FINDINGS

---

### 1. `teleframe:daemon --once` never exits — the flag is silently ignored outside `--ingest-only`
**SEVERITY: high · CONFIDENCE: confirmed**

`src/Laravel/Console/DaemonCommand.php:164` (and `:168`)

`$once` is read from the option and then used in exactly one place — `runIngestLoop($once)` — which is only reached under `--ingest-only`. In the default mode, `handle()` falls through to `$daemon->run()` at `:217`, and `Daemon::run()` has no tick bound at all.

**CONCRETE TRIGGER:** `php artisan teleframe:daemon --account=... ` → add `--once`. The command runs forever. In CI or a container entrypoint this is a hung job, not a one-shot cycle.

**REFUTATION ATTEMPT:** I grepped `Daemon.php` for any bound (`maxTicks|once|maxIterations|bound`) — zero hits; the loop is `while (! $this->shouldStop)` at `Daemon.php:178` with `shouldStop` settable only by signal. I also grepped every `$once` occurrence in `DaemonCommand.php` (lines 164, 168, 859, 886) — none reaches the default path. The published contract `docs/usage/integration.md:886` states plainly: *"`--once` (one supervision cycle per account, then exit)"*. The doc is right; the code is not. Not refuted.

```php
$once = $this->option('once');
$ingestOnly = $this->option('ingest-only');

if ($ingestOnly) {
    return $this->runIngestLoop($once);   // only consumer of $once
}
...
$exitCode = $daemon->run();                // unbounded, ignores $once
```

---

### 2. `--poll-only` is declared and documented but never read
**SEVERITY: medium · CONFIDENCE: confirmed**

`src/Laravel/Console/DaemonCommand.php:125`

The option appears in the signature and nowhere else. `grep -n 'option('` on the whole file returns only two hits — `--once` (`:164`) and `--ingest-only` (`:165`).

**CONCRETE TRIGGER:** `php artisan teleframe:daemon --poll-only`. The operator asked to skip ingest and run only the poller. The command instead runs the default mode, which — per its own docblock at `:531-541` and `docs/usage/integration.md:812` — drains the bus on every rotation. The documented split-host deployment (`docs/usage/integration.md:967`: *"run the poll side with `teleframe:daemon --poll-only`"*) silently double-drains against the ingest host.

**REFUTATION ATTEMPT:** I checked whether `--poll-only` might be handled downstream in `Daemon` or via config rather than the option — `Daemon.php` never receives CLI options, and the option string appears exactly once in the file, in the signature. I checked tests: `grep -rn 'poll-only' tests/` returns zero hits, so no test pins the behaviour either way. Not refuted.

```php
{--poll-only : Skip ingest, run only the polling supervisor}';
// ... and nowhere else in the file
```

---

### 3. `teleframe:relay` exits 0 when every listener dies from a fatal pass error
**SEVERITY: medium · CONFIDENCE: suspected**

`src/Laravel/Console/RelayCommand.php:274-286`

The loop treats "listener returned false" as "listener was stopped", and returns `self::SUCCESS`. But `RelayListener::runPass()` returns `false` on two distinct conditions: a clean `stop()`, and an uncaught `Throwable` from `serveOnce` (`RelayListener.php:65-70`).

**CONCRETE TRIGGER:** a listener whose `serveOnce` throws something outside its internal `Obfuscated2Exception|RuntimeException` catch (e.g. a `TypeError` on a closed stream resource after the listen socket is reaped). `runPass()` returns false, `$alive` stays false, the loop breaks, and the command prints `Relay terminal stopped.` and exits **0** — indistinguishable from a graceful Ctrl-C shutdown to any supervisor reading the exit code.

**REFUTATION ATTEMPT:** I tried hard to refute this and it partially survives. `RelayServer::serveOnce` catches `Obfuscated2Exception|RuntimeException` internally (`RelayServer.php:199`) and `stream_socket_accept` failures return early rather than throw — so the common failure modes do NOT reach `runPass`'s catch. That narrows reachability substantially, which is why this is *suspected* not confirmed. I could not construct a guaranteed-reachable trigger from the code alone, only a plausible one. The error is also not fully silent: `RelayListener` logs via `$this->logger?->error(...)`, and Laravel's container does bind `Psr\Log\LoggerInterface`, so it would normally reach the host log — but the *exit code* remains 0 regardless. Reported for the exit-code defect only, not for silence.

---

### 4. `teleframe:tstore work` reports success and exits 0 when every upload job failed
**SEVERITY: medium · CONFIDENCE: confirmed**

`src/Laravel/Console/TstoreCommand.php:379-382`

`AmqpUploadQueue::consume()` counts a job as handled even when the handler threw: the catch calls `dispose()` (republish to the main queue, or dead-letter after `MAX_ATTEMPTS`) and execution falls through to `$queue->ack(...)` then `$handled++` (`AmqpUploadQueue.php:129-140`). The count it returns therefore means "jobs dequeued", not "jobs succeeded".

**CONCRETE TRIGGER:** `php artisan teleframe:tstore work --max=10` against a revoked session. All 10 jobs fail, all 10 are dead-lettered. Output: `Drained 10 upload job(s).` and exit code **0**. A CI gate or monitoring check on this command's exit code sees a green run that uploaded nothing.

**REFUTATION ATTEMPT:** I checked whether `dispose()` re-throws on failure so the error would escape to `handle()`'s `catch (RuntimeException)` → `FAILURE`. It does re-throw, but only in the narrow case where the *republish itself* fails (broker gone, `AmqpUploadQueue.php:169`). An ordinary per-job failure — the common case, a revoked key or a bad passphrase — is fully absorbed. I checked `handle()`'s catch: it is `RuntimeException` only, and the queue never lets one out. I checked the sync driver: `SyncUploadQueue::consume()` returns 0 and `isAsync()` is false, so `work` short-circuits — not affected. Not refuted.

```php
$handled = $queue->consume(static fn (array $payload): mixed => $service->putFromJob($payload), $max);
$this->info("Drained {$handled} upload job(s).");

return self::SUCCESS;
```

---

### 5. `teleframe:login` prints a slice of the auth key to stdout unconditionally, contradicting its own `--show-session` gate
**SEVERITY: medium · CONFIDENCE: confirmed**

`src/Laravel/Console/LoginCommand.php:294`

The results table prints `substr($sessionString, 0, 24)` **before** the `--show-session` check at `:307`, so it is emitted on every single login.

**CONCRETE TRIGGER:** `php artisan teleframe:login` (any path), piped to `tee login.log` or run in CI. I decoded the shape empirically: `exportString()` is `base64("dcId:base64(authKey):userId:delta:salt")`, so the first 24 base64 chars decode to `"2:" + 16 chars of base64(authKey)` = **the first 12 raw bytes of the 256-byte auth key**, plus the DC id. The trailing `substr($sessionString, -12)` additionally decodes to the user id and salt.

**REFUTATION ATTEMPT:** I checked whether 12 of 256 bytes is enough to reconstruct a session — it is not, so this is a partial disclosure, not account takeover, and I am not claiming it is. What makes it a defect is the direct contradiction: the docblock at `:298-306` states the session string *"used to be echoed unconditionally BEFORE the .env/vault prompt… It is now shown only behind an explicit `--show-session` opt-in"*, and `tests/`/the file's own contract treat a session string as a credential. Credential material on stdout lands in CI logs and scrollback regardless of the gate. The gate is real but placed after the leak. Not refuted.

```php
['Session String', substr($sessionString, 0, 24).'...'.substr($sessionString, -12)],
// ... then, later:
if ($this->option('show-session')) {
```

---

### 6. `teleframe:ingest:gate` crashes on an unmigrated `tf_ingest_clues`, unlike the two sibling recording surfaces
**SEVERITY: medium · CONFIDENCE: confirmed**

`src/Laravel/Console/IngestGateCommand.php:110-115`

`TfIngestClue::recordReport()` is called with no `try`/`catch`. Its insert (`TfIngestClue.php:137`) is unguarded. The other two recording surfaces deliberately swallow exactly this: `BackfillCommand::recordClues()` catches `QueryException` (`:945`), and `CluesCommand`'s docblock names both as precedent (`CluesCommand.php:171`: *"The two other recording surfaces already swallow this same table's absence for the same reason"*). This command is the third surface and does not.

**CONCRETE TRIGGER:** a host that has run `teleframe:ingest` but not the `2026_10_02_000500_create_tf_ingest_clues_table` migration. `teleframe:ingest:gate <account>` performs the full chunk sync — committing mirror rows — and *then* throws an uncaught `QueryException` on the clue insert.

**REFUTATION ATTEMPT:** I checked whether an outer handler catches it: `handle()` wraps only `$sync->sync()` in try/catch (`:96-102`); the `recordReport` call is outside it and outside any catch, so it escapes to the console kernel. I checked whether the call is a no-op when there are no clues — `recordReport` returns early at `TfIngestClue.php:133` if `$rows === []`, so this only fires on a run that actually produced clues, which is exactly the run where it matters. Note this is **not** an exit-0 bug — the uncaught exception yields a non-zero exit — but it is a crash where the codebase's stated contract is a warning, and it fires *after* the work has already been committed. Not refuted.

---

### 7. `teleframe:login` exits 0 after discarding the session it just created
**SEVERITY: low · CONFIDENCE: suspected**

`src/Laravel/Console/LoginCommand.php:317-326`

If the operator declines the `.env` prompt **and** `--account` was not supplied (or named an unknown label, so `storeSessionInVault()` returned false at `:384`), the freshly-minted auth key exists nowhere. The command warns in prose and then `return self::SUCCESS;`.

**CONCRETE TRIGGER:** `php artisan teleframe:login --phone=...` interactively, answer `n` at the save prompt. The credential is unrecoverable and the shell reports success.

**REFUTATION ATTEMPT:** I could not fully refute this, which is why it is *suspected*. Against it: the operator was explicitly told, in two separate `$this->line()` calls, that the session is lost; and in non-interactive mode `confirm()` returns its default, which `:313` sets to `true`, so a cron/CI run saves automatically and never hits this branch. So the only reachable trigger requires a deliberate interactive "no" — at which point exit 0 arguably reflects the user's own choice. I report it because a lost auth key is a materially worse outcome than a non-zero exit, but I do not claim the operator was misled.

---

## RULES OUT

Ground covered, verified correct — no finding:

- **`IngestCommand`** (`src/Laravel/Console/IngestCommand.php`): the priority-1 shape is explicitly closed. `ensureGroup()` failure returns `self::FAILURE` at `:74-78` with a comment naming the exact false-success this pass removed (`:69-73`). The daemon loop honours SIGTERM/SIGINT via `installSignalHandlers()` (`:118-132`), has a 100 ms idle backoff (`:102`), and `--max` bounds it on hosts without pcntl (`:92-94`). Correct.

- **`SuperviseCommand`** (`SuperviseCommand.php`): unknown `--process` names throw `UnknownProcessException` → `self::FAILURE` (`:64-68`); an empty spec set also fails loudly (`:70-76`). SIGINT+SIGTERM are handled (`:280-292`) and `$supervisor->stop()` runs on the normal exit path (`:113`). `--status` correctly registers specs before reading the report (`:90-92`). Correct.

- **`BackfillCommand`** (`BackfillCommand.php`): the priority-1 false-success is closed — a writer that refused a batch is collected into `$ingestFailures` and forces `self::FAILURE` (`:881-893`), with a comment at `:710-719` naming the exact defect. Unresolvable peers are refused before any request is spent (`:213-234`). An unbound cursor-store seam throws loudly rather than silently degrading (`:1499-1508`). `--restart` forgets cursors only for terminal peers and re-queues everything else (`:655-674`). The `while(true)` crawl is bounded by `--budget`, by `FetchQueue` drain, and by an absolute `1_000_000`-sweep guard (`:865-867`). No signal handling, but it is a bounded on-purpose crawl (documented as such at `docs/usage/integration.md`), not a daemon — correct for its class.

- **`CluesCommand`** (`CluesCommand.php`): returns `self::FAILURE` whenever any clue is recorded (`:239`), `self::SUCCESS` only on the empty control half (`:192`). `--since` is parsed via `date_create_immutable` and returns a distinct `false` sentinel so an unparseable date cannot silently widen the scope to all-time (`:151-155`, `:336-347`) — the docblock at `:329-334` names this exact trap. Both `QueryException` and bare `Throwable` are caught (`:166-181`). `--account` is rejected when `<= 0` (`:143-147`). Correct.

- **`BackupCommand`** (`BackupCommand.php`): the priority-1 shape is closed — `status` fails on a missing manifest (`:307-317`), on an unreadable `created` (`:350-359`), and on staleness over the bound (`:361-371`). The volatile `memory` vault is refused unless explicitly acknowledged (`:171-192`). The manifest-index secret is asserted for every durable driver (`:519-539`). Passphrases come from env / `--passphrase-file` / a **hidden** prompt, never argv (`:547-574`), and the hidden prompt is gated on `isInteractive() && stream_isatty(STDIN)` so cron never blocks (`:566`). `Pruner::pruneReportingLock` releases the Redis lock in a `finally` (`:110-114`) and the Redis-unavailable degradation is surfaced on the console, not just the swallowed PSR-3 warning (`:277-282`). Correct.

- **`TstoreCommand` destructive paths**: `--prune=0` (delete every backup run in the bucket) is refused unless `--force` is also passed (`:524-532`), with a comment recording the original one-flag-away defect. `--prune` is digit-validated (`:511-515`). `pruneRuns` consults the post-rights guard before any delete (`:562-566`). `publish` validates the peer JSON shape and the `inputPeer*` discriminator before any wire call (`:248-266`) and validates the message id with `ctype_digit` (`:211-215`). Object passphrases follow the same env → file → hidden-TTY ladder as `BackupCommand`, never argv (`:770-791`). `--every-prune` / `--every-sweep` reject non-positive cadences (`:439-445`). Correct, apart from finding #4 above.

- **`RestoreCommand` path safety** (called from `BackupCommand::restoreAction`): `Restorer::restore()` validates every manifest path for absolute paths, NUL bytes and `..` segments *before* touching the vault or filesystem (`Restorer.php:44-49`, `:86-99`), and re-checks each path component with `is_link()` before any `mkdir` so a planted symlink cannot steer a write outside the target (`:102-127`). Restored files are chmod 0600. Correct — the `--target=` argument cannot be used for traversal.

- **`RoutingModeCommand`** (`RoutingModeCommand.php`): the account-wide catch-all `(0,0)` peer requires an explicit `--account-wide` (`:156-166`), `--peer` and `--peer-id` must be given together (`:168-173`), `--peer` is range-checked to 1-3 (`:182-186`) and `--peer-id` to a positive int (`:188-192`). `--mode` is allow-listed against the two model constants (`:57-61`). A hot-reload failure is caught, the DB row state is re-read to say whether the write landed, and the command exits `self::FAILURE` (`:102-116`). A resolved-vs-requested mode mismatch also returns `self::FAILURE` (`:133-137`). Correct.

- **`IngestGateCommand`** (`IngestGateCommand.php`): all four clue buckets gate, not just `fkClues` (`:201-206`) — the comment at `:195-200` records the exact defect where coverage clues printed and were then forgiven under "Integrity OK". The watermark is persisted only *after* the verdict (`:247-255`), with the reason it used to be written before it stated at `:247-252`. `--only` correctly suppresses persistence. The `unmappedClues`-alone case fails the run but advances the cursor, and says why in both the code and the output (`:221-244`). `account <= 0` is rejected (`:69-73`). Correct, apart from finding #6.

- **`RegenerateCommand`** / **`SchemaUpdateCommand`** / **`SchemaAuditCommand`**: `--schemas` / `--out` are operator-supplied dev-tool paths passed to a generator, not request-derived input; `SchemaAuditCommand::runProcess()` uses `proc_open` with an **array** command (`:345-350`), so there is no shell and no `escapeshellarg` misuse anywhere in the directory. `schema-update` writes via a temp file renamed only on success, so a failed fetch cannot damage committed sources (`:51-62`), and aborts non-zero on any fetch failure (`:64-68`). `--dry-run` regenerates into a `sys_get_temp_dir()` scratch dir (`:80`). `SchemaRegenerator` gates the destructive `wipe()` three ways before it runs — ctor-drift ratio, and two `gateMirrorCoverage()` refusals for a degenerate shape / model shortfall / on-disk surplus (`:551-601`) — and `--force` is required to bypass the drift gate (`RegenerateCommand.php:16`). `removeTree()` is shell-free and unlinks symlinks rather than traversing them (`:624-647`). Correct.

- **`SchemaAuditCommand`**: exits 1 on any method or layer difference, 0 otherwise (`:65-68`), and returns 1 when regeneration fails (`:44-49`). Correct.

- **`ReindexSearchCommand`**: `--batch` is floored at 1 (`:87`) and the account argument is only cast to int with no injection surface (the value reaches Eloquent's parameter binding, never string-concatenated SQL). It is a rebuild-from-truth operation and the docblock states that explicitly (`:57-63`). Correct.

- **Credential printing audit** across the whole directory: `PollCommand` prints only update summaries — no token. `VaultListCommand` selects an explicit column list and never reads `bot_token` or `session` (`:26`, `:39-42`, `:55`) — labels and revocation state only, as documented. `DoctorCommand` reads the stored session to probe it but prints only `strlen($session->authKey)`-style facts via `clientForStoredSession()`, never the string (`:188-200`). `PassportCommand::nonceProbe()` deliberately never prints the nonce value and asserts only its length (`:132-138`); `import` reads the authorization bytes from STDIN or `--file`, never argv (`:256-289`), and the docblock at `:171-179` states why. `AppCommand` defaults to a value-free structural description of the call result (`describe()`, `:203-227`) and gates the raw payload behind `--raw`. `LoginCommand` is the sole exception — finding #5.

- **`preg_*` usage**: allowed in this directory per the repo contract; not treated as a finding, and none found here is a security-relevant pattern.

## CROSS-BOUNDARY NOTES

- `src/Teleframe/Daemon/RelayListener.php:65-70` — `runPass()` conflates "stopped" with "threw", which is what makes RelayCommand's exit code wrong (finding #3). The fix belongs in the listener or requires the command to distinguish the two; out of my scope, flagged only.
- `src/Teleframe/Store/Queue/AmqpUploadQueue.php:129-140` — `consume()` increments `$handled` on the failure path too. Root cause of finding #4; the console cannot distinguish success from failure with the current contract shape.
