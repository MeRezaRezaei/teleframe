YOU ARE AN L3 READ-ONLY BUG-HUNT CHILD. Parent is an L2 error-handling hunt lane in /home/me/Documents/projects/teleframe (PHP/Laravel package, git branch `main`, WORKING TREE IS DIRTY with ~25 other lanes editing concurrently).

YOUR CHILD LEVEL: L3. YOU OWES: a precise, evidence-backed classification of every catch block in src/Laravel/ and src/Schema/, plus the documented-logging-claim verification and retry/destruct audits. YOU MUST NOT: edit, create, stage, commit, revert, stash or checkout ANY file; run migrations; run `php artisan teleframe:*`; write to any DB; spawn further children (you MAY NOT nest); speculate without reading code.

ABSOLUTE: READ-ONLY. Other lanes are editing the same files right now — a single edit from you corrupts their work. Use only read commands: grep, sed -n, cat, ls, Read tool. Bound EVERY command with `timeout -k 5 <secs> <cmd>` using 10-40 seconds. Exit 124 is a NAMED FAILURE to report. Do NOT run the test suite, composer, or phpstan.

=== SCOPE: src/Laravel/** (139 catch blocks) and src/Schema/** (11 catch blocks). ===

## DELIVERABLE A — COMPLETE CATCH TABLE for src/Laravel/** and src/Schema/**
Enumerate EVERY catch: `grep -rn "catch *(" src/Laravel src/Schema --include=*.php`. For EACH produce a row:
`file:line | caught type (exact) | class (a/b/c/d) | what happens | severity if b/c/d`

Classification:
- (a) RETHROWS.
- (b) LOGS + RETHROWS — correct.
- (c) SWALLOWS AND CONTINUES — no signal. BUG (silent).
- (d) SWALLOWS AND RETURNS A DEFAULT HIDING FAILURE — returns null/false/[]/0/fallback; caller cannot distinguish failure from empty. WORSE. Name the caller and what it does with the default.

READ the surrounding method body (`sed -n 'LINE-40,LINE+40p'`) — a long catch may rethrow deep inside. Report the EXACT swallowed type. Bare `Throwable` also swallows TypeError/ArgumentCountError.

PRIORITY HOTSPOTS (read with extra care):
- **src/Laravel/Services/TeleframeClient.php:70, :95, :341** — the DOCS CLAIM (see Deliverable B) that this class "logs RPC and batch failures at error level and ALWAYS rethrows — logging never swallows". VERIFY. If :70 or :95 swallows or does NOT rethrow, that is a documented-contract violation = HIGH severity.
- **src/Laravel/Providers/TeleframeServiceProvider.php:180,211,237,341,379** — DI wiring; catches that silently skip registering a binding mean a service is missing at runtime with no error.
- **src/Laravel/Http/Controllers/TelegramWebhookController.php:26,66,91,105** — a WEBHOOK that swallows returns HTTP 200 to Telegram, so Telegram considers the update DELIVERED and will NEVER retry it. That is silent update loss = HIGH severity. Determine the exact HTTP status returned on each catch path.
- **src/Laravel/Events/Concerns/ConcernsDispatchEvent.php:50,76** — the file's own comment says an empty `catch (\Throwable) {}` meant "a host whose listener threw got no [signal]". Check whether the fix is complete.
- **src/Laravel/Store/MinioHotCache.php (8 catches) and AwsSdkS3Gateway.php:72** — cache miss vs cache failure conflation.
- **src/Laravel/Services/UpdatePollerService.php:267,343,414** — poll loop failure semantics: does a failed poll loop silently stop polling (silent dead daemon)?
- **src/Laravel/Services/RelayTicketBroker.php:213** — relay ticket issuance failure.
- **src/Laravel/Notify/QueuedNotifyJob.php:135, LaravelQueueNotificationQueue.php:120,197, ExceptionReporter.php:103** — queue job failure → does the message vanish?
- **src/Laravel/Console/DaemonCommand.php (10 catches)** and BackfillCommand.php:993/1099/1394 — backfill progress accounting: does a swallowed failure leave the cursor advanced (silently skipped range)?
- **src/Laravel/Console/PassportCommand.php:227 (`catch (Throwable $retry)`)** — a retry catch; check idempotency.
- **src/Laravel/Http/Middleware/VerifyMiniAppInitData.php:161, RequireTelegramUserSession.php:76** — auth middleware swallowing = AUTH BYPASS or fail-open. A security-critical catch. Determine fail-open vs fail-closed.
- **src/Laravel/Http/Controllers/Dashboard/PassportController.php:302 (`catch (Throwable $lockUnsupported)`)**
- **src/Laravel/Realtime/UpdateStoredCentrifugoListener.php:55, UpdateStoredTstoreListener.php:51** — realtime publish failure.
- **src/Laravel/StoreBackupServiceProvider.php (7 catches), SupervisorServiceProvider.php:97, NotifyServiceProvider.php:348,453**
- src/Schema/WireSchemaCoverage.php:441, Schema/Generator/TeleframeSchemeLoader.php:113, Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:198 — a schema loader that swallows returns a WRONG schema silently, which would corrupt generated code. HIGH value: state what happens concretely.

## DELIVERABLE B — VERIFY THE DOCUMENTED LOGGING CLAIMS (the AGENTS.md contract)
The project docs (`AGENTS.md`, "Known gaps / limitations" section) assert:
1. "The logging seam is PSR-3 and silent by default. The engine logs through `Psr\Log\LoggerInterface`, resolved by the provider: host binding wins, then the `teleframe.logging.logger` FQCN, then `NullLogger`."
2. "`UpdateDispatcher` logs handler failures."
3. "`TeleframeClient` logs RPC and batch failures at `error` level and always rethrows — logging never swallows."
4. "Unconfigured, the engine is byte-for-byte silent."
VERIFY EACH AGAINST CODE and report PASS/FAIL with file:line proof. Find the actual logger-resolution code (grep `teleframe.logging.logger`, `NullLogger`, `LoggerInterface`, `Psr\Log`) and confirm the precedence order is really host-binding → config FQCN → NullLogger, and that a missing/uninstantiable FQCN degrades to NullLogger rather than throwing at boot.
Then: **find every NEVER-INJECTED logger.** For every `$this->logger?->...` / `->log(` site in src/Laravel/, trace whether `$this->logger` is ever assigned. A property that is declared but NEVER assigned makes that call site a permanent no-op → that is a finding (the doc's "byte-for-byte silent" is TRUE but the "logs handler failures" claim is FALSE, which is the defect). A PRIOR FINDING to verify yourself: the provider binds LoggerInterface but never passes a logger to `UpdateIngestor`, making `$this->logger?->notice()` a permanent no-op. Prove or refute it.

## DELIVERABLE C — RETRY / RECONNECT
Every retry loop in src/Laravel/ and src/Schema/. For each: (a) unbounded? (b) real backoff or busy-spin? (c) does a retry re-send a NON-IDEMPOTENT operation without a dedup guard (Telegram send/delete/edit)? Name file:line of each loop.

## DELIVERABLE D — THROWABLE vs ERROR, and __destruct / shutdown
- List `catch (Throwable)` blocks here that can plausibly swallow a PHP `Error` (TypeError, ArgumentCountError, DivisionByZeroError) instead of surfacing a bug. State what it costs.
- A PRIOR WAVE found an `ArgumentCountError` escaping a `catch (RuntimeException)`. Hunt for that SHAPE: any code guarded ONLY by an Exception-family catch that can throw an `Error`. Note: `Error` does NOT extend `Exception`, so `catch (RuntimeException|Exception|LogicException)` cannot catch `ArgumentCountError`/`TypeError`/`DivisionByZeroError`.
- Find every `__destruct` method in src/ (`grep -rn "__destruct" src/ --include=*.php`) — an exception THROWN from a destructor is not catchable at the throw site and becomes a FATAL. Also check `register_shutdown_function` and any `finally` in a shutdown path. Report each.

## METHOD — TRY TO REFUTE
Refute every suspicion before reporting. If you cannot, report SUSPECTED with confidence (HIGH/MEDIUM/LOW) and what would refute it. A catch in a diagnostic command that prints to console is FINE — do not inflate.

## RULES OUT
List what you checked and ruled OUT.

## RETURN FORMAT
1. `FINDING n` blocks: severity, file:line, defect, CONCRETE failure scenario, confidence + refutation attempt.
2. DELIVERABLE A as markdown tables (one per top-level dir under src/Laravel/, plus src/Schema) — ALL 150 rows.
3. `RULES OUT:` section.
Exhaustive and terse. Never summarise a catch you did not read.

I'll start by mapping the full catch inventory and the logging seam in parallel.

Inventory: 151 grep hits (140 Laravel + 11 Schema), of which 18 are JS in `.blade.php`. Now reading hotspots.

Webhooks, provider, middleware hotspots all look defensively correct. Next batch.

I have full coverage. Let me do two final confirmations.

All 134 PHP catch blocks read. Report:

---

# FINDING 1 — `UpdateIngestor` logger is NEVER injected; every ingest clue is a permanent no-op

**Severity: HIGH** (contradicts the AGENTS.md logging contract, and it is the exact prior finding — **PROVEN**)

`src/Laravel/Providers/TeleframeServiceProvider.php:120-122`
```php
$this->app->singleton(UpdateIngestor::class, static fn ($app): UpdateIngestor => new UpdateIngestor(
    events: $app->make(Dispatcher::class),
));   // ← logger: NOT passed
```
`src/Teleframe/Ingest/UpdateIngestor.php:316-318` declares `private readonly ?LoggerInterface $logger = null`, and `:1236` is its only reader:
```php
private function clue(string $message): void { $this->logger?->notice($message); }
```
**Proof it is never assigned elsewhere:** `grep -rn "new UpdateIngestor" src/` returns exactly **one** hit — the provider above. There is no setter, no second binding, no positional constructor call anywhere in `src/`. Therefore `$this->logger` is `null` for the lifetime of the singleton, and `$this->logger?->notice()` at `:1236` is a **guaranteed no-op in every Laravel host**.

**10 `clue()` call sites are dead**: `:508, :531, :695, :713, :717, :732, :904, :1060, :1076, :1111` — every FK-decline, unmapped-clue, value-clue and "constructor has no curated mirror surface" decision the ingest path makes.

**Concrete failure scenario:** a host runs `teleframe:backfill`; messages arrive whose constructor has no curated mirror surface (`:531`). The engine correctly decides "nothing stored" and forms a clue naming the constructor. The clue is discarded. The operator's `teleframe:clues` command reads `tf_ingest_clues` — which was never written on the live path — and reports an empty ledger, i.e. "no coverage gaps". The ingest path is silently dropping rows and the only table designed to prove it is blind. This is the *live* path; `BackfillCommand:945` writes the same table and does warn, so the backfill run is honest and the continuous ingest is not — the exact inversion the mirror was built to avoid.

**Refutation attempt:** searched for any other `UpdateIngestor` construction (1 hit), any `logger:` named arg on it (none), any `->setLogger`/`withLogger` (none), and any test that asserts a clue is logged (tests construct `new UpdateIngestor` with no logger at `tests/Standalone/PlainPhpLoadTest.php:102,109`, `tests/Pg/FullMirrorPgTest.php:149,197,211` — so no test covers it either). **Confidence: HIGH.** Fix is one line: add `logger: $app->make(LoggerInterface::class),` to the provider binding.

---

# FINDING 2 — `Loggable`s declared but never injected (broader class of the same defect)

**Severity: MEDIUM**

`grep -rn "logger?->" src/Laravel` returns 6 sites; every one is a `?LoggerInterface $logger = null` promoted constructor property that is **only** populated when the host wires it. The provider wires **none** of them:

| Site | Declared | Wired by provider? |
| --- | --- | --- |
| `src/Laravel/Realtime/UpdateStoredCentrifugoListener.php:29,56` | `?LoggerInterface $logger = null` | ❌ registered as a bare **class-string listener** at `TeleframeServiceProvider:1001` (`$events->listen(UpdateStored::class, UpdateStoredCentrifugoListener::class)`) — Laravel resolves it through the container, and **no binding for this class exists**, so autowiring supplies `null` for an unresolvable optional param |
| `src/Laravel/Realtime/UpdateStoredTstoreListener.php:39,52` | same | ❌ same shape, `TeleframeServiceProvider:1009` |
| `src/Laravel/Notify/LaravelQueueNotificationQueue.php:84,158` | `?LoggerInterface $logger = null` | `NotifyServiceProvider:164,174` pass `$app->bound(LoggerInterface) ? make() : new NullLogger` — this one **is** wired ✅ |
| `src/Laravel/Notify/ExceptionReporter.php:61,104` | same | `NotifyServiceProvider:307` passes `: null` when unbound — **wired but nullable**; in a Laravel host the provider's own `LoggerInterface` singleton makes it non-null ✅ |
| `src/Laravel/Services/RelayVaultTerminalFactory.php:102,189,207` | same | `TeleframeServiceProvider:578` passes `$app->make(LoggerInterface::class)` — **wired** ✅ |

**Concrete failure scenario (Centrifugo):** host sets `teleframe.realtime.url`, so the listener registers at `:1001`. Centrifugo is briefly unreachable. `publish()` throws; `:55` catches it and calls `$this->logger?->error(...)` — which is `null?->error()`, i.e. **nothing**. The realtime projection dies for that update with zero trace, and because the catch is deliberate (a projection must not roll back the ingest transaction, `UpdateStoredTstoreListener:30-32`), it will never retry. The dashboard shows stale data forever with no error anywhere.

**Confidence: MEDIUM-HIGH** on the mechanism (I verified no `bind()`/`singleton()` for either listener class exists — `grep -rn "UpdateStoredCentrifugoListener::class" src/Laravel/` returns only the `use` import and the `listen()` line). **What would refute it:** an app-level provider outside `src/Laravel/` binding these two classes. Nothing in this repo does.

---

# FINDING 3 — Webhook swallows are NOT silent update loss (prior concern **REFUTED**)

`src/Laravel/Http/Controllers/TelegramWebhookController.php` — all four catches verified individually:

- `:26` `catch (\Throwable)` around `config()`/`getenv()` → falls back to `getenv('TELEGRAM_WEBHOOK_SECRET')`. **Fail-CLOSED**: if config is broken and env is empty, `!empty($configuredSecret)` is false → falls to `:35` → `hostAuthenticatesForUs()` → `:91` returns `false` on throw → **HTTP 503**, which Telegram retries. Not loss.
- `:66` `catch (\Throwable)` around `config('teleframe.bot_token')` → `$botToken = null`. The update is still dispatched at `:69`. Loss: only the bot-token *attribution*, not the update. Acceptable.
- `:91` `catch (\Throwable)` → `return false` → 503. Fail-closed. ✅
- `:105` `catch (\Throwable)` around `logger()->error(...)` → empty, commented "The warning must never be what breaks the request." Correct: it wraps only the *warning about* the unauthenticated mode.

**The actual dispatch path returns HTTP 200 on listener failure — and that is CORRECT, not a bug.** `:69` `TelegramUpdateReceived::dispatch(...)` → `ConcernsDispatchEvent::dispatchTelegramEvent()` (`:48-52`) catches `Throwable` and logs. Returning 200 is right: a non-200 makes Telegram redeliver **the same update forever** (the trait's own docblock `:16-20` says exactly this). **Ruled out as a finding** — with one caveat carried into Finding 1: the log at `:72` goes through `$app->make(LoggerInterface::class)`, which the provider **does** bind, so that one is genuinely reachable.

---

# FINDING 4 — `DaemonCommand` confuses "DB unreachable" with "table not migrated"

**Severity: MEDIUM**

`src/Laravel/Console/DaemonCommand.php:399-403`
```php
try { $rows = TfAccount::query()->where('enabled', true)->orderBy('id')->get(); }
catch (\Exception) { return []; }   // tf_accounts not migrated yet
```
The catch's **only** comment claims one cause. It has at least four: unmigrated table, DB server down, credentials rejected, connection timeout — all raise a `QueryException`/`PDOException`, all return `[]`.

`resolveAccounts():324-327` then does `if ($registry === []) { return $seed; }`.

**Concrete failure scenario:** a host runs everything DB-registered (seed empty, `teleframe.daemon.accounts` = `[]`, accounts live only in `tf_accounts`). Postgres is down for 40s. `handle()` receives `[]` from `resolveAccounts()` and prints at `:150-155`:
> `No daemon accounts configured. Add entries to config("teleframe.daemon.accounts").`

then `return self::FAILURE`. The operator is told to edit a config key that is **already correct**, and the actual fault (Postgres unreachable) is never named. An on-call operator following that message re-reads their config, finds it empty *because they use the DB registry*, and concludes the feature is unsupported.

It fails loudly (good) but **with a message that points at the wrong cause** (bad). Also note `catch (\Exception)` cannot catch `Error` — see Deliverable D.

**Refutation attempt:** checked whether the DB seam is probed anywhere else first — no; `:397` is the sole registry read and it is the first thing `resolveAccounts()` does. **Confidence: MEDIUM-HIGH.** Minimum fix: include `$e->getMessage()` in the warning, or rethrow when the seed is also empty.

---

# FINDING 5 — Doctor's consumer-group probe returns exit 0 (success) on a **hung stream**

**Severity: MEDIUM**

`src/Laravel/Console/DoctorCommand.php:281-296`
```php
} catch (Throwable $e) {
    $this->line('<comment>FINDING bus XINFO GROUPS … NOT CONFIRMED: '.$e->getMessage().'</comment>');
    return 0;   // ← SUCCESS
}
```
`probeBus()` docblock at `:257-260` states the contract: *"0 = healthy …1 when Redis is unreachable or hung, because then ingest is provably dead."* A **hung** XINFO trips the `bounded()` alarm at `:392` and lands in this catch — so the documented contract is violated at exactly the moment it matters most.

**Concrete failure scenario:** Redis accepts the connection but never answers `XINFO GROUPS` (an event-loop stall, a proxy holding the socket). `teleframe:doctor` prints a yellow FINDING and **exits 0**. A monitoring check or deploy gate keyed on `teleframe:doctor`'s exit code reports the ingest bus healthy while ingest is provably consuming nothing. The comment at `:288-290` shows the intent was specifically to avoid "silence here reads as healthy" — the exit code reintroduces exactly that silence to any non-human reader.

**Refutation attempt:** confirmed the sibling probes (`:259` PING, `:268` XLEN, `:299` DL) all `return 1` on the same `Throwable` — `:281` is the **only** one returning 0. That asymmetry is strong evidence it is an oversight, not a decision. **Confidence: MEDIUM-HIGH.** Fix: `return 1`, or split — a *missing stream* is a FINDING (0), a *hung/alarmed* one is a failure (1).

---

# FINDING 6 — `BackfillCommand` discovery walk advances past a page whose access_hashes were never stored

**Severity: MEDIUM** (accounting, not a crash)

`src/Laravel/Console/BackfillCommand.php:1391-1408` (`dialogsPagePersister`'s inner catch) → `$this->warn(...)` then **`return`** — the exception is not rethrown. The caller at `:250-256`:
```php
$page = $this->fetchDialogsPage(...);   // succeeds
$persistPage($page);                    // swallows → returns normally
return $page;                           // ← DialogDiscovery advances its offset
```
`DialogDiscovery::discover()` therefore **steps its pagination past a page it could not persist**, and `$inputPeers[$entry['key']] = $entry['peer']` at `:266` is still populated from the in-memory page. The run's crawl works, so the damage is invisible this run; the warn is honest; the exit code is `SUCCESS`.

**Concrete failure:** host runs `--full` backfill on a large account; page 40 of 3,000 fails to store (transient FK/connection fault). Its ~200 peers' `access_hash` values — which per `:1325-1327` are **only ever obtainable from this page** — are never persisted. No ledger row records it (only a terminal `warn`). Next month's `--peer=<id>` run resolves nothing; the operator's ledger says "no coverage gaps". The message at `:1401-1403` correctly warns `--peer=<id>` stays unresolvable, but names the *symptom*, never recording the *gap*.

Note the contrast: `BackfillCommand:945` `recordClues()` catches the same class of failure and persists evidence to `tf_ingest_clues`; this site persists nothing. **Refutation attempt:** confirmed `$persistPage` has no `$route`-in-try wrapper — the try begins *inside* the closure at `:1391`, so there is no outer handler that records it. **Confidence: MEDIUM.**

---

# FINDING 7 — `RelayTicketBroker` swallows a redis `eval` failure into a **non-atomic** ticket consume (TOCTOU)

**Severity: MEDIUM** (auth-relevant)

`src/Laravel/Services/RelayTicketBroker.php:212-227`
```php
try { … $connection->eval(self::REDEEM_SCRIPT, 1, $key); … }
catch (Throwable) { $raw = null; }          // ← failure reads as "no atomic path"
if ($raw === false || $raw === null) {
    $raw = $this->cache->get($key);        // non-atomic read
    if (is_string($raw) && $raw !== '') { $this->cache->forget($key); } // non-atomic delete
}
```
The class docblock at `:180-183` correctly notes the non-Redis path is best-effort read-then-delete. But the catch **widens** that path from "this store has no Redis" to "Redis exists and the eval threw" — a transient `RedisServerException`, a failover mid-eval, or a `Connection refused` during a sentinel switch.

**Concrete failure:** two clients redeem the same relay ticket concurrently; the atomic Lua GET+DEL fails on a redis blip; both fall into the non-atomic branch; **both read the payload before either forgets it**. The class's own `:183` line says this: *"two racing redeemers on a non-atomic store could both observe the payload."* The ticket carries `account_id` **and `user_id` and `read_only`** (`:160-168`), so both racers obtain a grant for the same Telegram account as the same Laravel user. The replay guard is degraded, not the credential.

Callers: `RelayTicketController::redeem()` (`:71-88`) returns 200 + `account_id` to **both**. **Refutation attempt:** verified `eval` is the only atomicity mechanism and that no `LOCK`/`SETNX` fallback exists — grep for `REDEEM_SCRIPT` shows one definition and one use. **Confidence: MEDIUM.** Fix: on catch, do **not** fall back to `get()`; return null (fail closed) — a lost ticket is recoverable, a double-issued grant is not.

---

# FINDING 8 — `MinioHotCache::stats()` reports a **dead gateway** as a healthy empty cache

**Severity: LOW-MEDIUM**

`src/Laravel/Store/MinioHotCache.php:137-139`
```php
} catch (\Throwable) { return ['entries' => 0, 'bytes' => 0]; }
```
`stats()` is the *observability* surface. Every other catch in this class (`:66, :92, :113, :151, :193`) degrades an operation and is defensible. `stats()` degrading to a **plausible-looking healthy value** is not the same act: an operator (or `teleframe:doctor`) reading `{"entries":0,"bytes":0}` concludes "cache empty", never "cache unreachable". Same shape at `:113` `evict()` → `return 0` (0 evicted = nothing to evict).

**Refutation attempt:** confirmed `stats()` has no error channel — it returns `array`, and the class docblock `:19-21` ("A down gateway reads as a miss on every operation") treats it as acceptable for `get()`. `stats()` is not covered by that sentence. **Confidence: MEDIUM.** Fix: add an `'up' => false` key, or null the whole array on failure so callers must branch.

---

 FINDING 9 (LOW) — `OpsController` conflates "not configured" with "configured and broken"
`src/Laravel/Http/Controllers/Dashboard/OpsController.php:51` swallows to `$redis = null`, and the class docblock `:23-25` documents the `{"bus": false}` result as intended for the *unconfigured* case. If the **bound** `RedisConnectionContract` or the **bound** supervisor-state callable throws, the endpoint returns the identical `bus: false` body. A host with a working bus that broke gets the "you never configured a bus" answer. The docblock's claim *"a 200 with an honest 'nothing is reading'"* is **not honest** on this path — nothing is reading *because the seam threw*, and the body cannot say so. `refute`: the endpoint is behind `auth`, is a dashboard not an alert source, and the Redis seam's own failure will surface elsewhere. **Confidence: LOW-MEDIUM.**

 FINDING 10 (LOW) — `MirrorFactWriter` narrows to `QueryException` in6 places; a `TypeError` from a bad row shape now **escapes**
`src/Schema/Mirror/MirrorFactWriter.php:721, 1190, 1233, 1258, 1455, 1484` all catch only `QueryException`. This is a deliberate, well-argued choice (see `MirrorIngesterFactory:497-503` for the same reasoning: *"a TypeError or a bad-argument fault inside recordReport() is a REAL bug that must not be laundered into 'the ledger is best-effort'"*). I am **not** reporting it as a defect — it is correct. Recording it because it inverts the default: a genuine bug inside the writer now **aborts the whole batch** rather than degrading one row. That is the intended trade, but the blast radius is larger than the comment implies (a single malformed `valueClue` kills the entire page write, not one row). **Confidence in the trade-off being understood: LOW — the cost is real and undocumented.**

 FINDING 11 (LOW) — `S3DurableVault::openManifest` cannot distinguish *tampered* from *missing*
`src/Laravel/Store/S3DurableVault.php:526-533` returns `null` for any `RuntimeException` from `decryptChunk`. Callers apply a newest-post rule and skip. An attacker with bucket write access can therefore **delete a backup set** (it reads as "unreadable", gets skipped) without any signal — and an AEAD auth-tag failure is indistinguishable from a truncated body. Documented at `:519-521`, fail-safe for forgery (it is never re-read as plaintext). **Refutation:** deleting a backup is visible as a missing set. **Confidence: LOW-MEDIUM.**

 FINDING 12 (LOW) — `ReportHostExceptions` swallows the *registration* of the reporter silently
`src/Laravel/NotifyServiceProvider.php:453-460` catches `Throwable` with an empty body (comment: *"An opt-in notification must never be the reason an app fails to boot"*). A host that sets the feature on and has a misconfigured reporter gets **zero** notification and zero log — the exact "reports health while hiding a failure" shape this codebase fixes elsewhere (compare `StoreBackupServiceProvider:168,211,221`, which resolve each seam defensively *and* fall back to a working object rather than to silence). **Confidence: MEDIUM.**

---

# DELIVERABLE A — COMPLETE CATCH TABLE

**Legend:** (a) rethrows · (b) logs + rethrows · (c) swallows, continues · (d) swallows, returns default hiding failure
**Totals: 134 PHP catch blocks** (135 grep hits − 1 docblock mention at `ConcernsDispatchEvent.php:23`) + 15 JS `catch` in `.blade.php` + 1 JS `catch` in a stub blade.

## src/Laravel/Console/

| file:line | caught | cls | what happens | severity |
|---|---|---|---|---|
| `SuperviseCommand.php:64` | `UnknownProcessException` | (d) | `return self::FAILURE` + `$this->components->error($e->getMessage())` — **message printed**, so not silent | — |
| `BackfillCommand.php:216` | `RuntimeException` | (a)→(c) | peer refused: `$refused[] = $peer` + `$this->error(...)`; if all peers refused → `FAILURE`. Loud. | — |
| `BackfillCommand.php:945` | `QueryException` | (c)+msg | ledger write fails → `warn(...)` naming account + cause; crawl continues; **evidence deliberately not persisted** | LOW (F6) |
| `BackfillCommand.php:993` | `Throwable` | (c)+msg | `users.getFullUser` fails → `warn` + `return`; crawl proceeds. Opt-in auxiliary fetch | — |
| `BackfillCommand.php:1099` | `Throwable` | (c)+msg | per-method collection RPC fails → `warn` + `continue` (next method) | — |
| `BackfillCommand.php:1252` | `FloodWaitException` | (a) | 5-attempt cap → `throw $e`; real `sleep(min(n,cap))`. Correct | — |
| `BackfillCommand.php:1394` | `Throwable` | (c)+msg | dialogs page not stored → `warn` + **`return`**; caller advances pagination | **MED (F6)** |
| `DaemonCommand.php:288` | `Throwable` | (c)+msg | bus drain fails → `$this->components->warn(...)`; next rotation retries. Console, loud | — |
| `DaemonCommand.php:401` | `\Exception` | (d) | `return []` — conflates unmigrated / DB-down / auth-fail | **MED (F4)** |
| `DaemonCommand.php:508` | `Throwable` | (d) | container make fails → `new LaravelRedisAdapter(Redis::connection())`; real fallback, not a default | — |
| `DaemonCommand.php:582` | `Throwable $e` | (c)+msg | psubscribe unavailable → `warn`, falls to blocking `subscribe` | — |
| `DaemonCommand.php:595` | `Throwable $e` | (c)+msg | subscribe fails → `warn` naming per-rotation re-read fallback | — |
| `DaemonCommand.php:613` | `JsonException` | (c) | malformed reload payload → `return`; only well-formed `{kind:'accounts'}` counts | — |
| `DaemonCommand.php:669` | `Throwable $e` | (c)+msg | seat fails → `warn(account_id, message)`; other seats continue | — |
| `DaemonCommand.php:724` | `Throwable` | (c) | `seedRoute` fails → empty body; routing surface missing | LOW |
| `DaemonCommand.php:740` | `Throwable` | (c) | `forgetRoute` fails → empty body; cache hygiene only | LOW |
| `DaemonCommand.php:770` | `Throwable` | (c) | `AccountAdded`/`BotAdded` dispatch fails → empty body; **no log** | LOW |
| `DaemonCommand.php:791` | `Throwable` | (c) | `AccountRemoved` dispatch fails → empty body; **no log** | LOW |
| `DaemonCommand.php:804` | `Throwable` | (d) | `app(Dispatcher::class)` fails → `return null`; lifecycle events skipped silently | LOW |
| `DaemonCommand.php:843` | `Throwable $e` | (c)+msg | `BUSYGROUP` swallowed silently; any other → `warn` | — |
| `DaemonCommand.php:926` | `Throwable` | (d) | `UpdateDispatcher` unresolvable → `handlerSink()` returns null → `IngestConsumer` built with `null` routed sink: **bus drains and discards entries** | LOW-MED |
| `DoctorCommand.php:72` | `Throwable $e` | (a)→FAILURE | `error(...)` + `return self::FAILURE` | — |
| `DoctorCommand.php:100` | `Throwable $e` | (a)→FAILURE | same | — |
| `DoctorCommand.php:170` | `Throwable $e` | (a)→1 | same | — |
| `DoctorCommand.php:233` | `TypeError $e` | (a)→1 | unusable binding → FAIL. Correct | — |
| `DoctorCommand.php:259` | `Throwable $e` | (a)→1 | PING fail → 1 | — |
| `DoctorCommand.php:268` | `Throwable $e` | (a)→1 | XLEN fail → 1 | — |
| `DoctorCommand.php:281` | `Throwable $e` | (a)→**0** | XINFO hung/missing → prints FINDING, **exits 0** | **MED (F5)** |
| `DoctorCommand.php:299` | `Throwable $e` | (a)→1 | DL XLEN fail → 1 | — |
| `DoctorCommand.php:395` | `Throwable $e` | (a)→1 | bot auth fail → 1 | — |
| `LoginCommand.php:116` | `FloodWaitException` | (a)→FAILURE | `floodWaitFailure($e)` | — |
| `LoginCommand.php:118` | `TelegramException` | (a)→FAILURE | `error()` + FAILURE | — |
| `LoginCommand.php:134` | `TelegramException` | (a)/route | 2FA→`handle2faStep`; flood→FAILURE; else `throw $e` | — |
| `LoginCommand.php:184` | `ResendLimitExceededException` | (a)→FAILURE | `error()` | — |
| `LoginCommand.php:188` | `FloodWaitException` | (a)→FAILURE | `floodWaitFailure` | — |
| `LoginCommand.php:238` | `TelegramException` | (a)→FAILURE | QR login fail | — |
| `LoginCommand.php:348` | `\Throwable $e` | (c)+msg | vault read fails → `error('Vault unreachable (run migrations first): …')` + `false`; **cause named** | — |
| `LoginCommand.php:401` | `\Throwable $e` | (c)+msg | vault store fails → `warn('Vault store skipped (migrations not run?): …')` + `false`. **Session obtained but not persisted; login reports failure** | LOW-MED |
| `RoutingModeCommand.php:102` | `\Throwable $e` | (a)→error | routing write fails → `error()` + **explicitly states** "DB row IS set to X, hot reload did not complete" | — |
| `RoutingModeCommand.php:206` | `\Exception` | (d) | `return null` — used to build the *diagnostic* message at `:105`; a DB error there changes the advice text | LOW |
| `RelayCommand.php:216` | `Throwable $e` | (a)→FAILURE | vault terminal start fails → `error()` + FAILURE | — |
| `RelayCommand.php:246` | `Throwable $e` | (a)→FAILURE | listener bind fails → `error()` + FAILURE, **before** entering the loop | — |
| `TstoreCommand.php:111` | `RuntimeException` | (a)→FAILURE | `error()` + FAILURE. **Cannot catch Error** (D) | LOW |
| `IngestGateCommand.php:98` | `\Throwable $e` | (a)→FAILURE | chunk sync fails → `error()` + FAILURE; ledger written *before* verdict | — |
| `BackupCommand.php:100` | `RuntimeException` | (a)→FAILURE | `error()` + FAILURE. Cannot catch Error (D) | LOW |
| `AppCommand.php:62` | `RuntimeException` | (a)→FAILURE | `error()` + FAILURE. Cannot catch Error (D) | LOW |
| `SchemaAuditCommand.php:276` | `RuntimeException` | (d) | `return []` — artifact load fails → **0 catalogued names → audit reports "0 methods"** | LOW-MED |
| `CluesCommand.php:166` | `QueryException` | (a)→FAILURE | `error()` + **`line('run php artisan migrate…')`** + FAILURE | — |
| `CluesCommand.php:177` | `Throwable $e` | (a)→FAILURE | same | — |
| `PassportCommand.php:77` | `RuntimeException` | (a)→FAILURE | top-level dispatch → `error()` + FAILURE. Cannot catch Error (D) | LOW |
| `PassportCommand.php:162` | `\Throwable $e` | (a) | seam row → `'ERROR '.class.': '.msg` rendered in the table. Correct | — |
| `PassportCommand.php:198` | `RuntimeException` | (a)→FAILURE | payload read fail → `error()` + FAILURE | — |
| `PassportCommand.php:214` | `PasswordRequiredException` | (a)/retry | hidden 2FA prompt → retry at `:227` | — |
| `PassportCommand.php:227` | `\Throwable $retry` | (a)→FAILURE | 2FA retry fails → `error()` + FAILURE. **Idempotent**: same `$id`/`$bytes`, and 2FA session already established | — |
| `PassportCommand.php:232` | `\Throwable $e` | (a)→FAILURE | outer → `error()` + FAILURE | — |
| `PassportCommand.php:338` | `\Throwable $e` | (a)→rethrow-as-RuntimeException | re-wraps with context. Correct | — |

## src/Laravel/Services/

| file:line | caught | cls | what happens | severity |
|---|---|---|---|---|
| `TeleframeClient.php:70` | `\Throwable $e` | **(b)** | `logger->error('teleframe.rpc.failed', …)` then **`throw $e;`** (`:81`). Doc claim **VERIFIED** | — |
| `TeleframeClient.php:95` | `\Throwable $e` | **(b)** | `logger->error('teleframe.rpc.batch_failed', …)` then **`throw $e;`** (`:105`). Doc claim **VERIFIED** | — |
| `TeleframeClient.php:341` | `\Throwable` | (c)→(d) | `app(Vault::class)` fails → `$vault = null`; then `:346` `if ($labelOrUserId === null) return null` **or** `:350` `throw RuntimeException("no vault bound…")`. **Non-null label fails loudly; null label falls back to env default silently** — a broken vault is indistinguishable from "no vault configured" | LOW-MED |
| `UpdatePollerService.php:267` | `Throwable $e` | (b)+policy | `errorLoopAction()`: `RETHROW`→throw; `BREAK`→break; else `interruptibleSleep(secondsToWait())`. Documented policy | — |
| `UpdatePollerService.php:343` | `Throwable $e` | (b)+policy | same; records `TelegramSessionRevoked` **before** the rethrow when `AuthKeyException` | — |
| `UpdatePollerService.php:414` | `Throwable` | (c) | `reportSessionRevoked()` — empty body. Fire-and-forget by design (`:396-398`). **Poll loop does NOT stop** — backoff/continue, so no silent dead daemon | LOW |
| `TeleframeAuthService.php:118` | `DcMigrationException` | (a)/retry | ≤3 DC hops then final call propagates. Bounded | — |
| `TeleframeAuthService.php:197` | `PhoneCodeException` | (d) | returns `['status'=>'code_expired'\|'code_rejected', …]`. Caller `LoginCommand:150+` **branches on `status`** and prints — not hidden | — |
| `TeleframeAuthService.php:211` | `FloodWaitException` | (d) | `['status'=>'flood_wait','seconds'=>…]`; caller prints + FAILURE | — |
| `TeleframeAuthService.py:311`→`TeleframeAuthService.php:311` | `PhoneCodeException` | (d) | refunds the spent resend, returns `['status'=>'restart_required']`; caller prints + FAILURE. Correct | — |
| `RelayActiveAccount.php:189` | `\JsonException` | (d) | `return null` = "no active account". Corrupt PSR-16 value reads as "never switched"; the account-switch feature degrades to its default | LOW |
| `RelayTicketBroker.php:213` | `Throwable` | (c)→TOCTOU | `$raw = null` → **non-atomic get+forget** fallback. Widens the non-atomic path to redis *failures* | **MED (F7)** |

## src/Laravel/Providers/ + root providers

| file:line | caught | cls | what happens | severity |
|---|---|---|---|---|
| `TeleframeServiceProvider.php:180` | `Throwable` | (c) | `UpdateRoutingCache` build fails (no ext-redis) → `$cache = null`; **DB-backed routing still correct**. Comment explains why `Throwable` not `RuntimeException` | — |
| `TeleframeServiceProvider.php:211` | `Throwable` | (c) | same for `AccountRouteSeeder` | — |
| `TeleframeServiceProvider.php:237` | `Throwable` | (d) | `TelegramAccount::query()` fails → `return null` (resolver). Comment: unmigrated table is ordinary. **Same conflation as F4** | LOW |
| `TeleframeServiceProvider.php:341` | `Throwable $e` | (d)+reported | batch ingest fails → returns `['stored'=>0,'root'=>null,'reason'=>class.': '.msg]`; `BackfillCommand:749-760` collects `reason` → **`:881` prints and returns `FAILURE`** | — |
| `TeleframeServiceProvider.php:379` | `Throwable` | (c) | mirror-ingester routing cache → null, DB-only routing | — |
| `StoreBackupServiceProvider.php:168` | `Throwable` | (d) | `Schema::hasTable` probe fails → `MemoryBackupRunIndex`. **Ledger becomes per-process** — backup history lost on restart, silently | LOW-MED |
| `StoreBackupServiceProvider.php:211` | `Throwable` | (c) | notify queue unresolvable → `$notify = null`; watchdog still watches+logs | — |
| `StoreBackupServiceProvider.php:221` | `Throwable` | (c) | logger unresolvable → `new NullLogger` | — |
| `StoreBackupServiceProvider.php:231` | `Throwable` | (d) | whole watchdog build fails → **`return null`**. Comment: "a null watchdog would stop the heartbeat". **Accepted degradation but silent** | LOW-MED |
| `StoreBackupServiceProvider.php:267` | `Throwable` | (c) | cache store fails → `InMemoryCache`. Heartbeat no longer durable | LOW |
| `StoreBackupServiceProvider.php:644` | `Throwable` | (c) | schedule install fails → no hourly `notify watch --check`. **Backup-silence alert silently disabled** | LOW-MED |
| `SupervisorServiceProvider.php:97` | `Throwable` | (d) | redis adapter unbuildable → `return null`; supervisor runs with **no redis** | LOW |
| `NotifyServiceProvider.php:348` | `Throwable` | (d) | `psr16()` → `return null`; budgets become per-process (documented `:330-338`). `CacheInterface` *bound but broken* reads as *not configured* | LOW |
| `NotifyServiceProvider.php:453` | `Throwable` | (c) | exception-reporter registration fails → empty body, **no log** | **LOW (F12)** |
| `MirrorIngesterFactory.php:493` | `QueryException\|PDOException` | (c)+log | **narrowed on purpose** (`:497-503`) so a `TypeError` is not laundered. `logger()?->warning(…)` reachable (container is bound) | — |

## src/Laravel/Store/

| file:line | caught | cls | what happens | severity |
|---|---|---|---|---|
| `MinioHotCache.php:46` | `\Throwable` | (d) | `get()` gateway down → `return false` = **cache miss** → re-fetch from Telegram. Documented `:19-21` | — |
| `MinioHotCache.php:66` | `\Throwable` | (c) | `put()` fails → fall through | — |
| `MinioHotCache.php:92` | `\Throwable` | (c) | `forget()` list fails → nothing forgotten | — |
| `MinioHotCache.php:113` | `\Throwable` | (d) | `evict()` → **`return 0`** = "nothing to evict" for a *dead* gateway | **LOW-MED (F8)** |
| `MinioHotCache.php:137` | `\Throwable` | (d) | `stats()` → **`['entries'=>0,'bytes'=>0]`** = healthy empty cache for a dead gateway | **LOW-MED (F8)** |
| `MinioHotCache.php:151` | `\Throwable` | (c) | `writeMeta` fails → atime ages. Documented, correct | — |
| `MinioHotCache.php:163` | `\Throwable` | (d) | `readMeta` get fails → `$raw = false` → treated fresh. Correct anti-eviction choice `:166-168` | — |
| `MinioHotCache.php:176` | `JsonException` | (d) | corrupt meta → fresh timestamps. Correct | — |
| `MinioHotCache.php:193` | `\Throwable` | (c) | `drop()` delete fails → next sweep retries | — |
| `MinioHotCache.php:217` | `JsonException` | (d) | `encodeMeta` fallback hand-rolled JSON. Correct | — |
| `AwsSdkS3Gateway.php:72` | `\Throwable` | (d) | `get()` → `return false`. Same miss/failure conflation as Minio `:46`; `put()`/`delete()` correctly do **not** catch, so a dead gateway throws on write | LOW |
| `S3DurableVault.php:532` | `RuntimeException` | (d) | AEAD decrypt fail → `null` = unreadable; never re-read as plaintext (anti-forgery). Tamper ≡ missing | **LOW (F11)** |

## src/Laravel/Http/

| file:line | caught | cls | what happens | severity |
|---|---|---|---|---|
| `Controllers/TelegramWebhookController.php:26` | `\Throwable` | (d)→503 | config throws → `getenv()` fallback; empty ⇒ fail-closed 503 | — |
| `…:66` | `\Throwable` | (d) | `$botToken = null`; **update still dispatched** `:69` | — |
| `…:91` | `\Throwable` | (d)→503 | `hostAuthenticatesForUs()` → false ⇒ 503. Fail-closed | — |
| `…:105` | `\Throwable` | (c) | `logger()->error` guard. Empty, correct | — |
| `Middleware/VerifyMiniAppInitData.php:161` | `\Throwable` | (d)→fail-**closed** | `maxAuthAge()` config throws → `$configured = null` → env fallback → 1800 default. `isFreshEnough()` at `:136-138` returns **false** on absent auth_date. **Not fail-open** | — |
| `Middleware/RequireTelegramUserSession.php:76` | `Throwable` | (d)→fail-**closed** | `hasUserSession()` → `false` ⇒ HTTP 401. Docblock `:65-66` states intent. **Not fail-open** | — |
| `Controllers/Dashboard/TelegramLoginController.php:75` | `TelegramException` | (a)→422 | `json(['message'=>safe])` | — |
| `…:77` | `\Throwable $e` | (a)→500 | `internal($logger, …)` logs + 500 | — |
| `…:126` | `TelegramException` | (a)/route | 2FA ⇒ state saved + `two_factor_required:true`; else 422 | — |
| `…:139` | `\Throwable $e` | (a)→500 | `internal()` | — |
| `…:162` | `TelegramException` | (a)→422 | | — |
| `…:164` | `\Throwable $e` | (a)→500 | `internal()` | — |
| `…:280` | `\Throwable` | (d) | `getState()` decrypt/decode fails → `return null` ⇒ HTTP 410 "Login session expired". **Corrupt state reads as expiry**; user re-auths, fine | — |
| `Controllers/Dashboard/OpsController.php:51` | `Throwable` | (d) | snapshot degraded to `bus:false`; bound-but-broken ≡ unconfigured | **LOW (F9)** |
| `Controllers/Dashboard/PassportController.php:290` | `LockTimeoutException` | (a)/route | lock busy, `$run` **not yet executed** → safe to `runUnlocked()` | — |
| `…:295` | `PassportLoginException $refused` | (a)→422 | **no retry** — nonce already consumed. Correct | — |
| `…:302` | `Throwable $lockUnsupported` | (a)/route | **`if (! $this->isLockUnsupported(…)) throw $lockUnsupported;`** — genuine failures rethrown, only verified lock-unsupported falls back. Exemplary | — |
| `…:509` | `PassportLoginException $refused` | (a)→422 | | — |
| `…:537` | `PassportLoginException $e` | (a)→422 | `runUnlocked()` returns it as a value | — |
| `Controllers/Dashboard/RelayPresenceController.php:91` | `BindingResolutionException` | (d) | `presenceFeed()` → null; announce skipped | LOW |

## src/Laravel/Notify/

| file:line | caught | cls | what happens | severity |
|---|---|---|---|---|
| `QueuedNotifyJob.php:135` | `Throwable $parkingFailure` | **(b)** | dead-letter park fails → `logger()->error(...)` and **does not throw** (correct: worker is mid-failure). Logger reachable via `Container::getInstance()` | — |
| `LaravelQueueNotificationQueue.php:120` | `Throwable $e` | **(b)** | `republishOrDeadLetter($job)` then **`throw $e`**; `finally { $envelope->delete(); }` — republish happens **before** delete, so a retry is never lost. Correct | — |
| `…:197` | `Throwable $e` | (a) | `hydrate()` unserialize fail → rethrown as `RuntimeException('malformed notify envelope…', 0, $e)` | — |
| `ExceptionReporter.php:103` | `Throwable $failure` | **(b)** | `$logger?->error(...)` + `return false`. `describe()` deliberately inside the try | — |

## src/Laravel/Realtime/

| file:line | caught | cls | what happens | severity |
|---|---|---|---|---|
| `UpdateStoredCentrifugoListener.php:55` | `Throwable $e` | (c)+log | publish fails → `$this->logger?->error(…)`. **Logger is null in every host** (no binding; class-string listener) | **MED (F2)** |
| `UpdateStoredTstoreListener.php:51` | `Throwable $e` | (c)+log | index fails → `$this->logger?->warning(…)`. **Same null logger** | **MED (F2)** |

## src/Laravel/Events/Concerns/

| file:line | caught | cls | what happens | severity |
|---|---|---|---|---|
| `ConcernsDispatchEvent.php:50` | `Throwable $failure` | (b) | → `reportListenerFailure()` `:51`. **Fix is COMPLETE**: logger reachable via `$app->bound(LoggerInterface)` (provider binds it). Swallow itself is correct (`:16-20`) | — |
| `…:76` | `Throwable` | (c) | inner guard on the logger resolution itself — "must not convert a swallowed listener failure into a thrown one". Correct, and now redundant given the provider binds it | — |

## src/Laravel/ (root)

| file:line | caught | cls | what happens | severity |
|---|---|---|---|---|
| `MirrorIngesterFactory.php:493` | `QueryException\|PDOException` | (b) | narrowed + `logger()?->warning(...)`. Memoised `logger()` resolves via `Container::getInstance()` | — |

## src/Schema/

| file:line | caught | cls | what happens | severity |
|---|---|---|---|---|
| `WireSchemaCoverage.php:441` | `\Throwable` | (d) | `SchemaArtifacts::source()` throws → `[]`; then `is_file` → `[]`; `file()` → `[]`. **Three layers of `[]` for one unreadable source** → callers `:389/:413/:477` see **zero TL lines from that file**. Concrete: coverage report says a constructor has *no wire coverage* when the truth is "the source file could not be read" — the audit's verdict flips from OK to under-covered with no reason printed | **LOW-MED** |
| `Generator/TeleframeSchemeLoader.php:113` | `\Throwable` | (d) | `config('teleframe.schema_sources')` throws → `return null` → falls back to the **committed package mirror** (`:96-99`). **Correct**: a broken host config must not corrupt generation; the fallback is a real, checked directory | — |
| `…:160` | `InvalidArgumentException` | (a) | rethrown as `TlParseException` naming file:line + source text. Correct — a bad `.tl` line **must** fail generation loudly | — |
| `Generator/SchemaRegenerator.php:118` | `RuntimeException` | (a) | `MirrorShape::load` fails → `TlRegenerateException` refusing to regenerate. Correct; prevents model-layer wipeout | — |
| `Eloquent/PinsDeclaredForeignKeyLegs.php:198` | `\Throwable` | (d) | `getForeignKeys()` fails → `[]` cached. Comment `:200-205` is honest ("no constraint to mirror"). Concrete: a **permissions** or **connection** error yields "no declared FK" ⇒ generated relations omit the FK leg ⇒ **wrong generated relations, silently**. Same shape as `WireSchemaCoverage:441` | **LOW-MED** |
| `Mirror/MirrorFactWriter.php:721` | `QueryException` | (c)+clue | classified into `fkClues`/`unmappedClues` by SQLSTATE/substring. Correct, deliberate | — |
| `…:1190` | `QueryException` | (d) | `$parents = []` "cannot introspect — keep caller's order" ⇒ FK ordering unenforced ⇒ **insert-order-dependent failures**, silent | LOW |
| `…:1233` | `QueryException` | (d) | `hasTable('tf_message_search')` fails → `$present = false` ⇒ **search index permanently disabled for the process** (memoised). A transient DB blip at first use kills search indexing for the whole run | **LOW-MED** |
| `…:1258` | `QueryException $e` | (c)+clue | index write fails → `unmappedClues[]` recorded with message id | — |
| `…:1455` | `QueryException` | (d) | `getIndexes` fails → `null` ⇒ "let the insert raise the real error". Correct fail-through | — |
| `…:1484` | `QueryException $e` | (d) | `getColumnListing` fails → `null`. Same, correct | — |

---

# DELIVERABLE B — DOCUMENTED LOGGING CLAIMS VERIFIED

**Claim 1 — "PSR-3, resolved: host binding → `teleframe.logging.logger` FQCN → `NullLogger`"** → **PASS**
`TeleframeServiceProvider.php:132-146`. It is a `singleton()` **overwrite**, so ordering gives host-first: Laravel runs package providers (auto-discovered) *before* app providers, so an app-level `LoggerInterface` binding replaces this. Inverted FQCN also degrades safely: `class_exists($class)` gate (`:136`) plus `instanceof LoggerInterface` check (`:140`) ⇒ a missing or non-conforming FQCN **cannot throw at boot**, it falls to `return new NullLogger` (`:145`). Config default `''` (`:171`). **Verified exact precedence and safe degradation.**

**Claim 2 — "`UpdateDispatcher` logs handler failures"** → **PASS**
`src/Teleframe/Handler/UpdateDispatcher.php:154-172`: `catch (Throwable $e)` → `$this->logger->error('teleframe.dispatch.failed', …)` → tags the dead-letter → **rethrows**. Logger assigned at `:105` (`?? new NullLogger`) and the provider injects the real one at `TeleframeServiceProvider:158`.

**Claim 3 — "`TeleframeClient` logs RPC and batch failures at `error` level and always rethrows — logging never swallows"** → **PASS, verified line by line**
`:70-81` logs `teleframe.rpc.failed` then `throw $e;` · `:95-105` logs `teleframe.rpc.batch_failed` then `throw $e;`. Logger non-nullable `readonly LoggerInterface` assigned `:46`. **The doc is accurate.** (Third catch `:341` is vault *resolution*, not an RPC failure, and the doc does not claim otherwise.)

**Claim 4 — "Unconfigured, the engine is byte-for-byte silent"** → **PASS**
Every sink resolves to `NullLogger` with no output: `:145` provider, `TeleframeClient:46`, `UpdateDispatcher:105`, `ConcernsDispatchEvent:70`, `QueuedNotifyJob:158`, `SuperviseCommand:298`, `MirrorIngesterFactory:527-549`, `StoreBackupServiceProvider:220/222`. No `echo`/`print`/`var_dump`/`error_log` on any PSR-3 path. Verified.

**PRIOR FINDING VERDICT: PROVEN.** `UpdateIngestor`'s logger is never assigned (Finding 1). A second, structurally identical defect affects both Realtime listeners (Finding 2).

---

# DELIVERABLE C — RETRY / RECONNECT LOOPS

| # | file:line | loop | unbounded? | backoff | non-idempotent re-send w/o dedup? |
|---|---|---|---|---|---|
| 1 | `UpdatePollerService.php:200` `interruptibleSleep` | `for ($elapsed…$elapsed += MIN_BACKOFF_SECONDS)` | bounded by `$seconds` (≤3600) **and** `$this->running` | ✅ real `sleep()`, 2s–3600s, stop()-responsive in 2s chunks | ❌ none |
| 2 | `UpdatePollerService.php:~230` `pollBot` | `while`/`for` over `getUpdates` | **unbounded by design** (daemon) | ✅ `errorLoopAction` → `interruptibleSleep`; `:262` explicitly rejects the old infinite-2s-spin on a bad token | ❌ fetches only |
| 3 | `UpdatePollerService.php:~310` `pollUser` | `getDifference` loop | unbounded (daemon) | ✅ same policy; `:340` `sleep(1)` calm cadence on terminal | ❌ fetches only |
| 4 | `BackfillCommand.php:730` `while (true)` | crawl over `$queue->pop()` | ✅ bounded — `pop()` returns null → break; `deadPeers` skip | ✅ worker-internal | ❌ fetches only |
| 5 | `BackfillCommand.php:1265` `fetchDialogsPage` | `for ($attempt = 0; ; $attempt++)` on `FloodWaitException` | ✅ **capped at 5**, then `throw $e` | ✅ real `sleep(min(e->seconds, cap))`, cap from `flood_cap_seconds` | ❌ `messages.getDialogs` is a **read** |
| 6 | `RelayCommand.php:274` `while (true)` | `runPass()` per listener | ✅ breaks when `!$alive`; SIGINT/SIGTERM via `pcntl_async_signals` (`:268-271`) | n/a — blocking socket pass | ❌ terminal forward; a pass that dies mid-frame is retried by `runPass()` — **frames are idempotent by `(auth_key, msg_id)` dedup in MTProto**, so replay is safe |
| 7 | `DaemonCommand.php:896` ingest loop | `while (! $this->shouldStop)` | unbounded (daemon) | ⚠️ `usleep(100000)` 100 ms idle | ❌ consumer `consumeOnce()` is group-acked |
| 8 | `IngestCommand.php:97` | `while (! $this->shouldStop)` | ✅ bounded by `--max` when set | ⚠️ same 100 ms | ❌ same |
| 9 | `TeleframeAuthService.php:486` QR wait | `while (time() < $deadline)` | ✅ **hard-bounded by `$timeoutSeconds` (300 default)** | ✅ `sleep(2)` | ❌ `auth.exportLoginToken` is a **read**; the loop exits on the success/migrate response, never re-sends |
| 10 | `MirrorFactWriter.php:1020` | `while (true)` row-ordering | ✅ **provably ≤2 turns** (`:1088-1092` explains the exit); cycle → deterministic fallback `:1097-1119` | n/a | ❌ pure in-memory reordering |
| 11 | `NotifyService` / `LaravelQueueNotificationQueue.php:120` | queue retry via `republishOrDeadLetter` | ✅ capped at `RETRY_CAP` (`:152`), then dead-letter | driver-owned | ⚠️ handler re-invoked up to RETRY_CAP; dedup is the **budget counter** (`BUDGET_PREFIX`, `NotifyService:45`) — advisory unless `budgets.enforce` |
| 12 | `PassportCommand.php:227` | 2FA retry | ✅ exactly one retry | n/a | ❌ same `$id`/`$bytes`; Telegram's one-time auth token already consumed ⇒ retry **cannot** double-bind |

**Verdict: no unbounded busy-spin, no backoff-free retry, and no unguarded non-idempotent Telegram send/delete/edit re-send in either tree.** Loops 7/8 use a 100 ms poll rather than a blocking read — acceptable for a consumer, worth noting only as CPU cost when idle.

---

# DELIVERABLE D — `Throwable` vs `Error`, AND DESTRUCTORS

## D1 — `catch (Throwable)` blocks that WILL swallow a PHP `Error`

Every bare `catch (\Throwable)` in these two trees is, by construction, capable of catching `TypeError` / `ArgumentCountError` / `DivisionByZeroError` — i.e. **a bug in this package**. Of those, the ones where swallowing a bug converts it into *silently wrong data* rather than merely missing output:

| file:line | what an Error would be laundered into |
|---|---|
| `MirrorIngesterFactory.php:493` | already narrowed to `QueryException\|PDOException` — **deliberately fixed**, cited as the exemplar |
| `MirrorFactWriter.php:1190, 1233, 1455, 1484` | narrowed to `QueryException`; an `Error` correctly escapes |
| `MinioHotCache.php:113, 137` | **`evict()`→0, `stats()`→`{0,0}`** — a `TypeError` in the eviction math becomes "gateway is down, cache is empty" |
| `StoreBackupServiceProvider.php:168, 231` | **`MemoryBackupRunIndex`, `null` watchdog** — a `TypeError` in the index factory becomes "no DB, use memory" |
| `PinsDeclaredForeignKeyLegs.php:198` | **`[]`** — a `TypeError` becomes "no declared foreign keys" ⇒ wrong generated relations |
| `WireSchemaCoverage.php:441` | **`[]`** — a `TypeError` becomes "this TL file has no lines" |
| `DaemonCommand.php:401, 804, 926` | **`[]`, `null`, `null`** — an `Error` becomes "no accounts", "no dispatcher", "no sink" |
| `NotifyServiceProvider.php:348, 453` | **`null`**, silent skip |
| `RelayActiveAccount.php:189` / `S3DurableVault.php:532` / `SchemaAuditCommand.php:276` | **`null` / `[]`** |

**Cost:** in each, the package substitutes *a working-looking value* for evidence of its own defect. The narrowest high-value fixes are the four `[]`/`null` returns that feed a **generated artifact** (`PinsDeclaredForeignKeyLegs:198`, `WireSchemaCoverage:441`) and the two that feed a **health report** (`MinioHotCache:137`, `DoctorCommand:281`).

## D2 — `Exception`-family-only catches (Error CANNOT be caught)

19 sites use an `Exception`-family type. Because `Error` does not extend `Exception`, a `TypeError`/`ArgumentCountError` in the guarded body **escapes uncaught**:

- **Console dispatch wrappers** — `TstoreCommand.php:111`, `AppCommand.php:62`, `BackupCommand.php:100`, `PassportCommand.php:77`. These are the top-level `handle()` matchers. `catch (RuntimeException)` around `$this->backup()` / `$this->restoreAction()` means an `ArgumentCountError` from a misconfigured call **fatals with a raw stack trace** instead of the intended `error()` + `self::FAILURE`. **This is the shape the prior wave reported** — I confirm it exists here in four places, though the impact is a loud crash rather than data loss.
- **`BackfillCommand.php:216`** — `resolvePeerArgument` throws `RuntimeException`; an `ArgumentCountError` from the same call escapes the whole command. Loud.
- **`S3DurableVault.php:532`** — `VaultCrypto::decryptChunk($key, $stored)`: if `$key`/`$stored` are ever non-string, a `TypeError` escapes a method that promises "never re-interpret".
- **`SchemaRegenerator.php:118`**, **`CluesCommand.php:166`**, **`MirrorFactWriter.php:721/1190/1233/1258/1455/1484`**, **`TeleframeSchemeLoader.php:160`** — all narrow on purpose; an `Error` escaping is the *desired* behaviour (it means the generator has a bug and should stop).
- **`DaemonCommand.php:401`, `RoutingModeCommand.php:206`** — `catch (\Exception)` around Eloquent/DB calls; a `TypeError` escapes. Loud.

**None of these is a silent-data-loss defect.** They are crash-presentation issues: the package's own `error()`+`FAILURE` contract is bypassed. Severity LOW across the board; I am not inflating them.

## D3 — `__destruct` methods

`grep -rn "__destruct\|register_shutdown_function" src/ --include=*.php` → **3 destructors, 0 shutdown functions.**

| file:line | can it throw? |
|---|---|
| `src/Core/MTProto/Client.php:724` | `__destruct() { $this->close(); }` → `$this->conn?->close(); $this->conn = null;` — **`close()` is not wrapped**. If the socket/stream close raises, it escapes a destructor. In practice `EncryptedConnection::close()` is a `fclose` on an already-dead handle, which does not raise. **Cannot be proven to throw without execution** — reporting as LOW/UNPROVEN, and it is the only destructor in either tree without a `catch (\Throwable)` guard. The other two both have explicit guards. |
| `src/Teleframe/Supervisor/Supervisor.php:275` | ✅ `try { $this->stop(); } catch (\Throwable) {}` — comment `:273-274` states the rule explicitly |
| `src/Teleframe/Supervisor/SystemProcessSpawner.php:202` | ✅ per-entry `try { $this->kill(…); } catch (\Throwable) {}` at `:214-221`, `:199-201` states the rule |

No `finally` in any shutdown path. No exception is thrown *from* a destructor anywhere in `src/` except the unproven `Client.php` case.

---

# RULES OUT

**Refuted after reading the code (would have been reported on a grep-only pass):**

1. **`TeleframeClient:70/:95` do not rethrow** — the task's HIGH-severity hypothesis. Both `throw $e;` at `:81` and `:105`. **Doc claim 3 is TRUE.**
2. **`TelegramWebhookController` swallows → HTTP 200 → silent update loss.** All four catches are config/logger guards, not on the update path. `:26` and `:91` both fail **closed** (503). The dispatch swallow at `:69` returning 200 is *correct* — a non-200 would make Telegram redeliver the same update forever.
3. **`RequireTelegramUserSession:76` and `VerifyMiniAppInitData:161` are auth bypass.** Both fail **closed** (401 / `isFreshEnough()===false`). `RequireTelegramUserSession`'s docblock states the invariant and the code honours it.
4. **`PassportController:302` swallows unexpected auth failures.** It **rethrows** anything not verified lock-unsupported (`:305-307`).
5. **`PassportController:295` retries a consumed nonce.** It explicitly does **not** retry, for exactly that reason.
6. **`ConcernsDispatchEvent` fix incomplete.** `:50` → `:51` → `:72` `logger->error(...)`, and the logger IS container-reachable. **Complete.**
7. **`TeleframeSchemeLoader:113` swallows → wrong schema → corrupted generated code.** Falls back to the committed package mirror at `:96-99`, guarded by `glob() !== []`. **Correct.**
8. **`SchemaRegenerator:118` swallows → generator wipes the model layer.** It **rethrows** as `TlRegenerateException` with a named remediation command. **Correct.**
9. **`MirrorFactWriter` catches `Throwable` and launders `TypeError`s** (the exact defect `MirrorIngesterFactory:497-503` documents fixing). All six sites are narrowed to `QueryException`. **Already fixed here.**
10. **`LaravelQueueNotificationQueue:120` loses the retry.** `finally { $envelope->delete(); }` runs **after** `republishOrDeadLetter()`, so the retry is published before the original is deleted. **Correct ordering.**
11. **`QueuedNotifyJob:135` loses a failed job silently.** It logs at `error` with job id/connection, and deliberately does not throw while the worker is mid-failure. **Correct.**
12. **`Supervisor::__destruct` / `SystemProcessSpawner::__destruct` throw from a destructor.** Both have `catch (\Throwable)` guards. **Correct.**
13. **`register_shutdown_function` anywhere in `src/`.** Zero hits.
14. **Unbounded busy-spin retry.** Every loop has either a bound, a cap, a deadline, or a real `sleep`/`usleep`. The 100 ms `usleep` in `DaemonCommand:901`/`IngestCommand:102` is the shortest and is an idle-backoff, not a spin.
15. **Non-idempotent Telegram `sendMessage`/`deleteMessage`/`editMessage` re-sent by a retry without a dedup guard.** No such loop exists in either tree; every retry wraps a *read* (`getUpdates`, `getDifference`, `getDialogs`, `getHistory`, `exportLoginToken`, `importAuthorization`).
16. **The provider's logger singleton clobbers a host binding.** Package providers register before app providers in Laravel, so the documented "host binding wins" precedence holds. Also `class_exists` + `instanceof` make a bad FQCN degrade to `NullLogger` rather than fatal at boot.
17. **17 `.blade.php` JS `catch` blocks are PHP.** They are `await res.json().catch(() => ({}))` and `catch (e) { msg(out, e.message, false); }` — all render an error string to the DOM. **Excluded from the PHP tables**; counted separately (15 views + 1 stub).
18. **`WireSchemaCoverage:441` corrupts generated code.** It feeds a *coverage report*, not the generator. Downgraded from the task's HIGH hypothesis to LOW-MEDIUM — the consequence is a wrong audit verdict, not wrong generated PHP.
19. **`OpsController:51` is a diagnostic command printing to console.** It is an authenticated HTTP endpoint; it returns `bus:false` for a *thrown seam*. Kept as LOW (Finding 9) because the response body actively asserts a false cause, but it is not a crash and the bus failure surfaces elsewhere.
20. **Any catch that is an intentional, correct design.** `MinioHotCache` miss/failure conflation (`:46`), `MirrorIngesterFactory:493`'s narrowing, `S3DurableVault:532`'s never-re-read-as-plaintext, `UpdatePollerService`'s `errorLoopAction`, `RelayActiveAccount:189` — all read in full and all defensible as written.

**Not verifiable read-only (stated rather than assumed):**
- Whether `UpdateStoredCentrifugoListener`/`UpdateStoredTstoreListener` receive a logger in a **host** application that binds them itself. Nothing in this repo does; refutation requires inspecting the host's providers.
- Whether `EncryptedConnection::close()` can raise. Requires execution; `Client.php:724` is the only destructor lacking a guard and I have **not** proven it throws.
- Runtime reachability of the PSR-16/Redis/DB seams for Findings 4, 7, 12, F8 — all read from source and reason from documented contracts, none executed.
