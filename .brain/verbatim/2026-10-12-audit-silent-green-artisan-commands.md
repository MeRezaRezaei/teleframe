READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel MTProto library).

ABSOLUTE RULES — violating any of these fails the task:
- Do NOT modify, create, or delete ANY file. Do NOT git add/commit/stash/checkout/reset. Read and grep ONLY.
- Never hand-edit generated artifacts (src/Schema/Generated/**, src/Schema/schema/**, src/*/Methods/Generated/**).
- Instrumentation only under /tmp.
- Do NOT run the full test suite.

GOAL: hunt for "SILENT GREEN" defects in the artisan command surface. Definition: a command path that REPORTS SUCCESS (prints a success/green line, returns SUCCESS/exit code 0) while ACTUALLY DOING NOTHING — or while a collaborator it depends on is a stub/null/fake that silently no-ops.

Only an unconfigured posture that is SILENT counts as a defect. An unconfigured posture that is LOUD (throws, prints "skipped/refused/not configured" and names what to do) is CORRECT and must NOT be reported as a defect.

YOUR ASSIGNED SURFACE: the artisan commands in src/Laravel/Console/ EXCEPT TstoreCommand.php and BackupCommand.php (those are covered by another auditor). That means at minimum:
- DoctorCommand.php
- IngestCommand.php, IngestGateCommand.php
- PollCommand.php, ReindexSearchCommand.php
- SuperviseCommand.php, DaemonCommand.php
- BackfillCommand.php (it is large — focus on its success/exit paths, not every line)
- RelayCommand.php, LoginCommand.php, AppCommand.php, CluesCommand.php, RoutingModeCommand.php
- VaultAddAccountCommand.php, VaultAddAppCommand.php, VaultListCommand.php, VaultUseDefaultCommand.php
- RegenerateCommand.php, SchemaAuditCommand.php, SchemaUpdateCommand.php

METHOD for each command:
1. Find what it prints on its success path (grep for `$this->info(`, `$this->line(`, `$this->table(`, `return self::SUCCESS`, `return Command::SUCCESS`, exit codes).
2. Trace what code actually executed to reach that print. Ask: could this line be reached while zero real work happened?
3. Watch specifically for: a collaborator resolved from the container that may be a null/stub/fake/Null* class; a loop that can iterate zero times but still print a success summary ("processed N" / "synced" / "armed" / "ok"); a try/catch that swallows and returns SUCCESS; a `return self::SUCCESS` after a no-op guard; a check that passes because a list is empty.

Pay particular attention to DoctorCommand.php: a "doctor" that reports overall health/success while silently skipping every check (e.g. all checks absent/unconfigured) would be a SILENT GREEN. Determine exactly what it prints when checks are skipped or absent, and whether its overall verdict line can read green in that case.

Quote REAL code with REAL line numbers. Do not invent line numbers — re-read files if unsure. Mark every claim VERIFIED (you read and can quote it) or UNVERIFIED.

RETURN, concisely:
- A table: command -> LOUD-UNCONFIGURED / SILENT-GREEN / REAL, one line of justification each
- For each SILENT-GREEN: file:line, the falsifiable one-sentence claim, the exact quoted code, the minimal fix
- A short list of what you checked and found correctly loud
Be concise and factual. If you find nothing silent, say so plainly. Do not pad.

I'll start by mapping the command surface, then audit each one.

I have enough to report. Let me verify one last detail on the QR session state.

## Verdicts

| Command | Verdict | Justification |
| --- | --- | --- |
| DoctorCommand | **REAL** | Every check performs a real call; unbound bus is SKIPPED **and returns 1** (`DoctorCommand.php:222-224`), so the verdict can never be green while nothing was checked. VERIFIED |
| IngestCommand | **REAL** | `ensureGroup()` refusal precedes any "processed N" print (`:74-78`); `--replay-dead-letters` prints 0 **and** warns (`:50-52`). VERIFIED |
| IngestGateCommand | **REAL** | All four clue buckets gate the exit (`:201-206`); watermark written only after the verdict (`:253-255`). VERIFIED |
| PollCommand | **REAL** | `TF::bot()` throws on a missing token (`TeleframeClient.php:212-215`), uncaught → non-zero. VERIFIED |
| ReindexSearchCommand | **REAL** | `reindexAccount()` does real keyset DB work; empty account list warns (`:136-138`). VERIFIED |
| SuperviseCommand | **REAL** | Empty spec set is a loud FAILURE (`:70-76`); unknown `--process` throws; `--status` registers specs first (`:90-92`). VERIFIED |
| DaemonCommand | **REAL** | No accounts → FAILURE + example (`:149-157`); unresolvable registry rows warn per-row (`:362-379`); "Daemon stopped." only on exit 0 (`:258-260`). VERIFIED |
| BackfillCommand | **REAL** | Unbound cursor ledger **throws** with the verbatim and the remedy (`:1546-1555`); per-batch ingest failures → FAILURE (`:928-940`). VERIFIED |
| RelayCommand | **REAL** | Disabled / no accounts / bad RSA / bind failure all → FAILURE (`:95-107`, `:167-176`, `:243-251`). VERIFIED |
| LoginCommand (phone/2FA/bot) | **REAL** | Every refusal path returns FAILURE; `finalizeLogin` runs after a real `signed_in`. VERIFIED |
| **LoginCommand (QR)** | **SILENT-GREEN** | See #1 below. VERIFIED |
| AppCommand | LOUD-UNCONFIGURED | Empty registry prints "No apps defined … nothing to register" (`:83-87`); the null schedule driver is named in the probe output (`:133`). VERIFIED |
| CluesCommand | **REAL** | Non-empty ledger → FAILURE (`:228-239`); unreadable ledger → FAILURE + `php artisan migrate` (`:173-176`). VERIFIED |
| RoutingModeCommand | **REAL** | Re-resolves through `UpdateRouter` after the write and FAILUREs on mismatch (`:118-137`). VERIFIED |
| VaultAddAccountCommand | **REAL** | Unknown app / missing token → FAILURE with the command to run. VERIFIED |
| VaultAddAppCommand | **REAL** | Validates id/hash, FAILUREs when absent. VERIFIED |
| VaultListCommand | **REAL** | Read-only listing; revoked accounts trigger a named-remedy warn (`:71-77`). VERIFIED |
| VaultUseDefaultCommand | **REAL** | Unknown id/label and revoked accounts → FAILURE. VERIFIED |
| RegenerateCommand | **REAL** | Prints real engine counts from `$engine->regenerate()` (`:38-42`). VERIFIED |
| SchemaAuditCommand | **REAL** | Runs the generators in a subprocess; regeneration failure → exit 1 (`:43-49`). VERIFIED |
| SchemaUpdateCommand | **REAL** | Any failed fetch → exit 1 with the manual curl (`:64-68`). VERIFIED |
| **PassportCommand `flush`** | **SILENT-GREEN** | See #2 below. VERIFIED |

## SILENT-GREEN findings

### 1. `teleframe:login --qr` reports success before any QR is ever scanned

**`src/Laravel/Console/LoginCommand.php:233`** (and the whole `handleQrLogin`, `:220-243`)

Falsifiable claim: `handleQrLogin()` prints `✅ Successfully Authenticated User Account (QR)!` and returns `self::SUCCESS` after only calling `exportQrLoginToken()` — the actual QR-authorization wait (`TeleframeAuthService::pollQrLoginToken()`) has **zero callers anywhere in the repo**, so the session handed to `finalizeLogin()` is an unauthenticated `SessionData(authKey: '')`.

```php
233:            $this->components->task('Waiting for QR code confirmation in Telegram...', function () {
234:                return true;
235:            });
236:
237:            return $this->finalizeLogin($session, 'TELEFRAME_USER_SESSION', 'User Account (QR)');
```

`exportQrLoginToken` (`src/Laravel/Services/TeleframeAuthService.php:420-441`) returns `'session' => $sessionData`, built at line 420 as `new SessionData(dcId: $dcId, authKey: '')`. `pollQrLoginToken()` (`:477`) — the method that waits for `auth.loginTokenSuccess` and returns `auth.authorization` — has no caller in `src/`, `tests/` or `bin/` (grep for `pollQrLoginToken` outside its own file: zero hits). The `components->task` closure returns `true` instantly, so it renders as a green `DONE` with zero elapsed work. `finalizeLogin` then prints the success line at `:286`, a table showing `AuthKey Length: 0 bytes`, and offers to persist the dead session to `.env` (`:313-315`).

Same shape, less severe, on the phone path: `LoginCommand.php:107-109` renders a green `DONE` for "Connecting to Telegram DC … requesting login code" whose closure is `fn () => true` — the real `sendPhoneCode()` is only reached at `:112`. That one is only cosmetic (the run continues and can still fail), but it is a stub that reports DONE.

**Minimal fix:** in `handleQrLogin`, call `$authService->pollQrLoginToken($qrRes['user'], $apiId, $apiHash)` instead of the no-op task, apply the returned authorization to the session, and only then call `finalizeLogin`. Remove the `return true` closure.

### 2. `teleframe:passport flush` prints "flushed" and exits 0 after deleting nothing

**`src/Laravel/Console/PassportCommand.php:145-149`**

Falsifiable claim: `flush()` calls `NonceRegistry::clear('')` — which is a *per-nonce* forget in both shipped implementations, so it removes exactly zero issued nonces — then prints "Nonce registry flushed" and returns `SUCCESS`.

```php
143:    private function flush(): int
144:    {
145:        $this->nonces()->clear(''); // whole-registry sweep contract (the interface clear() is per-nonce; the PSR-16 prefix sweep is wave-2 polish)
146:
147:        $this->info('Nonce registry flushed (clear("") sweep — the memory registry is per-process; the PSR-16 prefix sweep is wave-2 polish).');
148:
149:        return self::SUCCESS;
150:    }
```

The interface documents `clear()` as *"Forget a nonce without consuming it"* (`src/Teleframe/Passport/NonceRegistry.php:79-81`). `MemoryNonceRegistry::clear('')` runs `unset($this->nonces[''])` (`:93-96`) — a key that never exists, since `issue()` mints `bin2hex(random_bytes(16))`. `CacheNonceRegistry::clear('')` runs `$this->store->delete($this->key(''))` → `delete('teleframe.passport.nonce.')` (`:90-93`), likewise never written. The inline comment concedes the sweep is unimplemented, but the operator-facing verb is "flushed" with exit 0 — a host running `passport flush` to clear a stuck nonce set gets a green no-op.

**Minimal fix:** either add a real `clearAll(): int` to `NonceRegistry` implemented as a prefix sweep over the PSR-16 store (returning the count) and an `array_keys()` loop for the memory registry, or — if the sweep stays out of scope — change the verb to name the truth: `warn('No registry sweep implemented: clear("") removed nothing. Issued nonces expire after<ttl>s.')` and return `self::FAILURE`.

## Checked and found correctly loud

- **DoctorCommand** was the specifically-flagged surface and it holds up: an unbound `RedisConnectionContract` prints `Bus probe SKIPPED: no Redis connection is bound. Checked nothing about the bus.` and **returns 1** (`:215-225`); `handle()` promotes that to the process exit (`:126-131`); a `TypeError` binding prints FAIL and returns 1; a missing consumer group prints a named FINDING (`:340-345`); a non-`int`/`llen` reply cannot silently pass because every probe is wrapped in an alarm-guarded `bounded()` and a throw becomes a printed FAIL. The verdict line cannot read green while checks were skipped.
- `IngestCommand` `:74-78` — the NOGROUP guard refuses before the loop, and its comment names the exact false-success it removes.
- `IngestGateCommand` `:201-245` — all four buckets gate; `unmappedClues` alone fails the run while still advancing the cursor, and says so.
- `BackfillCommand` `:1546-1555` — an unbound cursor ledger throws rather than handing back a memory store; `:928-940` turns an unwritten batch into FAILURE.
- `SuperviseCommand` `:70-76` — a supervisor that supervises nothing is a FAILURE, not a green table.
- `RelayCommand` `:95-107`, `:167-176`, `:243-251` — disabled, no accounts, weak/missing RSA key, and bind failure are each a printed error with a named fix.
- `RoutingModeCommand` `:118-137` — re-reads through `UpdateRouter` after the write and fails on mismatch rather than trusting the write.
- `CluesCommand` `:173-176` — an unmigrated ledger prints the `php artisan migrate` remedy instead of a stack trace.
- `AppCommand` `:133` — the null schedule driver is named in its own output, so `install()` returning `skipped (null schedule driver)` per schedule is not silent.

Note: `PassportCommand.php` was not on your list but lives in the assigned directory and is not excluded, so I audited it; it produced finding #2.
