You are an L3 READ-ONLY bug-hunting subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES (violating any is a mission failure):
- NEVER edit, create, delete, stage, commit, revert, stash, or checkout ANY file. Read only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. NEVER open a Telegram/MTProto network connection.
- Session strings are CREDENTIALS: never print one, never read or cat `.env` contents.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure to report.

YOUR SLICE (read these IN FULL, every line):
- src/Teleframe/Control/AccountRelay.php
- src/Teleframe/Control/AccountUpdateStream.php
- src/Teleframe/Control/RelayAccountsCatalog.php
- src/Teleframe/Control/RelayContext.php
- src/Teleframe/Control/RelayFilter.php
- src/Teleframe/Control/RelayMessage.php
- src/Teleframe/Control/RelayPipeline.php
- src/Teleframe/Control/RelaySession.php
- src/Teleframe/Control/RelaySessionRegistry.php
- src/Teleframe/Control/RelayTerminal.php
Also read (callers/context only, do not own): src/Laravel/Services/RelayFactory.php, RelaySessionResolver.php, RelayScope.php, RelayDispatchContext.php.

HUNT FOR REAL, REACHABLE DEFECTS in this priority order:
1. LAZY-VIOLATION: the vault scope is supposed to be NEVER DIALED AT CONSTRUCTION (AccountRelay is lazy; RelayFactory::terminalFor / bridgeFor are lazy). Find ANY constructor or eager property initializer that resolves a session, opens a socket, or calls getDC. Find any path where a scope is built eagerly or a lazy is invoked more than once (double-dial).
2. ONION INTEGRITY: RelayFilter/RelayPipeline as an onion — any filter that can swallow, reorder, or duplicate a message; any path where an exception in one stage leaves the pipeline half-applied (partial side effects not rolled back, e.g. a flag set before a later stage throws); any place the lazy AccountRelay construction is invoked twice.
3. SESSION-REGISTRY: RelaySessionRegistry — cross-tenant bleed (a session keyed in a way that lets account B's registry entry be used by account A), unbounded growth / leak of registry entries, a race where two accounts map to the same session.
4. CROSS-ACCOUNT SCOPE LEAK: any stale resolved scope captured in a closure, singleton, or static, so a request could use account A's session after the active account switched to B. This is a cross-tenant data leak if reachable.
5. ACCOUNT-UPDATE-STREAM: bus → INBOUND relay message path — could an update from account A be emitted onto account B's stream? Is there any tenant check?
6. ZERO-REGEX VIOLATION: `preg_*()` is FORBIDDEN anywhere in src/Teleframe/**. Report ANY occurrence with file:line. (Use: `timeout -k 5 20 grep -rn 'preg_' src/Teleframe/Control/`)

METHOD: for each candidate, build a CONCRETE failure scenario (specific inputs/state → specific wrong behavior). Try hard to REFUTE each suspicion by reading further, and say what you read that refutes it. Report only reachable defects; anything you could not prove reachable goes in a separate SUSPECTED section with a confidence level and the refutation attempt you made.

RETURN a numbered findings list. For each: SEVERITY (critical/high/med/low), `file:line`, one-sentence defect, concrete trigger, confidence (high/med/low) + what you tried to refute it. Then a "RULES OUT" section listing what you checked and found correct. Quote real code lines (short) as evidence. NEVER invent a defect — if you find nothing in a category, say so.

I'll read all files in my slice in full.

Read-only hunt complete. No files were created, edited, staged, or committed; no migrations, no artisan, no network, no `.env` reads.

---

# FINDINGS

## 1. `RelaySessionRegistry` index loses entries under lock contention — a live session becomes permanently invisible
**SEVERITY: high** · `src/Teleframe/Control/RelaySessionRegistry.php:206-228`

`updateIndex()` falls through to an **unlocked** read-modify-write when it does not win the lock, and the lock *winner* then clobbers it:

```php
if ($this->cache->add(self::INDEX_LOCK_KEY, $token, self::INDEX_LOCK_TTL_SECONDS)) {
    try { $ids = $this->index(); $mutate($ids); $this->putIndex($ids); }   // 212-214
    finally { /* token-checked release */ }
    return;
}
$ids = $this->index();  // 225  ← loser writes WITHOUT the lock
$mutate($ids);
$this->putIndex($ids);  // 227
```

**Trigger:** two Redis-backed workers. A acquires the lock and reads index `[1]` at :212; B fails `add()`, reads `[1]`, appends `2`, writes `[1,2]` at :227; A resumes and writes its stale `[1,2]`-without-2 at :214. Account 2's session key `relay:session:2` exists (set at :91, TTL 300) but is **absent from `relay:session:index`**, so `active()` (:132-143) never reports it and `RelayAccountsCatalog::live()` (:46) silently drops it from the switch menu — permanently, since the id only returns on a new `write()`.
**Confidence: high.** Refutation attempted: I checked whether the locked branch re-reads under the lock — it does (:212), so the *loser* is the corrupted writer and the winner overwrites it; the `finally` token check (:216) guards only lock *release*, never the data. This directly contradicts the class docblock's claim at :23 — `so concurrent start()/stop() calls serialize and no index entry is lost`. There is no `tests/Teleframe/Control/RelaySessionRegistryTest.php`, so nothing covers it.

## 2. Re-seat decision keys on generation only — an RPC can dispatch on the *previous* account
**SEVERITY: high** · `src/Laravel/Services/RelayVaultTerminalFactory.php:176-195` (runs through my slice's `AccountRelay::send` + `RelayTerminal`)

`switchFor()` writes the context **then** bumps the generation (`RelayActiveAccount.php:81-91`), and `dispatch()` reads them in two separate non-atomic reads, deciding re-seat from generation alone:

```php
$ctx = $this->currentContext();          // 177
$generation = $this->currentGenerationScoped();  // 178
if ($generation !== $this->seatedGeneration || $this->terminal === null) { ...re-seat... }  // 184
```

`$ctx->accountId` is **never compared** to the seated account. Two reachable triggers:
- **Race:** the reads straddle `switchFor`'s write→bump gap → `ctx` = B (new), `generation` = N (old) == `seatedGeneration` → no re-seat → `messages.send` dispatches over **account A's session** after B became active. Self-heals on the next dispatch.
- **Deterministic:** the documented CAS subsumption (`RelayActiveAccount.php:127-129` — "two writers that read the SAME baseline can still both write baseline+1 and one bump is subsumed") on a plain PSR-16 store. Generation stays `N` while the context key now names B → the terminal never re-seats; every subsequent RPC goes to A.
**Confidence: high** on the code; both triggers read directly off the cited lines.

## 3. The ticket-granted account is never enforced against the dispatch target
**SEVERITY: high** (caller-owned, reachable through `RelayTerminal`) · `RelayVaultTerminalFactory.php:176-214`

`$inner` accepts `?array $ticketGrant` and **never reads it**; only `ReadOnlyVaultDispatch` consults it, and only for allow/deny. The dispatch target is `$this->currentContext()`, and the provider wires the factory with `scope: null` (`TeleframeServiceProvider.php:575-584`) → the **GLOBAL** active key. `VaultMtprotoAnswerer::answerMethod()` passes the per-connection grant in (`VaultMtprotoAnswerer.php:430`), so the granted identity reaches the dispatch and is discarded.

Combined with **Finding 4** (permanent scope memoization), a socket that redeemed a ticket for account A sends RPCs through whichever account is globally active. A host calling the public, un-tenanted `RelayActiveAccount::switchTo()` (:68) — exactly what the factory's own error message at :181 tells hosts to call — seats one account for **every** tenant.
**Confidence: high** on the code; reachability requires the host to call the global `switchTo()`, which has no `src/` caller (the shipped `RelaySwitchController` only writes tenant-scoped keys).

## 4. `RelayTerminal`'s scope is memoized forever and can never be swapped or invalidated
**SEVERITY: med** · `src/Teleframe/Control/RelayTerminal.php:39-41, 82-94`

```php
if (! $this->resolved) {
    ...
    $this->scope = ($this->scopeResolver)();
    $this->resolved = true;   // 90 — set once, never reset, no invalidation seam
}
```

`RelayFrameDialBridge` has exactly the missing counterpart — `swapScopeResolver()` (`RelayFrameDialBridge.php:117-133`) drops `$this->seated` so the next use re-seats — and `AccountRelay`'s docblock advertises resolver swapping as *the* multi-account switch mechanism (`AccountRelay.php:16-17`). `RelayTerminal` has no equivalent, so a host that caches the terminal it got back from `switchFor()` (`RelayActiveAccount.php:93`) across a later switch keeps dispatching on the old account's client, silently.
**Confidence: med.** Refutation attempt: I traced every shipped caller — `RelayVaultTerminalFactory` discards and rebuilds on generation change (:186), `switchFor()` returns a fresh terminal — so no `src/` path caches one. The gap is real but host-wiring-only.

## 5. A `null`-yielding resolver permanently poisons the terminal
**SEVERITY: med** · `RelayTerminal.php:84-91`

`$this->scope = ($this->scopeResolver)(); $this->resolved = true;` — no null guard, and the parameter is typed `callable(): mixed` (:44). A resolver that yields `null` ("no scope bound yet") latches `resolved = true` with a null scope; every later outbound then throws the *misleading* `defaultExecutor` message — `bound scope for %s must expose a client with call(string, array)` (:111-117) — and never retries, even after the account becomes available. `RelaySessionResolver::forAccount()` throws instead (`RelaySessionResolver.php:55-61`), so the production resolver cannot trigger it.
**Confidence: med** (requires a custom resolver; production is safe).

## 6. `stop()` can be undone by a racing `touch()` — the lock covers only the index, not the session key
**SEVERITY: med** · `RelaySessionRegistry.php:63-67` vs `:73-86`

`stop()` deletes `relay:session:{id}` then drops the index entry. `touch()` reads `status()`, then `write()`s the key back **and** re-adds the index entry. Interleaving `touch` read → `stop` → `touch` write leaves a stopped account reporting `status() !== null` for up to TTL 300s, and `PresenceFeed::announce()` publishes `online=true` for it. `updateIndex()`'s lock serializes only the index RMW, never the key+index pair.
**Confidence: high** on the pattern; requires concurrent presence heartbeat + stop (both wired: `RelayPresenceController.php:77-79`).

## 7. `RelayAccountsCatalog` has no tenancy parameter at all
**SEVERITY: low** · `RelayAccountsCatalog.php:34-41, 44-70`

`live()` emits one entry for **every** session in the global registry; the constructor accepts only `$registry` + a host resolver, and the row lookup (`$rows[$session->accountId]`) is the sole filter. Every sibling seam in the same feature namespaces by owner by construction — `RelaySwitchController::scopedAccounts($request)` (:40) and `RelayPresenceController` both do. A host wiring the obvious `TfAccount::whereIn('id', $ids)` resolver therefore leaks labels + `dc_id` across tenants, and the class **cannot** prevent it.
**Confidence: high** on the shape; reachability is host-wiring-only (no `src/` caller — tests only).

## 8. `AccountRelay::scope()` is not memoized → two clients per account when terminal + bridge are both used
**SEVERITY: low** · `AccountRelay.php:51-54`

`return ($this->scopeResolver)();` re-runs the full resolver on **every** call — a DB read of `telegram_accounts` plus a new client/`SessionData` per call. Refutation: both shipped consumers memoize (`RelayTerminal.php:84-93`, `RelayFrameDialBridge::seated()` at :194-223), so `scope()` fires at most once each. The residual is that the terminal and the bridge memoize **independent** scopes for the same account, contradicting `RelayFactory::bridgeFor()`'s "the SAME live scope … that forAccount()/terminalFor() resolve" (`RelayFactory.php:58-67`) — two live MTProto connections for one account.
**Confidence: med.**

## 9. `AccountUpdateStream::next()` consumes the update, then can lose it
**SEVERITY: low** · `AccountUpdateStream.php:92-108`

The payload is pulled at :92 (in a bus reader, already removed from the consumer group), the heartbeat fires at :97-99 **before** filtering, then the onion runs at :101 and the publisher at :106. Any filter or publisher exception propagates out of `next()` and the update is gone with no requeue.
**Confidence: med** — the class has **no `src/` caller** (tests only), so I could not confirm the reader's ack semantics.

## 10. `AccountUpdateStream` performs no account-ownership check on the payload
**SEVERITY: low** · `AccountUpdateStream.php:92-104`

`$this->accountId` is used **only** for registry hooks (:77, :98, :117). The payload's own account is never compared, so a shared bus reader yielding another account's update publishes it on this stream's publisher.
**Confidence: med** — same reachability caveat as Finding 9.

## 11. Documented "drop" idiom contradicts the interface signature
**SEVERITY: low** · `RelayFilter.php:15` vs `RelayFilter.php:10-11` / `RelayPipeline.php:10-11`

The docblocks say dropping is "a filter returning without `$next`", but `handle()` is typed `: RelayMessage`. A filter that drops must still return a value, the pipeline always produces one, so `AccountUpdateStream::next()` returns non-null (and publishes) even for a deliberately dropped update (:110).

## 12. Two `AccountRelay` objects built per seat; the second is never filtered
**SEVERITY: low** · `RelayVaultTerminalFactory.php:185-186`

`$this->relay = forAccount($ctx)` and `$this->terminal = terminalFor($ctx)`, and `terminalFor()` itself calls `forAccount($ctx)` again (`RelayFactory.php:50`). Two distinct relays for one seat; only the first's filters run — the terminal's inner relay exists solely to be a scope closure. Not a double-dial (both resolvers are lazy and `RelayTerminal` memoizes), but the code reads as one onion when it is two.

---

# SUSPECTED (could not prove reachable)

| # | Suspicion | Confidence | Refutation attempt |
|---|---|---|---|
| S1 | Stale session key reads as online after an account row is deleted and its id reused | low | `status()` derives `accountId` from the **key**, not a stored field (`RelaySessionRegistry.php:128`), so a surviving key survives a row delete for ≤300s. Nothing in `src/` deletes a vault account and immediately reads presence, so I could not build a live trigger. |
| S2 | `AccountUpdateStream` reader is a shared multi-account bus consumer | low | No `src/` construction site exists; the docblock's "production: the bus consumer" is aspirational. I could not read a real reader to confirm cross-account yield. |

---

# RULES OUT (checked, found correct)

- **Zero-regex — CLEAN.** `grep -rn 'preg_' src/Teleframe/Control/` → no matches across all 10 files (770 lines). Also no `preg_` reached via any include from this slice.
- **LAZY-VIOLATION — CLEAN.** Read every constructor and property initializer in the slice. `AccountRelay::__construct` (:27-31) stores a `mixed` callable, touching nothing; `AccountUpdateStream::__construct` (:49-64) only does `$reader(...)` first-class-callable conversion (no invocation); `RelayTerminal::__construct` (:47-53) likewise; `RelayAccountsCatalog::__construct` (:34-41) likewise; `RelayFrameDialBridge::lazy()` (:91-107) seats a `SessionData(1, 'lazy')` placeholder into an `EncryptedConnection` but explicitly ignores it. `RelaySessionResolver::forAccount()` is only reached through the lazy closures. No socket, no `getDC`, no vault read at construction anywhere.
- **No double-dial.** `RelayTerminal::resolveScope` latches `resolved` (:84-91); `RelayFrameDialBridge::seated()` caches `$this->seated` (:194-197). `RelayFrameDialBridge::swapScopeResolver()` correctly nulls `$this->seated` (:125) so the next use re-seats — the invariant holds there.
- **Onion ordering/duplication — CLEAN.** `RelayPipeline::then()` (:20-29) folds `array_reverse($filters)` over `$runner`, which is the correct onion; `$filters` is never mutated during traversal and `push()`/`addFilter()` are append-only.
- **No partial side effects inside the onion.** `RelayPipeline` holds no state and sets no flags; an exception in a stage propagates with nothing half-applied. `RelayTerminal`'s only mutation (`resolved = true`) is set *after* the resolver returns, so a throwing resolver leaves the terminal un-latched (deliberate; see Finding 5 for the null case).
- **Registry cross-tenant bleed — REFUTED.** `relay:session:{accountId}` (:147) is keyed by the globally-unique `telegram_accounts` PK, so account B's entry cannot be read by account A. Unlike `RelayActiveAccount` (which namespaces by owner, :207-219), this is safe *because* ids are global, not despite it.
- **Unbounded registry growth — REFUTED.** `putIndex` stamps the index with the same 300s TTL as the sessions (:233), refreshed by every write; `stop()` removes the id (:185-193); `active()` discards ids whose session expired (:136-139). The index is bounded by TTL and by the account count. Not a leak.
- **Session strings — no leak path.** `RelayContext` (:15-20), `RelaySession` (:17-22), `RelayScope` (:18-21) and `RelayAccountsCatalog::live()` (:61-66) are all structurally session-free; `RelaySessionRegistry` stores only `relay_id`/`started_at`/`last_seen_at` (:93-97).
- **RelayTerminal INBOUND passthrough resolves nothing** — `:62-64` returns before `resolveScope()`, so inbound traffic never dials. Matches the documented contract.
- **`RelayMessage` immutability** — all mutators return new instances (:42-50), so a filter cannot mutate a message another filter already saw.
- **Malformed-cache handling** — `status()` (:104-129) and `index()` (:151-174) both return absent/empty on any decode or type failure rather than throwing, as documented.
- **`RelayAccountsCatalog` resolver contract honored** — a missing id is skipped rather than emitting a null-filled row (:56-59), matching the docblock.

**Not a defect but worth flagging:** `tests/Teleframe/Control/` has no `RelaySessionRegistryTest.php` — the largest file in the slice (235 lines) and the one carrying the atomicity claims in Finding 1 is the only untested class there.
