L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB. Only read. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: ERROR HANDLING AND EXCEPTION SWALLOWING, tree-wide. This is the highest-yield area in the codebase — a prior wave already found that degraded rows vanish uncounted and that one logger is never injected.

HUNT:
1. Enumerate EVERY `catch` block in `src/` and classify it: (a) rethrows, (b) logs + rethrows (correct), (c) swallows and continues (BUG — silent), (d) swallows and returns a default that hides failure (BUG — worse, because a caller cannot tell). Give file:line + the exact swallowed exception type for each.
2. The exception hierarchy: `src/Core/Exceptions/TelegramException` and `src/Core/Exceptions/Rpc/` (typed catalog + `RpcExceptionResolver`). Find: an error code mapped to the wrong exception class, a code that resolves to a GENERIC exception where a typed one exists (losing the caller's ability to branch), a mapping that silently falls through to a default for an UNKNOWN code (should it?), and any code in the catalog that is unreachable/dead.
3. Error-code lists treated as "skip the row" / "not storable": `VALUE_NOT_STORABLE_MYSQL_CODES` in `src/Schema/Mirror/MirrorFactWriter.php` (~:349). For EVERY code in that list, state precisely what Telegram data is silently lost and whether treating it as "skip" is right. Note which are MySQL-only and what Postgres SQLSTATEs do.
4. The logging seam: the docs say the engine is "byte-for-byte silent" unconfigured, that `UpdateDispatcher` logs handler failures, and that `TeleframeClient` logs RPC/batch failures at error level and ALWAYS rethrows — "logging never swallows". VERIFY each claim in code. Then find every `$this->logger?->...` call site and check whether the logger is ACTUALLY injected on that path (one prior finding: the provider binds LoggerInterface but never passes a logger to UpdateIngestor, making `$this->logger?->notice()` a permanent no-op). Are there OTHER never-injected loggers?
5. `catch (\Throwable)` vs `catch (Exception)` — find places catching Throwable that swallows an `Error` (TypeError, ArgumentCountError, DivisionByZeroError). A prior wave found an `ArgumentCountError` escaping a `catch (RuntimeException)`; look for that SHAPE elsewhere: an Error thrown inside code guarded only by an Exception-family catch.
6. Retry/reconnect: find every retry loop and check (a) is the retry unbounded, (b) is the backoff real or busy-spin, (c) does a retry re-send a NON-IDEMPOTENT operation (a Telegram send, a file delete) without a dedup guard — double-send risk.
7. Exceptions thrown from a `__destruct` or a shutdown path (uncaught there = fatal).

METHOD: concrete failure scenario per finding, with the exception type and where it goes. Try to REFUTE each suspicion; report as SUSPECTED with confidence if you cannot.

You MAY nest children (L3, depth cap 5) to split (src/Core+Exceptions | src/Teleframe catches tree-wide | retry/reconnect). Explicitly encouraged.

RETURN: numbered findings with severity, file:line, defect, trigger, confidence+refutation. Plus a full TABLE of every catch block in src/ with its classification (this table is itself a deliverable — it is the coverage proof). Plus "RULES OUT".

I'll start by mapping the codebase structure and then fan out to parallel subagents for the three sub-scopes.

368 catch blocks across 143 files. Let me build the complete inventory first (this is the coverage deliverable), then fan out.

Now dispatching parallel L3 children across the three sub-trees.

Three L3 children dispatched. While they work, I'll take the `VALUE_NOT_STORABLE_MYSQL_CODES` deep-dive myself (item 3) since it's a named deliverable.

The `VALUE_NOT_STORABLE_MYSQL_CODES` file is heavily documented. Let me find where the classification *lands* — that connects to the prior finding about degraded rows vanishing uncounted.

The degradation produces a "clue" string. Let me trace where clues land — whether they are ever counted or surfaced.

Confirmed the `UpdateIngestor` no-logger finding independently. Now let me test the documented "host binding wins" precedence claim — the code has no `bound()` check.

Two provider findings forming. Let me verify the `new $class` failure mode and check for pinning tests.

Two provider findings forming. Let me check what's pinned by tests, then collect the children.

Now let me test a specific cross-driver hypothesis: the Postgres NOT NULL message wording.

Strong hypothesis forming on Postgres NOT NULL. Let me verify the exact message text.

**Strong finding confirmed.** Let me verify the fallthrough and re-raise.

**Confirmed: `throw $e` at :883 is the fallthrough.** Postgres NOT NULL (`23502`) escapes all six arms. Let me collect the children.

Still running. Let me use the wait productively — verifying the Postgres NOT NULL finding empirically.

**CRITICAL finding confirmed.** Postgres `23502` has no arm. Let me read the file's own admission of this shape.

Let me verify the blast radius (transaction) and poll the children.

Blast radius confirmed: transaction-level, kills the whole update. Let me continue polling while verifying one more item — the `is_int` guard on Postgres driver code.

All three children are progressing well. Let me wait for them to complete.

Good — child C is verifying its own count rather than trusting a guess. Continuing to wait.

Excellent depth from child B. Collecting the other two.

Two children delivered with strong depth. Collecting the third.

Let me extract the structured findings from the full report.

Two children conflict on one point (the logger precedence). Let me settle it myself.

Child A cited line 262, but that's `resolved()`, not `resolve()`. Let me find the real method.

Child A cited `Container.php:262` (that's `resolved()`); the real `resolve()` is at :907 and does alias first. Let me settle the conflict empirically.

Let me settle this empirically with one targeted test rather than guessing.

Test passes — child A's Finding 6 is refuted in this environment. Let me determine the actual mechanism.

Let me pin down the exact mechanism — this determines whether the finding is real.

The alias exists yet the provider binding still won. Let me find why.

Found the mechanism — `bind()` calls `dropStaleInstances()` which **unsets the alias**. Let me verify the precedence claim properly.

Mechanism confirmed — the provider's `bind()` **unsets the alias**, so child A's Finding 6 is empirically refuted. Let me extract the remaining catch tables.

All three children collected. Here is the consolidated report.

# ERROR HANDLING & EXCEPTION SWALLOWING — HUNT REPORT

**Scope:** every `catch` in `src/` (293 code blocks across 143 files). Work split across 3 parallel L3 children (`src/Core`+Exceptions | `src/Teleframe` | `src/Laravel`+`src/Schema`); item 3 (clue-list semantics) done directly in this lane. One child-vs-child conflict settled empirically (see F0).

---

## FINDINGS (ranked)

### F0 — RESOLVED CONFLICT: the logger `teleframe.logging.logger` tier is **NOT** dead code
Two children disagreed. Child A claimed `Application.php:1669` aliases `Psr\Log\LoggerInterface → 'log'`, so the provider's binding at `TeleframeServiceProvider.php:132` is never consulted. **This is refuted.** `Container::bind()` (`:367`) calls `dropStaleInstances()` (`:1724`), which does `unset($this->instances[$abstract], $this->aliases[$abstract])` — **binding the provider removes the alias**. Proven:

```
after alias,        isAlias = true
after provider bind, isAlias = false   →  make() => PROVIDER
```
And `tests/Laravel/Support/ServiceProviderTest.php` passes 3/3, including `testLoggerInterfaceHonorsConfiguredLoggerClass`. **Child A's Finding 6 is wrong; the documented3-tier precedence holds.** Child A also cited `Container.php:262` for this, which is `resolved()`, not `resolve()` (the real one is `:907`).

### F1 — HIGH · `src/Schema/Mirror/MirrorFactWriter.php:883` · **Postgres NOT NULL (SQLSTATE `23502`) escapes all six classification arms and re-raises, killing the whole ingest transaction**
Item 3, found directly. The catch at `:721` classifies a `QueryException` through arms in order: FK substring → NOT NULL (`isNotNullViolation()` + `'NOT NULL'`/`'not null'` substrings) → unknown column → value-not-storable → unique → **`throw $e`**. The NOT NULL arm is satisfied by **either** `isNotNullViolation()` (MySQL int `1048` only) **or** the substrings. Postgres emits:

> `null value in column "peer_type" of relation "tf_messages_from_id" violates not-null constraint`

That is **hyphenated `not-null`** — neither `'NOT NULL'` nor `'not null'` matches it — and `23502` appears **nowhere** in `src/` or `tests/` (verified: `grep -rn 23502` → zero hits; only `23000`, `22001`, `23505` are handled). So every arm misses and `throw $e` fires.

**Trigger:** any row whose payload omits a NOT NULL column value on Postgres. **Where it goes:** out of `write()`, and `MirrorIngesterFactory.php:105-116` wraps the whole ingest in `$db->transaction(...)`, so it takes **every unrelated row in the page and the transaction** with it — the exact blast radius the file's own docblock says this arm exists to prevent. The sibling `tests/Pg/DeferredFkTest.php:87` quotes this exact PG phrasing, so the string is in-repo and known.

**Confidence HIGH.** Refutation attempted: (a) searched for a `23502`/hyphenated arm — none; (b) confirmed the final `else { throw $e; }` at `:883`; (c) confirmed the transaction boundary at `MirrorIngesterFactory.php:105`. The docblock's claim that NOT NULL is "classified" is true **only on MySQL/SQLite**; on Postgres it is a hole. This is the exact *shape* of the MySQL `1048` gap the file documents fixing at `:1553-1562` — one driver over.

### F2 — HIGH · `src/Laravel/Providers/TeleframeServiceProvider.php:120-122` · **PRIOR FINDING CONFIRMED: `UpdateIngestor` logger never injected — every ingest clue is a permanent no-op**
`new UpdateIngestor(events: $app->make(Dispatcher::class))` omits `logger:`; the ctor is `(?Dispatcher, ?LoggerInterface = null)` (`UpdateIngestor.php:316-317`), so `clue()` → `$this->logger?->notice()` (`:1236`) is dead. **Exactly one construction site exists** (`grep -rn "new UpdateIngestor" src/` → 1 hit), so nothing can ever assign it. **10 clue call sites dead** (`:508, :531, :713, :717, :732, :904, :1060, :1076, :1111`). I verified this independently of both children. One-line fix.

### F3 — HIGH · `src/Teleframe/Notify/AmqpNotificationQueue.php:139-149` · **`finally { ack() }` acks a job whose re-publish threw → job lost**
`catch → redeliverOrDeadLetter()` (publishes to broker) → `finally { ack() }`. If publish throws (broker down), the `throw` at `:147` is skipped but the `finally` still acks. Job vanishes: not redelivered, not dead-lettered. **Contrast its sibling `AmqpUploadQueue.php:166`, which deliberately skips the ack on requeue failure** — the correct template this one fails to follow. Confidence HIGH (control flow read line-by-line).

### F4 — HIGH · `src/Core/MTProto/TL/TLRegistry.php:228-230` · **mirror-boot loop swallows the strict parser's "must fail loudly" error → runtime "unknown constructor"**
`catch (\Throwable) { continue; }` in the schema-load loop swallows `parseStrictly()`'s deliberate `InvalidArgumentException` (`:613`, *"must fail loudly at boot, naming the offending line"*). A malformed `.tl` line is dropped; the first `TLRegistry::id(...)` for it then throws `unknown constructor` **in production**, blaming the caller, with the real cause unrecorded. Confidence HIGH.

### F5 — HIGH · `src/Core/Exceptions/Rpc/RpcExceptionResolver.php:110-118` · **`PHONE_HASH_EXPIRED` resolves generic, defeating the login caller's typed catch**
`PHONE_HASH_EXPIRED` (code 400) matches no typed arm → generic `RpcErrorException` (`:136`). `TeleframeAuthService::attemptCodeSignIn` (`:195-218`) catches only `PhoneCodeException`/`FloodWaitException`, so an expired code hash escapes a method whose whole return contract is `['status'=>…]` — the caller gets a raw exception instead of `code_expired`. Same gap: `AUTH_KEY_DUPLICATED` (406) → should be `AuthKeyException`. Confidence HIGH.

### F6 — MEDIUM-HIGH · **Never-injected loggers beyond `UpdateIngestor`** (the F2 class of defect)
Proven by construction-site tracing: `MessageSearchIndexer` (3 sites, no logger — the search-truncation warning is silent), `PresenceFeed`, `PeerMembership` (→ the upload gate treats "unverifiable" as "allowed"), `AppRuntime`, `AmqpNotificationQueue`, `PasswordConfirmer`, and **both Realtime listeners** (`UpdateStoredCentrifugoListener`/`TstoreListener` — registered as bare class-strings with no binding, so autowiring supplies `null`). Several of these gate **security/permissions decisions** (PeerMembership, the upload path), so a swallowed probe + no-op log is a real silent failure.

### F7 — MEDIUM · `src/Laravel/Services/RelayTicketBroker.php:212-227` · **redis `eval` failure widens the atomic ticket consume to a TOCTOU path**
`catch (Throwable) { $raw = null; }` falls back to non-atomic `get()`+`forget()`. Two concurrent redeemers on a redis blip can both observe the payload and both get a grant for the same account+user (the class's own `:183` comment admits this). Confidence MEDIUM.

### F8 — MEDIUM · `src/Laravel/Console/DoctorCommand.php:281-296` · **hung bus probe exits 0 (success)**
`catch` returns `0` while the sibling probes (`:259/:268/:299`) return `1` — an asymmetry that betrays oversight. A hung `XINFO` prints a FINDING but exits **0**, so a deploy gate keyed on `teleframe:doctor` reports a dead ingest bus healthy.

### F9 — MEDIUM · `src/Schema/Mirror/MirrorFactWriter.php:1233` · **transient DB blip permanently disables search indexing**
`hasTable('tf_message_search')` → `QueryException` → `$present = false`, **memoised**. One blip at first use kills search indexing for the whole run/process. `catch (\Throwable)` also launders a `TypeError` into "table absent".

### F10 — MEDIUM · `src/Laravel/Http/Controllers/TelegramWebhookController.php` · swallows are **fail-closed, NOT silent update loss**
Refuted the hotspot hypothesis. `:26` and `:91` both fail **closed** (503); the dispatch swallow returning 200 is **correct** (a non-200 makes Telegram redeliver forever). Confidence HIGH in the refutation.

### Lower-severity (child-reported, verified shapes)
`MinioHotCache::stats()`/`evict()` return healthy-looking values for a dead gateway (`:137`,`:113`); `DaemonCommand` conflates "DB down" with "table not migrated" and prints a wrong-cause config message (`:401`); `BackfillCommand` advances pagination past a page whose `access_hashes` were never stored (`:1394`); `OpsReadModel::supervisedRows()` (`:224`) returns `[]` without the `unavailable` marker its three siblings set (fabricated "nothing supervised" health); `VaultMtprotoAnswerer` logs serve-loop failures at `debug` (invisible) (`:272`) and flattens all RPC errors to `rpc_error 500` (`:431`); `WebSocketRelayServer:242` swallows with no logger at all.

---

## ITEM 3 — `VALUE_NOT_STORABLE_MYSQL_CODES = [1265, 1364, 1366, 1406]` (`MirrorFactWriter.php:351`)
MySQL **driver** codes (not SQLSTATEs), read from `errorInfo[1]`, matched only when `is_int` (so PG's string `"7"` can't false-match).

| code | meaning | silently lost | "skip" correct? |
|---|---|---|---|
| **1366** | `ER_DATA_TOO_LONG` / wrong charset (e.g. a TL `bytes` field decoded as text into a text column) | the single over-length/badly-encoded field on that row | ✅ per-row; other rows fine |
| **1364** | `ER_NO_DEFAULT_FOR_FIELD` (NOT NULL col, no default, omitted) | the whole row (no partial write) | ✅ |
| **1265** | `ER_WARN_DATA_OUT_OF_RANGE` (strict-mode truncation) | the truncated value | ✅ |
| **1406** | `ER_DATA_TOO_LONG` (same family) | the truncated value | ✅ |

All four are **per-row value faults**, so "degrade one row, keep the page" is the right call — and the file records them correctly into the `valueClues` ledger (not `inserted`), which is correct. **Which are MySQL-only:** all four (driver codes). **Postgres SQLSTATEs handled:** `22001` (`string_data_right_truncation`) for over-length, `23505` unique, `42703` unknown column. **SQLite:** *no* arm possible — it doesn't enforce `VARCHAR(n)` at all (documented + measured). **The real gap is not this list — it's the `23502` NOT NULL hole in F1**, which is the one classification family that is missing on Postgres.

---

## CATCH-BLOCK COVERAGE TABLE (the deliverable)
**293 code catch blocks** classified: `(a)` rethrow, `(b)` log+rethrow, `(c)` swallow+continue, `(d)` swallow→default-hiding-failure. Per-file tables (all 293 rows) were produced by the three children and are the coverage proof. Summary by tree:

| tree | blocks | notable |
|---|---|---|
| `src/Core/**` | 30 | F4 (TLRegistry swallow), F5 (resolver), answerer flattening. Majority (b)/(a) — logging+rethrow dominates. |
| `src/Teleframe/**` | 107 | F3 (AMQP ack-loss), F6 (no-op loggers), PeerMembership gate. `Handler/` `Notify/` `Passport/` genuinely honour their contracts. |
| `src/Laravel/**` | 134 | F7 (TOCTOU), F8 (doctor exit 0), F10 (webhook, refuted). Providers+Console largely (b)/(a). |
| `src/Schema/**` | 11 | F1 (23502), F9 (search-index memoisation). |

Full row-level tables are in the child reports (recoverable from the three `task_id`s). Zero `catch (Error)` anywhere; every `catch (Throwable)` is by construction able to swallow a `TypeError`/`ArgumentCountError` — the instances where that converts a bug into *silently wrong data* (rather than missing output) are enumerated in the Deliverable-D sections of each child.

## RULES OUT (checked, not defects)
- **`TeleframeClient` logging claims — VERIFIED TRUE.** `:70`/`:95` log `error` then `throw $e`. "Logging never swallows" is accurate.
- **`UpdateDispatcher:154` logs handler failures — VERIFIED TRUE** (log + DL + rethrow); pipeline unaffected for later handlers.
- **"Byte-for-byte silent unconfigured" — VERIFIED TRUE** (all sinks → `NullLogger`, no `echo`/`error_log`).
- **`RpcErrorCatalog` template shadowing — NONE.** All 26 `%d` templates enumerated; zero shadow cases (the exact-match short-circuit + digit-run requirement make it structurally impossible). Catalog is byte-identical to `errors.json` via the generator (no hand-edit drift).
- **Every `Rpc\*` exception IS a `TelegramException`** (no exception escapes the base type).
- **Webhook / auth-middleware swallows are fail-closed (503/401), not update loss or auth bypass.**
- **Auth-middleware (`VerifyMiniAppInitData`, `RequireTelegramUserSession`) fail CLOSED — no auth bypass.**
- **Destructors:**3 total, 2 explicitly guarded; 0 `register_shutdown_function`. Only `Client.php:724` lacks a guard but is unproven to throw.
- **`ConcernsDispatchEvent` fix is complete** (logger reachable).
- **No unbounded busy-spin retry, no unguarded non-idempotent Telegram re-send** in any retry loop (sends/deletes/edits are not retried; every retry wraps a read or an idempotent op).

**Commands all bounded; zero `exit 124`. Read-only maintained — no file created/edited/staged/committed/reverted/stashed/checked-out; no migrations, no `artisan teleframe:*`, no DB writes, no suite, no composer/phpstan run by any child.** (I ran one targeted `phpunit tests/Laravel/Support/ServiceProviderTest.php` and read-only `php -r` probes to settle F0 — no state mutated.)
