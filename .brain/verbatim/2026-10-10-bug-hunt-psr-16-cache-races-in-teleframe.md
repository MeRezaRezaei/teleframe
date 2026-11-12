You are L3, a READ-ONLY bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agent lanes editing concurrently).

ABSOLUTE RULES (violating these fails the lane):
- NEVER edit, create, stage, commit, revert, stash, or checkout any file. NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. READ ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit code 124 is a named failure — report it, do not loop on it.
- Do not run `git add`, `git stash`, `git checkout`, `git commit`, `git restore`, `git clean`.
- Do NOT run the full test suite or phpstan (other lanes / CI do that).

YOUR SLICE: PSR-16 / cache read-modify-write races, tree-wide.

This codebase has NO atomic multi-key PSR-16 operation. So every "set key then set index", "set then bump generation", "get counter then set counter+1", "append then trim" over a PSR-16/cache/Redis-backed store is a read-modify-write race unless it is inside a Lua script or a lock.

TASK:
1. ENUMERATE EVERY PSR-16 / cache usage in `src/` with file:line. Grep for: PSR\SimpleCache, Cache::, cache->, ->get(, ->set(, ->setex, ->has, ->delete, ->clear, PSR-16 interfaces, Redis clients, Repository contracts, \Illuminate\Contracts\Cache, remember(), rememberForever(), pull(), add(), increment(), decrement().
2. For EVERY site, classify the pattern:
   - single-key set (atomic by itself) — list but not a finding
   - multi-key / read-modify-write — CANDIDATE
   - get-then-decide-then-set (TOCTOU) — CANDIDATE
3. For each CANDIDATE, prove reachability: name the caller chain (which command, event, handler, consumer loop, or HTTP route reaches it) and say what two concurrent actors would be (two requests, two workers, daemon + command, retry + original).
4. For each confirmed finding give TWO concrete interleavings (A and B), each with the specific writer steps interleaved, and the exact resulting corruption (lost update, torn index, stale generation, lost wakeup, unbounded key, etc.).
5. REFUTE each suspicion you can. Explicitly list refuted candidates with the reason (e.g. "single key, no pair", "caller is single-threaded CLI with a lock held above", "value is idempotent so the race is harmless").
6. Note read-your-writes hazards: read through cache on one connection immediately after writing through the cache on another, or after writing through the DB.

Severity: CRITICAL (corrupts durable state / loses data / security), HIGH (lost update or lost wakeup in normal operation), MEDIUM (race only under retry or duplicate delivery), LOW (theoretical, requires exact timing).

CONFIDENCE: high/medium/low, with the refutation attempted for each.

RETURN a numbered findings list (severity, file:line, defect, interleaving A, interleaving B, confidence + refutation), then a COVERAGE TABLE listing every PSR-16/cache site you found with atomic-protected yes/no/na and one-line reason, then a "RULES OUT" section. Be exhaustive on the coverage table — a missed site is worse than a shallow finding.

I'll start by registering in the lane registry, then enumerate all PSR-16/cache usage.

Registry append is a file write — the lane's absolute READ-ONLY rule overrides the registration gate, so I'm skipping it. Proceeding to enumeration.

Enumerating. Now reading the core cache-bearing files in parallel.

Found something significant in `RelayTicketBroker`. Verifying the prefix behavior.

Found a likely critical defect. Verifying hard.

I have enough evidence. Compiling the report.

# PSR-16 / Cache Read-Modify-Write Race Audit — Teleframe

**Method:** full grep sweep of `src/` for `Psr\SimpleCache\CacheInterface`, `Illuminate\Contracts\Cache\Repository`, `Cache::`, `RedisConnectionContract`, `CacheInterface::class`, plus every `->get/->set/->put/->forget/->has/->add/->increment/->delete` call on a cache-typed receiver. 62 files carry a cache seam; 34 have a live cache call site. No files were written (the lane's READ-ONLY rule overrides the registry-append gate).

---

## FINDINGS

### 1. `src/Laravel/Services/RelayTicketBroker.php:198-224` — CRITICAL — the "atomic" GETDEL misses the Redis prefix, so the TOCTOU it claims to close is always open on a prefixed store

**Defect.** `mint()` writes through `$this->cache->put(...)` (`RelayTicketBroker.php:82`), which `RedisStore::put()` resolves as `$connection->setex($this->prefix.$key, ...)` (`vendor/.../Cache/RedisStore.php:131-138`). `consumePayload()` then evaluates `REDEEM_SCRIPT` against the **bare** `$key` (`RelayTicketBroker.php:198`, passed unprefixed at `:208` and `:210`). `eval` talks to the server directly and does **not** apply the store prefix. Laravel's default cache prefix is non-empty: `'prefix' => env('CACHE_PREFIX', Str::slug(env('APP_NAME')).'-cache-')` (`vendor/laravel/framework/config/cache.php:126`).

Contrast the sibling implementation, which got this right and says why: `RedisAtomicCacheStore::prefixed()` at `RedisAtomicCacheStore.php:204-209` — *"the script talks to the server directly and must carry the same prefix or it would GETDEL a different physical key than PSR-16 set() wrote."* `RelayTicketBroker` has no `prefixed()` and no `getPrefix()` call anywhere (grep: only `CACHE_PREFIX` at `:38`, `:83`, `:198`).

Consequence: the Lua GETDEL reads a key that was never written → returns `false` → `$raw === false` → falls into the read-then-delete fallback at `:220-223`. **Every redeem on a prefixed Redis cache silently degrades to the exact TOCTOU the class docblock (`:28-34`) and the W-11 comments (`:108-114`) claim is closed.** The atomicity is documented as guaranteed and is not.

**Reachability.** `mint()` ← `PassportController`/relay mint route; `redeem()` / `redeemIdentity()` / `redeemGrant()` ← `RelayCommand.php:182` WS-ticket auth gate in the console daemon, and the dashboard API tests. Concurrent actors: **two WS handshake requests carrying the same ticket** (a double-submitted dashboard connection, a replayed ticket in a browser retry, or two tabs racing the mint). This is the documented threat model for W-11 — the whole point of the Lua script.

**Interleaving A — lost one-time use.** Both redeemers hit a prefixed Redis.
1. R1 sends `EVAL GETDEL "telegram_relay_ticket:T"` → key `"<app>-cache-telegram_relay_ticket:T"` does not exist → `false`.
2. R2 sends the same → `false`.
3. R1 executes `$this->cache->get($key)` → payload (prefix applied, hits) → `account_id`.
4. R2 executes `$this->cache->get($key)` → **same payload**.
5. R1 `forget($key)`; R2 `forget($key)` (no-op).
6. Both return `{account_id, user_id, read_only}`. **Two authenticated relay sockets minted from one single-use ticket**; the `read_only` grant is duplicated with it.

**Interleaving B — the same, with the grant.** Identical steps, but the ticket carried `read_only: false`. Both sockets arm a **read-write** grant from a ticket intended to authorize exactly one connection. The second socket is the security-relevant outcome, not the accounting one.

**Confidence: high.** Verified: `RedisStore::put()` prefixes (vendor `:136`), `eval` receives the bare key (source `:198`, `:208`), default prefix non-empty (vendor `cache.php:126`), and no `prefixed()` counterpart exists in this class (grep). The in-repo test `tests/Laravel/Services/RelayTicketBrokerW11Test.php:37` pins `cache.default = array`, so **the atomic branch is never exercised by any test** — the fallback is what CI proves, which is why the defect survives green.

**Refutation attempted and failed.** Three candidates: (a) *"predis/phpredis applies the prefix client-side to eval KEYS"* — refuted, that is exactly why `RedisAtomicCacheStore` carries an explicit `prefixed()` and documents the failure mode; (b) *"hosts set `CACHE_PREFIX=''`"* — possible but not the default, and `RedisStore::$prefix` is set unconditionally from config (`setPrefix`, vendor `:472`); (c) *"the `catch (Throwable)` masks it anyway"* — the throw is not the issue; a missing key returns `false`, not an exception, so it takes the silent `$raw === false` path.

---

### 2. `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:112-144` — HIGH — parked login state has no consume-atomicity; double-verify creates two vault accounts from one code

**Defect.** `verify()` reads the parked state (`getState`, `:112` → `Cache::get` `:272`), performs the Telegram sign-in (`:118-124`), and only in `finalize()` does it `Cache::forget(self::CACHE_PREFIX.$loginId)` (`:236`). That is `get → long network call → forget` with **no lock and no atomic take**. `finalize()` then `$account->save()` (`:233`) — a durable write — before the forget. `password()` (`:153-170`) has the identical shape and both funnel into the same `finalize()`.

**Reachability.** `POST` verify / `POST` password (dashboard routes, `DashboardRoutes.php:105-112`). Concurrent actors: **a double-clicked "verify" button, or a browser retry after a slow response, or the user submitting the code on two devices.** The parked state carries `phone_code_hash` and the exported `session` (`:83-92`), so a duplicate submission is a duplicate Telegram sign-in attempt, not a no-op.

**Interleaving A — duplicate vault account.** Both requests carry the same `login_id`.
1. V1 `getState` → state S.
2. V2 `getState` → state S (V1 has not touched the key).
3. V1 `signInWithCode(S.phone_code_hash, code)` → succeeds, exports session.
4. V2 `signInWithCode(S.phone_code_hash, code)` → Telegram rejects (`PHONE_CODE_INVALID`/`EXPIRED`) → 422. **Harmless in this ordering** — Telegram itself is the serialization point.
5. V1 `finalize()` → `TelegramAccount::save()` → row #1; `Cache::forget`.

**Interleaving B — the real corruption (2FA path).**
1. V1 `getState` → S; V2 `getState` → S.
2. V1 `signInWithCode` → `SESSION_PASSWORD_NEEDED` → sets `awaiting_2fa`, `session`, and **`putState(loginId, S')`** (`:128-130`) — a blind whole-state overwrite of whatever it read.
3. V2 (already holding S) `signInWithCode` → also needs 2FA → `putState(loginId, S'')` with **its own** freshly exported session, clobbering S'.
4. V1 `password()` (a third request, holding S from its own earlier read) → `check2faPassword` on session **S** → `finalize(loginId, S, scope)` → creates account row #1 with **session S**.
5. V2's subsequent `password()` → reads state → **S''** → `finalize` → creates account row #2 with **session S''**.
6. Both `Cache::forget` on the same `loginId`.

**Result: two `telegram_accounts` rows for one Telegram login, holding two different `session` strings, one of which (S') was already evicted by S''.** The `unique(['app_id','label'])` constraint does not catch it — `uniqueLabel()` (`:287-296`) appends `#n`, so both inserts succeed. Only the label differs; nothing reconciles them. `uniqueLabel()` is itself a second get-then-decide-then-write against the DB (a TOCTOU on `exists()`), so even the de-dup of labels is racy.

**Confidence: high** for the shape (verified: no lock, `get`-then-`forget`, whole-state `putState` overwrite, `save()` before `forget`, no unique constraint on session). **medium** on the exact production likelihood — it needs the 2FA branch or a very tight window on the non-2FA branch.

**Refutation attempted.** *"`PassportController` locks its callback"* — true, and it does not apply here; this is a different controller with a different key. *"Telegram's one-time code serializes it"* — refutes interleaving A only, not B (the 2FA branch runs `putState` on **every** 2FA-requiring verify, and the two exported sessions differ).

---

### 3. `src/Teleframe/Stage/StageState.php:65-82, 107-119` — HIGH — `advance()` and `touch()` are unguarded read-modify-write on a whole-state blob

**Defect.** `advance()`: `current()` (get, `:91`) → merge `$values` into `$state['data']` (`:69-71`) → recompute `currentStage` → `save()` (set, `:163`). `touch()`: `current()` → append to `msgIds` → `save()`. Both are a full read-modify-write of one array under a single key with **no lock, no CAS, no version field**. `StageState` is typed on plain `Psr\SimpleCache\CacheInterface` — it has no `AtomicCacheStore` path at all, unlike the Passport registries.

**Reachability.** `StageMiddleware.php:101` calls `advance()` inside the `UpdateDispatcher` onion (`UpdateDispatcher.php:107` wires the middleware list). Concurrent actors: **two update dispatches for the same account** — a Redis-stream redelivery plus the original (the `ReplayDedup` window in finding 5 is exactly the same overlap), or the daemon worker and an `Update::fromMirror` event-path dispatch.

**Interleaving A — lost field.** Both carry account A, different `field` values `email` and `phone`.
1. D1 `current(A)` → `{data: {}, currentStage: 'profile'}`.
2. D2 `current(A)` → same.
3. D1 merges `email` → `data:{email}`, advances to next stage, `save()`.
4. D2 merges `phone` into **its own** stale copy → `data:{phone}`, `save()`.
5. **Result: `data:{phone}` — the email D1 validated and stored is gone.** The flow re-prompts for email (it never reached `complete`), so the user's submitted value is silently lost mid-onboarding.

**Interleaving B — stale stage pointer.** `advance()` recomputes `currentStage` from the state it read. D1 (step 3) writes `currentStage: null` (flow complete). D2 then writes `currentStage: 'profile'` from its stale baseline → **the flow un-completes and re-prompts a stage that was already submitted.** Combined with `submitFlow()` at `:104`, this can re-fire a side effect for an already-submitted flow.

**Confidence: medium.** The defect is certain (no atomicity primitive on this class, whole-blob RMW). The *severity* is medium-conditional because StageState's reachability is narrower than the notify/ticket paths and the window is one cache round-trip. I rate it HIGH on lost-data (a user's validated field vanishes) but note the narrower caller set.

**Refutation attempted.** *"`InMemoryCache` is process-scoped, so no inter-process race"* — true for a plain-PHP host, but the Laravel binding is the host's shared store (`TeleframeServiceProvider.php:149-151` resolves `CacheInterface`), which is cross-process by construction. *"Two updates for one account can't overlap"* — refuted by the stream-redelivery path the module's own `UpdateDedup` and `ReplayDedup` exist to handle.

---

### 4. `src/Laravel/Services/TeleframeAuthService.php:340-368` — MEDIUM — resend budget is `get` then `set(n+1)`; concurrent resends both spend the same slot

**Defect.** `budgetFor()` reads (`get`, `:340`); `spend()` writes `used+1` (`set`, `:355`); `refund()` writes `used-1` (`set`, `:368`). Classic lost update — the increment is computed in PHP, not by the store. Note the counter's own value is an int, and the surrounding store (`CacheInterface`) **may** support `increment()` (as `RelayActiveAccount` proves at `:135`), but this class does not use it.

**Reachability.** `resendCode()` (`:295`), called from `LoginCommand.php:183` (CLI, interactive) — and the budget store is explicitly the *durable, cross-request* PSR-16 store (`TeleframeServiceProvider.php:511-515`). Concurrent actors: **two `teleframe:login` invocations against the same phone, or a CLI login racing a dashboard login**, both holding the same `phone_code_hash`.

**Interleaving A — resend budget undercount.**
1. L1 `budgetFor` → `0`. L2 `budgetFor` → `0` (same instant).
2. L1 `spend()` → writes `1`. L2 `spend()` → **also writes `1`** (its `+1` was computed off the same baseline).
3. Both proceed to `auth.resendCode`.
4. **Result: 2 sends recorded as 1.** Repeat the pair and `MAX_RESENDS_PER_LOGIN` is exceeded while the budget reads `2` — the guard at `:300-302` is defeated, and the operator floods Telegram's `FLOOD_WAIT`.

**Interleaving B — refund cancels a real spend.**
1. L1 `spend()` → `1`. L1 hits `PhoneCodeException` → `refund()` → reads `1`, writes `0`.
2. L2 (concurrent, already past its own `spend` check) sends its resend successfully.
3. **Result: a genuinely-sent resend is refunded away; the budget reads `0` with one code delivered.** One code is unaccounted — the user has a live code the module believes was never requested.

**Confidence: high** on the lost-update (verified `get`→arithmetic→`set` at `:340/:355/:368`, no lock, no `increment`). **medium** on reachability — the primary caller is interactive CLI, which is naturally serialized; the race needs two concurrent operators or CLI+dashboard.

**Refutation attempted.** *"Interactive CLI is single-threaded"* — refutes the CLI-vs-CLI case for one operator, not two, and not CLI-vs-dashboard. *"`$this->resendsByHash[$hash]` in the same object covers it"* — no: that map is per-request, and the code deliberately writes the shared store too (`:355`).

---

### 5. `src/Teleframe/Handler/Middleware/ReplayDedup.php:57-65` — MEDIUM — `has()` then `set()` is a TOCTOU dedup gate; two racing dispatches both run the handlers

**Defect.** `$this->seen->has($key)` (`:57`) → `$this->seen->set($key, true, $ttl)` (`:65`). Two round-trips with a decision in between. The atomic form exists and is unused: PSR-16 `add()` (SET NX) is used elsewhere in this very codebase for exactly this (`RelaySessionRegistry.php:210`, `RedisStore::add` is a single Lua `SET NX EX` per vendor `:193`).

**Reachability.** Second middleware in the `UpdateDispatcher` onion (`UpdateDispatcher.php:107-109`), reached by `HandlerSink` (`DaemonCommand.php:925`), `AppRuntime.php:416`, `Teleframe::ingest()`. Concurrent actors: **the same update delivered twice** — a Redis-stream redelivery after a consumer crash (`IngestConsumer`, at-least-once by design), or the bus path and the event path racing.

**Interleaving A — dedup defeated.**
1. D1 `has(key)` → `false`. D2 `has(key)` → `false`.
2. D1 `set(key, true)`. D2 `set(key, true)` (overwrites, same value).
3. Both fall through to `return $next($update)` (`:67`).
4. **Result: user handlers execute twice for one update** — duplicate Telegram sends, duplicate DB rows, whatever the handlers do. `seenReplays` stays `0`; the ops counter under-reports.

**Interleaving B — false drop.** D1 `has` → `false`; D1 `set`; D1 proceeds. D2 arrives slightly later, `has` → `true` → **dropped as a "replay"** — but D2 is the *legitimate* delivery and D1 was the stale duplicate. The surviving dispatch is the wrong one; a real update is silently swallowed and never reaches a handler. There is no sequence number to distinguish them.

**Confidence: high** on the defect (verified two-call TOCTOU, no `add()`). **medium** on severity — the window is one cache RTT and the module has DB-level PK idempotency as a second line for the event path (per the `:38-53` comment).

**Refutation attempted.** *"PSR-16 has no atomic `add`"* — refuted: `Psr\SimpleCache\CacheInterface::set` is fine but the codebase itself uses `Repository::add()` as SET NX at `RelaySessionRegistry.php:210` and `RedisStore::add()` is Lua-backed (vendor `:193`). The atomic primitive is available and simply not used here.

---

### 6. `src/Teleframe/Notify/NotifyService.php:527-541, 444-484` — MEDIUM — rate budget is a whole-array `get`/`set`; concurrent sends lose stamps and blow the budget

**Defect.** `record()` (`:527-541`): `budgetStamps()` **reads the whole timestamp array** (`:551`) → appends → trims to `BUDGET_HISTORY` → `set()` the entire array (`:537`). `guardBudgets()` (`:444`) reads `hits()` **and separately** records — so the check and the increment are two independent RMWs even within one process. Three keys are read-then-written per send: `send`, `chat:<id>`, `topic:<name>`.

**Reachability.** `NotifyService::enqueue()` (`:367-380`) → `guardBudgets()`. Driven by `QueuedNotifyJob::handle()` (`QueuedNotifyJob.php:102`) on `php artisan queue:work` — **N workers by default** — or by concurrent HTTP notify sends. This is the exact multi-worker case the docblock at `:437-442` claims to handle: *"the budget holds across the processes of a web host."*

**Interleaving A — stamps lost, rate limit exceeded.**
1. W1 `hits('send')` → sees `[t1…t29]` → `checkRate(30)` → allowed.
2. W2 `hits('send')` → sees the same `[t1…t29]` → allowed.
3. W1 `record` → array becomes30 stamps, `set`.
4. W2 `record` → **its array was built from its own stale read** → also 30 stamps, `set` — **W1's stamp is gone**.
5. **Result: N workers sent but the counter records fewer.** `send_rate` (30/s) and `topic_budget` (60/h) are both silently under-counted → Telegram `FLOOD_WAIT` / account restriction, which is the failure the whole guard exists to prevent.

**Interleaving B — trim window widens.** The `array_slice($stamps, -BUDGET_HISTORY)` trim at `:531-533` runs on a stale array. With two writers near the trim boundary, the surviving array can drop a *different* stamp than intended — the budget history is not a faithful record of sends, so `hits()` becomes non-deterministic even for a single-process caller reading what another worker wrote.

**Confidence: high** on the lost update. **medium** on severity — the per-process fallback is honestly documented (`:441-443`), but the PSR-16 path is the one sold as cross-process-correct and is not.

**Refutation attempted.** *"`set()` is atomic, so the write is safe"* — the write is atomic; the **read-modify-write** is not. *"Sends are serialized by the queue"* — `queue:work` runs `--workers=N` by default and each job is independent.

---

### 7. `src/Teleframe/Control/RelaySessionRegistry.php:206-228` — MEDIUM — index RMW lock degrades to *unlocked* on contention, defeating the lock it just took

**Defect.** `updateIndex()` (`:206`): if the store is a `Repository`, take `$this->cache->add(LOCK_KEY, token, 10)` (`:210`). **If `add()` returns false — the lock is held by someone else — the code does not wait and does not fail; it falls through to the unlocked RMW at `:225-227`.** The lock is best-effort-with-silent-downgrade rather than mutual exclusion.

Compounding: `write()` (`:89-101`) does `set(session)` then `addIndexEntry()` as **two separate operations** — a session key and an index key with no atomicity between them. Same for `stop()` (`:63-67`): `delete(session)` then `dropIndexEntry()`.

**Reachability.** `RelayPresenceController::touch()` (`:67-82`, `POST accounts/{id}/presence`) and `AccountUpdateStream` (`:76`, `:98`, `:116`, driven by the relay daemon). Concurrent actors: **the presence poller and the relay stream** (two independent processes), or two dashboard tabs.

**Interleaving A — index entry lost on contention.**
1. Stream S calls `write(acct)` → `set('relay:session:7', …)` succeeds.
2. Poller P calls `touch(7)` → `status(7)` non-null → `write(7)` → `addIndexEntry` → `add(LOCK)` → **false** (S holds it) → falls through unlocked.
3. S: `addIndexEntry` → `add(LOCK)` → true → reads index `[]` → mutates → `[7]` → `putIndex`.
4. P: reads index `[]` (read **before** step 3's write) → mutates → `[7]` → `putIndex`.
5. **Result: index is `[7]` — correct by luck here.** But reverse the mutate (`dropIndexEntry` from a `stop`) and P's stale write **resurrects a stopped account's index entry**: index holds `7`, session key is gone → `active()` iterates `7`, `status(7)` returns null, the entry is filtered out — so it self-heals, but the index now carries a permanently stale id until TTL, and a *different* concurrent writer's real entry is dropped.

**Interleaving B — session visible without index entry.** `write()` steps: S `set(session)` → P's `addIndexEntry` reads index `[]`, writes `[7]`; S's `addIndexEntry` also reads `[7]`… both fine. The genuine torn case: S `set(session 7)`; S `addIndexEntry` → **`add(LOCK)` false** (P holds) → unlocked → reads index `[]`; meanwhile P `stop(7)` → `delete(session)` → `dropIndexEntry` → index `[]` → `putIndex([])`; S's `putIndex([7])` lands after → **index `[7]` with no session key**, plus S's `set` may have already been deleted. A phantom entry that outlives its session by the full `ttl` (default 300 s).

**Confidence: high** on the lock-downgrade defect (verified `:210` → `:225` fall-through, `add()` returns bool-false on contention). **medium** on the multi-key tear, which needs the exact ordering.

**Refutation attempted.** *"`add()` false only happens if the holder died"* — refuted: `add()` is SET NX EX; it returns false whenever the key exists, **including a live holder** (`RedisStore::add` → `LuaScripts::add()`, vendor `:193`). *"The lock TTL (10 s) bounds it"* — the TTL bounds a *dead* holder; it does nothing about a *live* one causing a silent downgrade. *"Process-scoped caches have no concurrency"* — true for `InMemoryCache`, but the Laravel binding is the shared host store.

---

### 8. `src/Laravel/Services/RelayActiveAccount.php:81-89, 133-153` — LOW — generation CAS loop cannot detect a lost bump; monotonicity saves it**Defect.** `switchFor()` (`:81-92`) does two **separate** operations: `set(key, json)` (`:82`) then `bumpGeneration()` (`:94`). `bumpGeneration()` (`:133`) prefers `Repository::increment()` (a true Redis INCR, `:136`) and otherwise falls back to a bounded CAS loop (`:141-151`).

**Two real sub-issues:**
1. **The context write and the generation bump are not atomic.** A consumer reading `(context, generation)` between them can pair a *new* context with an *old* generation, or vice-versa.
2. **The CAS loop cannot detect its own lost update.** `:148` re-reads and compares to `$next`; if a racing writer wrote the *same* `baseline+1`, the read-back matches and the loop returns success — the bump was lost and the CAS reports it worked.

**Reachability.** `RelaySwitchController::store()` (`:50`) — `POST accounts/{id}/switch`, a dashboard route. Concurrent actors: **two users of one tenant switching accounts at once, or one user double-pressing switch.**

**Interleaving A — context/generation skew (the reachable one).**
1. S1 `set('relay:active:account:T', ctxA)`.
2. Consumer `RelayVaultTerminalFactory::dispatch()` reads `currentContext()` → **ctxA** (`:177`), reads `currentGenerationScoped()` → **1** (old) (`:178`).
3. S1 `bumpGeneration` → `2`.
4. Consumer: `$generation (1) !== $this->seatedGeneration` → re-seats on **ctxA** at generation 1 — but the *new* context is ctxA, so this happens to be right.
5. Next dispatch: generation `2` ≠ seated `1` → re-seats again on ctxA. Harmless churn, not corruption.

**Interleaving B — genuinely lost bump (only on the non-Repository path).** Two writers on plain PSR-16:
1. W1 reads baseline `5`. W2 reads baseline `5`.
2. W1 `set(6)`; W2 `set(6)` — **one bump is subsumed**; the generation reaches `6` when two switches occurred.
3. A consumer that saw `5` and later reads `6` re-seats once. It cannot know a second switch was folded in — but it also does not need to, because it re-seats on **the context**, which is last-writer-wins anyway.
4. **Net: no stale terminal.** The generation is a *hint*; correctness rests on `currentFor()` returning the newest context, and `set()` is last-write-wins with no ordering requirement.

**Confidence: medium** that the CAS loop can report a false success (verified `:148` comparison logic). **LOW severity** — refuted as harmful: the generation is a change-*detector*, and since the context key is a single atomic last-writer-wins `set`, a subsumed bump cannot leave a consumer pinned to a stale account. On the Laravel `Repository` path (the production default, `:135-140`) `increment()` is a true INCR and neither interleaving applies.

**Refutation attempted, and it largely succeeded.** *"A lost generation bump strands a consumer on the old account"* — refuted: `dispatch()` re-reads `currentContext()` on **every** call (`RelayVaultTerminalFactory.php:177`) and only uses the generation to decide *whether to rebuild*. A subsumed bump costs one redundant re-seat, not correctness. This is why it is LOW and not higher. Reported for completeness since the module's own docblock (`:36-41`) claims more than the CAS delivers.

---

### 9. `src/Teleframe/Passport/CacheNonceRegistry.php:99-105` + `CachePendingLoginRegistry.php:116-122` — LOW — the non-atomic read-then-delete path is a live nonce double-consume when the store is not Redis

**Defect.** Both registries branch to `readThenDelete()` when the store is not an `AtomicCacheStore`: `get($key)` then unconditional `delete($key)`. Two genuinely overlapping consumes can both read the value before either delete lands. **This is documented, not hidden** — the class docblock (`:30-45`) names it precisely, `isAtomic()` (`:61-64`) reports it, and `PassportServiceProvider` can refuse the bind outright via `teleframe.passport.require_atomic_nonce` (`PassportServiceProvider.php:149`, `:171`, `:347`, `:368`).

**Reachability.** `PassportController::loginCallback()`. Note the controller **does** wrap the chain in `Cache::lock()` (`PassportController.php:285-291`) keyed on `sha256($data['data'])`, with a `runUnlocked()` fallback on lock timeout (`:293`) or an unsupported-lock store (`:307`). So the outer credential-consume is serialized when locking works. Concurrent actors: **two callbacks carrying identical credentials** (double-submit / webhook redelivery).

**Interleaving A — both log in.**
1. C1 and C2 both POST identical `data`/`hash`/`secret`.
2. `Cache::lock('teleframe.passport.callback:'.sha256(data))` — **serializes them**; C2 blocks.
3. C1 acquires, runs the chain, consumes the one-time nonce (atomic GETDEL on Redis), releases.
4. C2 acquires, runs, the nonce is gone → `PassportLoginException` → reported as a replay.
5. **Result: exactly one login.** The lock closes it.

**Interleaving B — lock unavailable.** On a store that cannot lock (`BadMethodCallException`/`RuntimeException` containing "lock", `:613-622`) or when `block()` times out (`:293`), `runUnlocked($run)` runs both chains concurrently:
1. C1 `readThenDelete(nonce)` → `get` → userId.
2. C2 `readThenDelete(nonce)` → `get` → **same userId**.
3. Both `delete`. Both proceed to authenticate.
4. **Result: two sessions from one one-time nonce.** `require_atomic_nonce` would have refused the *bind* had it been set — but the fallback is silent-by-default (`:149` `$requireAtomic ?? false`).

**Confidence: high** that the window exists; **LOW** severity because (a) it is explicitly documented and gated, (b) the default Laravel/Redis host is atomic at both layers, (c) the outer lock covers the common case. Listed because the *fallback is the default posture* when `require_atomic_nonce` is unset.

**Refutation attempted.** *"This is by design and reported"* — **accepted**; that is why it is LOW and not CRITICAL. The finding is that the degraded path is the default, not that it exists.

---

## COVERAGE TABLE — every PSR-16 / cache site in `src/`

| # | Site | Pattern | Atomic? | Reason |
|---|---|---|---|---|
| 1 | `Laravel/Services/RelayTicketBroker.php:82` | single-key put | **n/a** | mint, `Repository::put` |
| 2 | `Laravel/Services/RelayTicketBroker.php:198-224` | **RMW (getDEL)** | **NO — BROKEN** | Lua eval uses unprefixed key; silently falls back to TOCTOU. **F1** |
| 3 | `Laravel/Services/RelayActiveAccount.php:82` | single-key set | n/a | context write |
| 4 | `Laravel/Services/RelayActiveAccount.php:94`+`:133-153` | **RMW (bump)** | **PARTIAL** | INCR on Repository; CAS loop cannot detect own lost bump. **F8** |
| 5 | `Laravel/Services/RelayActiveAccount.php:167-190` | single get | n/a | `currentFor` |
| 6 | `Laravel/Services/TeleframeAuthService.php:340` | **RMW (get)** | **NO** | budget read, paired with #7/#8 |
| 7 | `Laravel/Services/TeleframeAuthService.php:355` | **RMW (set n+1)** | **NO** | lost update. **F4** |
| 8 | `Laravel/Services/TeleframeAuthService.php:368` | **RMW (set n−1)** | **NO** | refund race. **F4** |
| 9 | `Http/Controllers/Dashboard/TelegramLoginController.php:262` | single-key put | n/a | `putState` |
| 10 | `Http/Controllers/Dashboard/TelegramLoginController.php:272` | **RMW (get … forget)** | **NO** | no lock; `forget` at :236. **F2** |
| 11 | `Http/Controllers/Dashboard/TelegramLoginController.php:287-296` | TOCTOU on DB | NO | `uniqueLabel` `exists()` loop |
| 12 | `Http/Controllers/Dashboard/PassportController.php:285-291` | **lock** | **YES** | `Cache::lock` serializes credential consume |
| 13 | `Http/Controllers/Dashboard/PassportController.php:293`, `:307` | unlocked fallback | **NO** | silent downgrade. **F9** |
| 14 | `Passport/CacheNonceRegistry.php:69` | single-key set | n/a | `issue()` |
| 15 | `Passport/CacheNonceRegistry.php:80` | **RMW (GETDEL)** | **YES** on Redis | `AtomicCacheStore::getAndDelete`, prefix-correct |
| 16 | `Passport/CacheNonceRegistry.php:99-105` | **RMW (get→del)** | **NO** | non-atomic store. **F9** |
| 17 | `Passport/CachePendingLoginRegistry.php:68` | single-key set | n/a | both bindings + TTL in ONE write |
| 18 | `Passport/CachePendingLoginRegistry.php:86` | **RMW (GETDEL)** | **YES** on Redis | atomic path |
| 19 | `Passport/CachePendingLoginRegistry.php:116-122` | **RMW (get→del)** | **NO** | non-atomic store. **F9** |
| 20 | `Passport/RedisAtomicCacheStore.php:89-92` | Lua GETDEL | **YES** | + `prefixed()` at `:204` — the correct pattern F1 lacks |
| 21 | `Passport/RedisAtomicCacheStore.php:121-159` | delegated pass-through | n/a | single-key each |
| 22 | `Control/RelaySessionRegistry.php:91-99` (`write`) | **multi-key** | **NO** | `set(session)` then index, not atomic |
| 23 | `Control/RelaySessionRegistry.php:65-66` (`stop`) | **multi-key** | **NO** | `delete(session)` then index |
| 24 | `Control/RelaySessionRegistry.php:206-228` (`updateIndex`) | **RMW under lock** | **PARTIAL** | `add()` false ⇒ **silent unlock fallback**. **F7** |
| 25 | `Control/RelaySessionRegistry.php:152-174` (`index`) | single get | n/a | read side of #24 |
| 26 | `Control/RelaySessionRegistry.php:73-86` (`touch`) | RMW-ish | NO | `status()` then `write()` |
| 27 | `Stage/StageState.php:52` (`start`) | single-key set | n/a | blank state |
| 28 | `Stage/StageState.php:67-79` (`advance`) | **RMW (whole blob)** | **NO** | lost field / un-complete. **F3** |
| 29 | `Stage/StageState.php:107-118` (`touch`) | **RMW (append)** | **NO** | lost msgIds. **F3** |
| 30 | `Stage/StageState.php:91` (`current`) | single get | n/a | read side |
| 31 | `Stage/StageState.php:124` (`finish`) | single-key delete | n/a | — |
| 32 | `Handler/Middleware/ReplayDedup.php:57`+`:65` | **TOCTOU (has→set)** | **NO** | `add()` (SET NX) available, unused. **F5** |
| 33 | `Handler/Middleware/EchoEliminator.php:104` (`remember`) | single-key set ×2 | n/a | random_id + msg_id, separate keys |
| 34 | `Handler/Middleware/EchoEliminator.php:114` (`lookup`) | single get ×2 | n/a | read side |
| 35 | `Ingest/SelfOriginatedClassifier.php:95` | single get | n/a | read-only, shares EchoEliminator keys |
| 36 | `Notify/NotifyService.php:537` (`record`) | **RMW (array)** | **NO** | lost stamps. **F6** |
| 37 | `Notify/NotifyService.php:551` (`budgetStamps`) | **RMW (get)** | **NO** | read side |
| 38 | `Notify/NotifyService.php:444-484` (`guardBudgets`) | check-then-record ×3 keys | **NO** | TOCTOU across keys. **F6** |
| 39 | `Notify/WatchState.php:41` (`touch`) | single-key set | n/a | last-writer-wins is the intent |
| 40 | `Notify/WatchState.php:47` (`lastSeen`) | single get | n/a | — |
| 41 | `Notify/WatchState.php:55` (`clear`) | single-key delete | n/a | — |
| 42 | `Notify/NotifyCommand.php:280-281` | container resolve | n/a | seam construction only |
| 43 | `Teleframe.php:362-370` (`send`) | single-key set ×2 | n/a | writes the EchoEliminator registry |
| 44 | `App/AppRuntime.php:399-417` | single-key set | n/a | `remember()` on send |
| 45 | `Handler/UpdateDispatcher.php:99`+`:107` | constructs #32/#33 | n/a | wiring |
| 46 | `Laravel/MirrorIngesterFactory.php:53` | passes `sends` | n/a | wiring |
| 47 | `Message/MessageCompiler.php:78`+`:95` | **RMW (get→compile→set)** | **NO, harmless** | recompute-on-race is pure; salt-keyed |
| 48 | `Message/MessageCompiler.php:133` (`forget`) | single-key delete | n/a | — |
| 49 | `Message/FilesystemCache.php:80` (`set`) | **file put** | **YES** | `put(..., true)` = `LOCK_EX` |
| 50 | `Message/FilesystemCache.php:189` (`read`) | file read | n/a | atomic rename via LOCK_EX |
| 51 | `Message/FilesystemCache.php:191-192` (`delete`) | single delete | n/a | — |
| 52 | `Message/FilesystemCache.php:117`,`:128` (multiple) | loop of single ops | **NO** | not atomic across keys; unused by callers |
| 53 | `Handler/InMemoryCache.php:80`,`:89` | in-process | n/a | single PHP process — see RULES OUT |
| 54 | `Store/Cache/MemoryHotCache.php:43-68` | in-process map | n/a | same |
| 55 | `Store/Cache/MemoryHotCache.php:117-124` (`evict`) | in-process sweep | n/a | same |
| 56 | `Laravel/Store/MinioHotCache.php:45`+`:53` | **RMW (meta get→put)** | **NO** | atime lost-update only |
| 57 | `Laravel/Store/MinioHotCache.php:64-65` (`put`) | **2-key (data+meta)** | **NO** | torn meta; see RULES OUT |
| 58 | `Laravel/Store/MinioHotCache.php:97-123` (`evict`) | list→select→delete | **NO** | no lock vs `put` |
| 59 | `Store/StoreService.php:1501`+`:1524`/`:1540` | chunk get/put | **NO, harmless** | content-addressed by sha256, verified on read |
| 60 | `Store/StoreService.php:374` (`forget`) | single-key delete | n/a | — |
| 61 | `Backup/BackupRunner.php:313` (`acquireSetLock`) | **SET NX EX** | **YES** | real Redis lock |
| 62 | `Backup/BackupRunner.php:348` (`releaseSetLock`) | **Lua CAS DEL** | **YES** | token compare-and-delete |
| 63 | `Backup/BackupRunner.php:386` (`lockConnection`) | lazy resolve + static memo | n/a | per-process |
| 64 | `Ingest/UpdateRoutingCache.php:46`+`:59-64` (`refresh`) | **DEL + N×HSET** | **NO** | non-atomic rebuild; see RULES OUT |
| 65 | `Ingest/UpdateRoutingCache.php:80` (`forget`) | single del | n/a | — |
| 66 | `Ingest/UpdateRoutingCache.php:92` (`mode`) | single hget | n/a | read side |
| 67 | `Ingest/AccountRouteSeeder.php:54-68` (`seed`) | **TOCTOU (exists→insert)** | **NO** | DB-unique backs it; see RULES OUT |
| 68 | `Ingest/AccountRouteSeeder.php:87` (`forget`) | single del | n/a | — |
| 69 | `Bus/UpdateDedup.php:31`+`:41-42` | **TOCTOU (hget→hset+expire)** | **NO** | unreachable — see RULES OUT |
| 70 | `Bus/RouteTable.php:43` | single hset | n/a | — |
| 71 | `Bus/IngestConsumer.php:521-523` | **RMW (hget→hset strikes)** | **NO** | retry counter; see RULES OUT |
| 72 | `Bus/IngestConsumer.php:543` | hdel | n/a | — |
| 73 | `Bus/IngestConsumer.php:406`,`:452`,`:577` | xadd | **YES** | Redis stream append is atomic |
| 74 | `Laravel/Services/RelayReadOnlyGrants.php:74-84` | in-process RMW | n/a | per-process array; see RULES OUT |
| 75 | `Laravel/Providers/TeleframeServiceProvider.php:149`,`:363`,`:511` | container resolve | n/a | wiring |
| 76 | `Laravel/StoreBackupServiceProvider.php:249-272` | store resolve | n/a | wiring |
| 77 | `Laravel/NotifyServiceProvider.php:340-346` | store resolve | n/a | wiring |
| 78 | `Laravel/PassportServiceProvider.php:166`,`:363` | wraps in atomic store | **YES** | binding-time gate |

---

## RULES OUT (refuted candidates, with reasons)

- **`MinioHotCache::get()` writeMeta lost-update (`:53`, `:147-154`)** — `readMeta` → `writeMeta` is a genuine RMW, but the only field that can be lost is `atime`, and losing it makes an entry *look colder*, i.e. evict it sooner. `ctime` is carried through unchanged. Worst case is an extra cache miss that re-fetches from Telegram, which the class treats as the normal cold path (`:18-21`). **Not corruption.**
- **`MinioHotCache::put()` data+meta torn write (`:64-65`)** — same: a missing/garbled `.meta` is explicitly handled as "fresh-created now" (`:166-180`), by design. **Refuted by the class's own documented fallback.**
- **`MemoryHotCache` / `InMemoryCache` sites (#53-55)** — plain PHP arrays in one process. No second actor exists. **Structurally race-free.**
- **`RelayReadOnlyGrants::remember()` (`:74-84`)** — in-memory array per process; each relay connection is served by one process. The "monotonic, read-write never overwrites read-only" guard (`:80-83`) is a *policy* check, not concurrency. **Refuted.**
- **`Bus/UpdateDedup` (`:31`, `:41-42`)** — the `hget`→`hset`+`expire` TOCTOU is real in the abstract, but grep across `src/` and `tests/` finds **no caller** outside its own test file. **Unreachable — not a live finding.** (Flagging it as dead-ish code is a legitimate observation for another lane.)
- **`Ingest/AccountRouteSeeder::seed()` `exists()`→`insert()` (#67)** — a real TOCTOU, but the table carries `$table->unique(['account_id','peer_type','peer_id'])` (`2026_09_14_000001_create_tg_update_routing_table.php:28`). The DB rejects the loser. **Backed by a unique constraint.**
- **`UpdateRoutingCache::refresh()` DEL-then-rebuild (#64)** — non-atomic, and a concurrent `mode()` read between the DEL and the last HSET returns null. But `UpdateRouter::mode()` (`UpdateRouter.php:88-100`) **falls through to the DB on a cache miss**, and the DB is the source of truth. Worst case is one extra DB query. **Refuted by the fallback.**
- **`IngestConsumer` strike counter `hget`→`hset` (`:521-523`)** — the same entry is owned by one consumer within a consumer group, and an over-count only pushes an entry to the DL stream earlier. **Bounded, self-correcting.**
- **`Message/MessageCompiler` get→compile→set (#47)** — a race causes a redundant recompile, never a wrong value: the plan is derived from the template file and re-validated by `MessagePlanValidator::assertPlanValid` (`:80`, `:93`). **Pure function of its inputs.**
- **`FilesystemCache::set()` (#49)** — `$this->filesystem->put($path, $envelope, true)` passes Laravel's `$lock = true`, i.e. `LOCK_EX`, and the read path sees either the old or the new complete envelope. **Actually atomic.**
- **`EchoEliminator` `remember()`/`lookup()` (#33-34)** — two independent single-key writes under distinct keys (`random_id`, `msg_id`); there is no paired invariant between them. **No lost update.**
- **`WatchState::touch()` (#39)** — last-writer-wins on a single monotonic timestamp *is* the intended semantics. **By design.**
- **`BackupRunner::acquireSetLock` / `releaseSetLock` (#61-62)** — `SET NX EX` for acquire, Lua compare-and-delete for release, with a documented unlocked degradation when Redis is absent. **The correct pattern; the model for what F1 should have looked like.**

---

## READ-YOUR-WRITES HAZARDS

1. **`RelayTicketBroker` — the sharpest one.** `mint()` writes through the prefixed PSR-16 path; `consumePayload()` reads through the **unprefixed** raw-Redis path. These are not two views of one key — they are **two different physical keys**. This is not merely a lost-update window; it is a write/read key-space mismatch that silently disables the atomic fast path on every prefixed store. *(F1)*
2. **`RedisAtomicCacheStore` vs `RelayTicketBroker`** — the same Lua `GET`+`DEL` script exists in both classes. One applies `$store->getPrefix()`, the other does not. Two copies of one security-critical operation, one correct and one not. Worth consolidating so the prefix bug cannot recur.
3. **`StageState` (F3)** — `advance()` writes through the cache while `StageMiddleware` continues using its **local** `$newState` return value (`:101-110`) to decide `submitFlow()` vs `send(prompt)`. The decision is made from a value that may already have been overwritten in the store by a racing dispatch. **Local copy vs store divergence.**
4. **`TelegramLoginController` (F2)** — `putState()` at `:130` overwrites the whole envelope while another in-flight request holds an older envelope from `getState()`. The 2FA session string is clobbered this way.
5. **`RelaySessionRegistry::write()` (F7)** — `set(session)` then `addIndexEntry()`. A reader that resolves the session from the **index** can observe an id whose session key is not yet written (or, after `stop()`, already deleted) — `active()` filters it out, so it is a stale-read rather than a wrong read, but the divergence window is real.
6. **`NotifyService` (F6)** — the check (`hits()`) and the record (`record()`) read the store twice within one `guardBudgets()` call. Even with **no concurrency at all**, the verdict is computed from a snapshot the same call then supersedes.

---

## SUMMARY

| Severity | Count | IDs |
|---|---|---|
| CRITICAL | 1 | F1 |
| HIGH | 2 | F2, F3 |
| MEDIUM | 4 | F4, F5, F6, F7 |
| LOW | 2 | F8, F9 |

**F1 is the headline.** `RelayTicketBroker`'s Lua GETDEL is missing the `RedisStore` prefix that `RedisStore::put()` applies on the mint side, so on any host with Laravel's default non-empty cache prefix the atomic path **never fires** and every redeem silently degrades to the get-then-delete TOCTOU — on a single-use credential that gates authenticated relay sockets. The sibling class `RedisAtomicCacheStore::prefixed()` documents this exact hazard in a comment; `RelayTicketBroker` never learned it. The only test of the broker pins `cache.default = array`, so the Redis branch is untested and CI is green on the fallback path.

One caveat on confidence: F1 is a **source-level** determination verified against `vendor/laravel/framework` internals, not a runtime reproduction — I did not execute a Redis-backed redeem, per the lane's no-write constraint. If you want it nailed down, the cheapest proof is a single test with `cache.default = redis` and `CACHE_PREFIX` left at its default, asserting that `consumePayload` returns non-null on the *first* redeem (it currently returns via the fallback and would pass either way — the sharper assertion is to point `RedisAtomicCacheStore` and `RelayTicketBroker` at the same store and check they agree on key existence).
