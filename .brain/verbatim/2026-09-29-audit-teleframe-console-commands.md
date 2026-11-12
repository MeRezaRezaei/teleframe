You are a LEVEL 2 (L2) read-only audit subagent. L2 OWES: exactly the narrow audit described below, returning a findings list. L2 MUST NOT: re-plan, widen scope, edit any file, apply fixes, run the full test suite, spawn further subagents, or touch files outside the ones named.

REPO: /home/me/Documents/projects/teleframe (PHP/Laravel package "teleframe"). READ-ONLY AUDIT. You produce a report; you change nothing.

YOUR SLICE — 4 console commands (all in src/Laravel/Console/):
  1. BackupCommand.php    (teleframe:backup)
  2. PassportCommand.php  (teleframe:* passport — find the real signature)
  3. RoutingModeCommand.php (teleframe:* routing mode — find the real signature)
  4. RelayCommand.php    (teleframe:relay)

ALREADY-FIXED — do NOT report these as findings (they were fixed in recent commits):
  - backup stale status, generation history / `restorable`, and the prune lock warning
  - routing existence/registration handling
  - host-install recognition of the routing command
  - anything about the `teleframe.backup.scheduled` opt-in config

WHAT COUNTS AS A FINDING (in priority order):
  1. "REPORTS SUCCESS BUT DID NOTHING" — exits 0 and prints a success line while doing no work, silently no-oping, or swallowing the failure that caused the no-op. (Especially: `prune`/`restore`/`list` that finds nothing and still says "done"; a backup that reports a path it never wrote.)
  2. REGISTRATION DRIFT — a `$signature` in your slice not registered by any provider `$this->commands([...])` list, or a registered name with no matching signature. (Report raw facts only; another slice does the full bidirectional table.)
  3. WRONG EXIT CODES — inverted codes, or a caught exception still exiting 0.
  4. IDEMPOTENCE — a second identical run breaks, duplicates, or corrupts state. For backup/prune/restore this matters most: a second prune, a restore over an existing vault, a re-run of a migration step.
  5. BLOCKING — an unbounded sleep/poll loop, a synchronous network call, or a stream read that can hang with no timeout and no signal handling.
  6. MISLEADING OUTPUT — output that does not match what happened: "restored" on a partial restore, "pruned N" when N files remain, a table that silently truncates, a count that excludes failures.
  7. TIME BOMBS — `now()`/`today()`/`Carbon::now()`/date math compared against a hardcoded date, or a retention/expiry branch that only works inside a time window. Inspect src/Teleframe/Backup/ and tests/Backup/ closely for remaining instances.
  8. SIGNAL HANDLING — SIGINT/SIGTERM ignored so Ctrl-C leaves a lock file, a partial archive, or a half-restored vault.
  9. FAKE-GREEN TESTS — a test in tests/Backup/ or tests/ asserting a command works without exercising the path it claims to cover (e.g. a fake filesystem double that makes a destructive path look safe).

METHOD (follow this order):
  1. From /home/me/Documents/projects/teleframe run a focused knowledge-graph query per command, e.g.
     `timeout -k 5 60 graphify query "how is the teleframe:backup command registered, wired and tested?"`
     Uses graphify-out/graph.json, read-only. If graphify is unavailable or returns nothing, say so and fall back to grep/read — do not stall.
  2. Read each command file fully, plus the classes it delegates to (Relay pipeline/terminal, Backup vault, routing-mode helpers).
  3. Grep for each signature's registration across src/ (providers use `$this->commands([...])`).
  4. Locate and read the corresponding tests (tests/ mirrors src by coverage area, flat under tests/; Control suites nest under tests/Teleframe/Control/).
  5. Prefer a real `grep -n` proof over recollection. Never invent a line number.

CONSTRAINTS:
  - EVERY shell command must be wrapped in a real timeout: `timeout -k 5 <seconds> <cmd>`, sized to the real expected duration. Exit 124 is a reportable named failure, not something to retry silently.
  - Do NOT read `.env` or any file that may contain session strings/credentials. Never echo a credential value; if a line is credential-shaped, redact the VALUE and keep the line number plus surrounding code.
  - Do NOT run the console commands themselves, no servers, no Docker, no background processes, no long-running relay.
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

I'll start with graphify queries and reading the command files.

Audit complete.

## FINDINGS

**1.**
SEVERITY: HIGH
FILE:LINE: src/Laravel/Console/BackupCommand.php:277-286
CATEGORY: REPORTS SUCCESS BUT DID NOTHING
EVIDENCE:
```
265:        $stats = Pruner::pruneReportingLock($vault, $keepHashes);
277:        if ($stats['lock']['unavailable']) {
284:        $this->line(sprintf('prune set=%s {scanned:%d, pruned:%d}', $setId, $prune['scanned'], $prune['pruned']));
286:        return self::SUCCESS;
```
with `src/Teleframe/Backup/Pruner.php:83-85`:
```
83:        if (! $lock['acquired'] && ! $lock['unavailable']) {
84:            return ['stats' => ['scanned' => 0, 'pruned' => 0], 'lock' => $verdict];
85:        }
```
TRIGGER: An in-flight backup (or a stale lock within `BackupRunner::LOCK_TTL_SECONDS` = 14400 s) holds `tg:backup:lock:<set>` when `teleframe:backup prune` runs. Only the `unavailable` branch is warned; the `held` branch is not.
SEEN: `prune set=default {scanned:0, pruned:0}`, exit 0, no warning at all.
IMPACT: A cron prune that skipped the entire set for 4 hours reads as a clean pass — chunk GC silently never runs and the operator has no signal.
MINIMAL FIX: Add an `elseif (! $stats['lock']['acquired'])` branch warning "prune SKIPPED — set lock held (backup in flight or stale lock < 14400 s)" (optionally returning FAILURE).

**2.**
SEVERITY: HIGH
FILE:LINE: src/Laravel/Console/PassportCommand.php:142-146
CATEGORY: REPORTS SUCCESS BUT DID NOTHING
EVIDENCE:
```
142:        $this->nonces()->clear(''); // whole-registry sweep contract (the interface clear() is per-nonce; the PSR-16 prefix sweep is wave-2 polish)
144:        $this->info('Nonce registry flushed (clear("") sweep — ...).');
146:        return self::SUCCESS;
```
`src/Teleframe/Passport/CacheNonceRegistry.php:90-93` + `:107-110`:
```
 90:    public function clear(string $nonce): void
 92:        $this->store->delete($this->key($nonce));
109:        return $this->keyPrefix.$nonce;
```
TRIGGER: `teleframe.passport.nonce_store` set (the durable PSR-16 production posture), then `php artisan teleframe:passport flush`.
SEEN: `Nonce registry flushed (clear("") sweep ...).`, exit 0; the only key deleted is the literal `teleframe.passport.nonce.` — no issued nonce is ever removed.
IMPACT: The one operator tool for clearing nonces is a no-op in the only configuration where nonces outlive the process; it looks like it worked.
MINIMAL FIX: Either implement a real prefix sweep on the registry (new `clearAll()` on `NonceRegistry`, implemented in `CacheNonceRegistry` via the store's prefix/`flush` where available) or make `flush` refuse with FAILURE when the bound registry is not the memory one.

**3.**
SEVERITY: MEDIUM
FILE:LINE: tests/Passport/PassportCommandTest.php:382-388
CATEGORY: FAKE-GREEN TESTS
EVIDENCE:
```
382:    public function test_flush_returns_success(): void
384:        $exit = Artisan::call('teleframe:passport', ['action' => 'flush']);
388:        self::assertStringContainsString('Nonce registry flushed', $out);
```
TRIGGER: The suite runs with the default memory registry (no `nonce_store`), where `clear('')` genuinely has nothing to delete, so the destructive path is never exercised.
SEEN: Test passes; no assertion that any nonce was actually removed, on either registry.
IMPACT: Pins the no-op as correct behaviour — a green test guarding a command that does nothing on the durable registry.
MINIMAL FIX: Issue a real nonce through the bound `CacheNonceRegistry`, run `flush`, and assert the key is gone (or that `flush` refuses).

**4.**
SEVERITY: MEDIUM
FILE:LINE: src/Laravel/Console/BackupCommand.php:232-242
CATEGORY: REPORTS SUCCESS BUT DID NOTHING
EVIDENCE:
```
232:        $result = Verifier::verify($vault, $sample);
242:        return $result['missing'] > 0 || $result['ok'] < $result['checked'] ? self::FAILURE : self::SUCCESS;
```
`src/Teleframe/Backup/Verifier.php` `sample()` returns `hashes => []` when `chunk_hashes` is empty.
TRIGGER: A configured `paths` list that resolves to zero files (empty/missing directory). `assertPathsConfigured` (BackupCommand.php:145) only checks the paths list is non-empty, not that it matches anything; `BackupRunner` writes a manifest with `files:0, chunk_hashes:[]`.
SEEN: `verify set=default {checked:0, ok:0, missing:0, corrupt:0}`, exit 0 — and `status` on the same set also exits 0 (`files:0`, age fresh).
IMPACT: A backup set that has been capturing nothing reports fully green on both `status` and `verify`.
MINIMAL FIX: Return FAILURE (and say so) when `$result['checked'] === 0`.

**5.**
SEVERITY: MEDIUM
FILE:LINE: src/Laravel/Console/RelayCommand.php:253-259, 274-286
CATEGORY: REPORTS SUCCESS BUT DID NOTHING
EVIDENCE:
```
253:        if ($this->option('once')) {
255:                $listener->runPass();
258:            return self::SUCCESS;
274:        while (true) {
277:                $alive = $listener->runPass() || $alive;
284:        $this->components->info('Relay terminal stopped.');
286:        return self::SUCCESS;
```
`src/Teleframe/Daemon/RelayListener.php:62-68` catches `Throwable` and returns `false`.
TRIGGER: `serveOnce()` throws (upstream resolver failure inside a path that escapes, a `listen()` re-bind, a fatal transport error). Every listener failing makes `$alive` false, breaking the loop; in `--once` the return value is discarded entirely.
SEEN: `Relay terminal stopped.` and exit 0, or `--once` exit 0 with no pass performed — indistinguishable from a clean run.
IMPACT: A crash-looping relay daemon exits 0 and a supervisor reading the exit code sees success.
MINIMAL FIX: Track whether any pass returned true; when zero passes ever succeeded, print the listener error and return FAILURE.

**6.**
SEVERITY: MEDIUM
FILE:LINE: src/Laravel/Console/RelayCommand.php:125, 226
CATEGORY: MISLEADING OUTPUT
EVIDENCE:
```
125:        $portBase = (int) ($config['port_base'] ?? 0);
226:            $port = (int) ($account['port'] ?? $portBase + $index);
```
Config doc, `src/Laravel/config/teleframe.php:239-240`: `'port_base': ... 0 = ephemeral (each listener binds a free port)` (repeated in `docs/usage/integration.md:265`).
TRIGGER: `port_base` left at its default `0` with two or more configured accounts and no per-account `port`. Index 0 binds port 0 (ephemeral, correct); index 1 tries port 1, index 2 port 2, etc.
SEEN: The banner prints `listener 127.0.0.1:1` (and `:2`…). Running as root those privileged ports actually bind; as a non-root user the second listener fails with `Relay listener failed to bind` and the whole command exits 1.
IMPACT: The documented default is wrong for every multi-account host: either an unrelated privileged port is bound or the relay refuses to start with a confusing bind error.
MINIMAL FIX: When `$port === 0`, pass `0` for every listener (bind each ephemerally) and read back the real port via `stream_socket_get_name` for the banner line.

**7.**
SEVERITY: MEDIUM
FILE:LINE: src/Laravel/Console/PassportCommand.php:256
CATEGORY: BLOCKING
EVIDENCE:
```
256:        $raw = $file === '' ? (string) file_get_contents('php://stdin') : (string) @file_get_contents($file);
```
TRIGGER: `php artisan teleframe:passport import --user=1` from an interactive terminal with no `--file` and no pipe on STDIN.
SEEN: The process hangs silently at an invisible prompt until the operator types Ctrl-D; no prompt, no timeout, and the read is unconditional (it runs before any interactivity check, unlike `passwordIfAsked()` at :299 which does guard on `$this->input->isInteractive()`).
IMPACT: An operator following the docs with `--user=` and no pipe sees an unresponsive command.
MINIMAL FIX: When `$file === ''` and `$this->input->isInteractive()`, print an explicit "paste the authorization JSON, then Ctrl-D" line before reading (or read a hidden line via `$this->secret()`-style prompt).

**8.**
SEVERITY: MEDIUM
FILE:LINE: src/Laravel/Console/BackupCommand.php:71-105 (whole command; no signal handling)
CATEGORY: SIGNAL HANDLING
EVIDENCE:
`grep -n "pcntl" src/Laravel/Console/BackupCommand.php src/Teleframe/Backup/BackupRunner.php` → no matches. Compare `RelayCommand.php:267-271`, which does register handlers. `BackupRunner.php:57-58`:
```
57:    /** Crash-safe lock TTL: a holder that dies without releasing wedges the set for at most this long. */
58:    private const LOCK_TTL_SECONDS = 14400;
```
TRIGGER: Ctrl-C / SIGTERM during `teleframe:backup run` (the long-running cron action) after `acquireSetLock` succeeds. The `finally` at `BackupRunner.php:231-234` never runs because the process is killed.
SEEN: `tg:backup:lock:<set>` stays set for up to 4 hours; every subsequent `run` fails with `backup set "default" is already locked — another backup is in flight, or a stale lock within 14400 s`, and every `prune` in that window silently no-ops (see finding 1).
IMPACT: One Ctrl-C wedges a backup set for four hours with two independent symptoms, one of them invisible.
MINIMAL FIX: Register SIGINT/SIGTERM handlers in `BackupCommand` (guarded by `function_exists('pcntl_async_signals')`, as `RelayCommand` does) that release the set lock and exit non-zero; or lower the TTL and report the lock age.

---

## NOT-FINDINGS

- `verify` keyless branch (`BackupCommand.php:242`) — correctly treats `corrupt` as failure via `ok < checked`; the `checked === 0` hole is reported separately (finding 4), not double-counted.
- `verifyWithKey` branch (`:229`) — returns FAILURE on `missing` or `corrupt`; correct.
- `prune` second run — `InMemoryVault::delete` (`src/Teleframe/Backup/InMemoryVault.php:271-278`) filters by name and is idempotent; pinned by `tests/Backup/PrunerTest.php:57-66`.
- `restore` over an existing target — `Restorer::assertWriteTargetSafe` (`src/Teleframe/Backup/Restorer.php:109-128`) rejects symlinked path components and directory/file collisions; plain-file overwrite is intentional and idempotent.
- Prune lock TTL is bounded (14400 s) rather than permanent, so a crashed prune is self-healing — not an unbounded-wedge finding.
- Registration drift — all four are registered: `TeleframeServiceProvider.php:843,845,847` (Backup, Relay, RoutingMode) and `PassportServiceProvider.php:103` (Passport), the latter via `composer.json:145`. `bin/prove-host-install.php:95,105,108,110` asserts all four names. No orphans either way.
- Time bombs — `grep -rn "now()\|today()\|Carbon::\|2025-\|2026-" src/Teleframe/Backup/` returns only a comment; `BackupStalenessTest.php:178` builds fixtures as `gmdate('c', time() - $ageHours*3600)`, relative not hardcoded. `ManifestHistoryTest.php:196-253` hardcodes `2026-09-26/27` but only to order generations in `listManifests`, never compared against now.
- Zero-regex — no `preg_*` in any of the four commands or in `src/Teleframe/Backup/**` (grep exit 1); `Pruner::isChunkName` and `Restorer::assertSafeRelativePath` use `strlen`/`strspn`/`str_contains`/`explode`.
- `RoutingModeCommand` — write is `updateOrCreate` (idempotent), `--dry-run` returns SUCCESS having printed `dry run — nothing written.`, account-wide requires `--account-wide`, and a post-write resolver mismatch returns FAILURE. No findings.
- `RoutingModeCommand.php:102-116` — the catch inspects the DB row after a failed hot reload and says so; that is loud, not swallowed.
- `PassportCommand::seamRows` (`:152-165`) catches per-seam `Throwable` and prints `ERROR <class>: <msg>` into the table — visible, not silenced.
- `PassportCommand::import` (`:193-233`) never echoes the authorization bytes or the 2FA password, and retries through `PasswordConfirmer` with a hidden prompt; a blank password returns FAILURE, never a silent pass.
- `RelayCommand` W-10 guard (`:133-139`) and `RelayServer::listen` (`:136-140`) both refuse a non-loopback bind without `TF_RELAY_TCP_SECRET`; the vault-terminal RSA key floor (`ServerDhHandshake::MIN_RELAY_RSA_BITS`, `:172-176`) is checked before any socket binds.
- `RelayListener::runPass` uses a 0.5 s accept tick, so the relay's `while(true)` is not an unbounded blocking accept.

---

## RAN

```
timeout -k 5 60  graphify query "how is the teleframe:backup command registered, wired and tested?"
timeout -k 5 30  wc -l src/Laravel/Console/{BackupCommand,PassportCommand,RoutingModeCommand,RelayCommand}.php
timeout -k 5 30  grep -rn "BackupCommand\|PassportCommand\|RoutingModeCommand\|RelayCommand" src/ --include=*.php
timeout -k 5 30  grep -rn "teleframe:backup\|teleframe:passport\|teleframe:routing\|teleframe:relay" src/ bin/
timeout -k 5 30  sed -n '835,880p' src/Laravel/Providers/TeleframeServiceProvider.php
timeout -k 5 20  sed -n '95,115p' src/Laravel/PassportServiceProvider.php
timeout -k 5 30  ls src/Teleframe/Backup/ ; grep -rn "now()|today()|Carbon::|2025-|2026-|strtotime|time()" src/Teleframe/Backup/
timeout -k 5 30  cat -n src/Teleframe/Backup/Restorer.php
timeout -k 5 30  cat -n src/Teleframe/Backup/Pruner.php | head -120
timeout -k 5 30  sed -n '120,230p' src/Teleframe/Backup/Verifier.php
timeout -k 5 30  grep -n "runPass|listenSocket|stop|stream_select|usleep|sleep(" src/Teleframe/Daemon/RelayListener.php src/Core/MTProto/Transport/RelayServer.php
timeout -k 5 30  grep -n "acquireSetLock|releaseSetLock|LOCK_KEY_PREFIX" -A25 src/Teleframe/Backup/BackupRunner.php
timeout -k 5 30  grep -rn "PassportCommand|RoutingModeCommand|RelayCommand|teleframe:routing|teleframe:relay|teleframe:passport" tests/
timeout -k 5 30  grep -n "prune|lock|acquireSetLock" tests/Backup/PrunerTest.php tests/Backup/PrunePaginationTest.php
timeout -k 5 30  grep -n "public function test|->assert" tests/Laravel/Console/RelayCommandTest.php
timeout -k 5 30  grep -n "runPass|listenSocket|function stop" -A20 src/Core/MTProto/Transport/RelayServer.php
timeout -k 5 30  grep -n "public function test|flush|clear" tests/Passport/PassportCommandTest.php
timeout -k 5 30  grep -n "registerNonces" -A40 src/Laravel/PassportServiceProvider.php
timeout -k 5 30  grep -n "function clear" -A30 src/Teleframe/Passport/{CacheNonceRegistry,MemoryNonceRegistry}.php
timeout -k 5 30  grep -rn "2026-|2025-|now()|Carbon" tests/Backup/*.php tests/Console/Backup*.php
timeout -k 5 30  grep -rn "preg_\|preg_match" <the 4 commands> src/Teleframe/Backup/*.php   # exit 1
timeout -k 5 30  grep -rn "port_base" src/ docs/ tests/
timeout -k 5 30  grep -rn "pcntl" src/Laravel/Console/BackupCommand.php src/Teleframe/Backup/BackupRunner.php  # exit 1
timeout -k 5 30  sed -n '1,120p' tests/Console/BackupCommandTest.php
timeout -k 5 30  sed -n '330,395p' tests/Passport/PassportCommandTest.php
timeout -k 5 30  sed -n '185,270p' tests/Backup/ManifestHistoryTest.php
timeout -k 5 30  grep -n "" <targeted line ranges> across BackupCommand.php / Pruner.php / RelayCommand.php / RelayListener.php / PassportCommand.php  (quote capture)
```

No test suite was run, no console command executed, no file modified.
