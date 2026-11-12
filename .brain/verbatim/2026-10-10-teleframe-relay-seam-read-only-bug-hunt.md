L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database, NEVER open a Telegram connection. Session strings are CREDENTIALS: never print a real one, never read `.env` contents. Only read. Bound every command: `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: the relay seam — `src/Teleframe/Control/` in full (RelayMessage, RelayFilter, RelayPipeline, AccountRelay, AccountUpdateStream, RelaySessionRegistry, RelayTerminal, RelayAccountsCatalog, RelayPresenceController/RelaySwitchController usage), plus `src/Laravel/Services/` (RelayFactory, RelaySessionResolver, RelayActiveAccount), `src/Core/MTProto/Transport/RelayServer.php`, `Obfuscated2Codec.php`, and routes in `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php` (~lines 71-77).

HUNT FOR REAL DEFECTS, in priority order:
1. The vault scope is supposed to be NEVER DIALED AT CONSTRUCTION (stated: "lazy", `lazy()`/`bridgeFor()` derive the connection on first use). Verify no constructor anywhere resolves a session or opens a socket. Find any path where a scope is built eagerly.
2. Multi-account switching via `swapScopeResolver()` — find a window where a request uses account A's session while the active account has been switched to B (a stale resolved scope captured in a closure/singleton). This is a cross-tenant data leak if reachable.
3. `RelayActiveAccount` persists the ACTIVE context in PSR-16 and must NEVER store a session string (stated). Verify that literally in the code — does any path serialize a session into PSR-16, a cache key, or a log line?
4. RelayFilter/RelayPipeline as an onion: find any filter that can swallow, reorder, or duplicate a message; any path where an exception in one stage leaves the pipeline half-applied; the lazy `AccountRelay` construction being invoked twice (double-dial).
5. HTTP surface: `GET/POST accounts/{id}/presence` and `POST accounts/{id}/switch` — find missing authorization (can account B's route act on account A?), missing validation, a missing CSRF/authorization middleware, an IDOR, or an unbounded `id` cast. Read the controller and the middleware stack (`RequireTelegramUserSession`, `ScopeTelegramReadOnly`, `tg.miniapp`).
6. Frame-dial bridge: `RelayFrameDialBridge` with `withFramePump()` — find a pump that is started twice, never stopped, or that keeps a socket open after the request ends.
7. Presence feed: `account:{id}:updates` via `CentrifugoBridge` — find a channel name built from unsanitised input, a missing tenant check on subscribe, or a token that outlives the session it authorises.
8. Zero-regex violations: `preg_*()` in `src/Teleframe/**` is FORBIDDEN. Report ANY occurrence with file:line.

METHOD: for each candidate build a concrete failure scenario. Report only reachable defects. Try to REFUTE each suspicion by reading further; report as SUSPECTED with confidence + refutation attempt.

You MAY nest subagents (children are L3, depth cap 5) — split Control vs Services/Factory vs HTTP controllers. Explicitly encouraged.

RETURN a numbered findings list: severity, `file:line`, one-sentence defect, concrete trigger, confidence + refutation attempt. Then "RULES OUT" for what you checked and found correct. Quote real code. Never invent a defect.

I'll start by mapping the subsystem, then fan out. Let me first look at the actual files to ground the dispatch.

Subsystem is ~2,800 lines. I'll fan out three L3 children and read the core myself in parallel.

Children dispatched. While they work, I'll do the one cheap full-tree check that spans all three slices — the zero-regex sweep — so I have ground truth independent of their reports.

Zero-regex in my slice: **clean** (0 hits in Control/Services/Transport). The 3 tree-wide hits are all inside comments that *name* the ban. Let me confirm that and take independent ground truth on the session-string rule.

Confirmed: all three `preg_` occurrences are inside comments that *name* the ban — **zero-regex is clean**. Now collecting the three children.

All three alive. While they run, let me ground the zero-regex claim in the actual enforcement config rather than just the grep.

Useful: phpstan enforces `preg_*` with `allowIn` limited to `src/Laravel/*` and `src/Schema/*` — so `src/Teleframe/**` and `src/Core/**` are genuinely gated, confirming the ban is real, not aspirational. Also notable: **none of the 12 dirty files touch my subsystem**, so my slice is stable while the children read it.

Child 1 has found a lead outside the named slice (a possible cross-tenant capture in `NotifyServiceProvider`). Letting it chase that.

Child 1 delivered12 findings. Waiting on the other two.

Two independent reads have now converged on the same defect — the `RelayVaultTerminalFactory` generation race (child 1 #2, child 2 #1). That's strong corroboration. Waiting on the third.

Child 3 is actively refuting one of its own findings — exactly the behaviour I asked for.

All three children are in. Before I report, I'll verify the highest-severity claims myself — child 2 marked one **critical** and I won't launder an unverified claim.

Both critical claims verified against the real source. `switchFor()` writes the context key at line 81 then bumps the generation at line 91 — two separate PSR-16 round-trips. `dispatch()` reads context at 177 and generation at 178, then gates the re-seat on **generation alone** at 184, never comparing `$ctx->accountId`. That is a genuine cross-tenant window. Let me confirm the `scope: null` wiring claim, which is the other high-severity item.

Both verified. Let me confirm the `$scope` default is `null` (making the global-key branch live), which is what closes finding2.

Verified all three high-severity claims against source myself. Two children independently converged on the same race — that raises confidence rather than duplicating it.

## Findings

**1. CRITICAL — cross-tenant: stale account pinned to terminal permanently** · `RelayVaultTerminalFactory.php:177-187`
`switchFor()` writes the account key then bumps the generation as two separate PSR-16 round-trips (`RelayActiveAccount.php:81` then `:91`). `dispatch()` reads context (`:177`) and generation (`:178`) non-atomically and gates the re-seat on **generation alone** at `:184` — `$ctx->accountId` is never compared to the seated account:
```php
if ($generation !== $this->seatedGeneration || $this->terminal === null) {
    $this->terminal = $this->factory->terminalFor($ctx);   // ctx may be stale
    $this->seatedGeneration = $generation;                  // records the NEW gen
}
```
**Trigger:** reads straddle a switch → seats stale ctx but records the new generation → every later dispatch sees `4 !== 4`, never re-seats, and sends RPCs on account A while ACTIVE says B. The factory is a process **singleton** over shared mutable state, so all concurrent connections are affected. Deterministic variant: the CAS subsumption documented at `RelayActiveAccount.php:126-129` on plain PSR-16 loses a bump the same way. **Confidence high** — verified in source; children 1 and 2 found it independently. `tests/Laravel/AccountStateW09Test.php` only exercises *sequential* switches.

**2. HIGH — switch writes a scoped key, the only dispatch consumer reads the global key** · `TeleframeServiceProvider.php:575-584` vs `RelaySwitchController.php:50`
The binding passes no `scope:` argument → `$scope = null` → `currentContext()` takes the global branch (`RelayVaultTerminalFactory.php:133-135`). The controller writes `$this->scopeId($request)` (`RelaySwitchController.php:50-51`). The dashboard switch therefore never reaches the dispatch path; the daemon either throws `no active account` (`:181`) or keeps dispatching a stale global account. **Confidence high**, verified directly.

**3. HIGH — `RelaySessionRegistry` loses index entries under contention; a live session becomes permanently invisible** · `RelaySessionRegistry.php:225-227`
The lock-loser performs an **unlocked** read-modify-write; the winner then clobbers it with its stale read:
```php
$ids = $this->index(); $mutate($ids); $this->putIndex($ids);   // loser, no lock
```
The session key exists but never enters `relay:session:index`, so `active()` never reports it and `RelayAccountsCatalog::live()` silently drops it from the switch menu — permanently. This **directly contradicts the class docblock's own claim** at `:23` ("no index entry is lost"). The `finally` token check guards lock release, never the data. **Confidence high.** No test file covers this class.

**4. HIGH — the ticket-granted account is discarded by dispatch** · `RelayVaultTerminalFactory.php:176`
`$inner` accepts `?array $ticketGrant` and never reads it. `VaultMtprotoAnswerer.php:430` does thread the grant in. Combined with #1/#2, a socket that redeemed a ticket for account A dispatches through whichever account is globally active. **Confidence high on the code**; reachability needs a host calling the public un-tenanted `switchTo()` — which the factory's own error message at `:181` instructs callers to use.

**5. MED — `RelayServer` header read has no socket timeout: one silent peer stalls the whole accept loop** · `RelayServer.php:179`
`readExact()` has no `stream_set_timeout`; `acceptLoop()` (`:212-222`) is a serial `for(;;)`. `$acceptTimeoutSeconds` (`:161`) bounds only the accept. A peer that completes the handshake and sends nothing blocks every other client forever. Pre-auth and pre-`hash_equals`. **Confidence high.**

**6. MED — `swapScopeResolver()` orphans a dialed socket** · `RelayFrameDialBridge.php:125`
`$this->seated = null` drops a live `EncryptedConnection`, which has `close()` but no `__destruct` — the fd survives to process exit. N switches → N leaked connections. **Confidence med**; no `src/` caller today, so it bites whoever wires the documented switch.

**7. MED — `stop()` can be undone by a racing `touch()`** · `RelaySessionRegistry.php:63-67` vs `:73-86`
`stop()` deletes the key then drops the index entry; `touch()` re-writes both. A stopped account reports online for up to the 300s TTL and `announce()` publishes `online=true`. The lock covers only the index, never the key+index pair. Both paths are wired (`RelayPresenceController.php:77-79`).

**8. MED — presence-feed channels have no subscribe-side tenant check** · `ChannelNames.php:23`
`sprintf('account:%d:updates', $accountId)` carries no tenant component and the id is a small sequential integer. `CentrifugoBridge` is **publish-only**; there is no connect endpoint, no token minting, and no subscription ACL anywhere in `src/`. Config ships publish credentials only (`teleframe.php:154-158`), and `docs/usage/integration.md:255` describes the secret as publish-side. Tenant B subscribing to `account:1:updates` would receive tenant A's stream. **Confidence med** — the code fact is high, but enforcement is host-side and I cannot prove the host hasn't restricted it.

### Lower severity
**9.** `RelayTerminal` memoizes its scope forever with no invalidation seam (`:90`), while `RelayFrameDialBridge` has exactly the missing counterpart `swapScopeResolver()`. **10.** A resolver yielding `null` latches `resolved = true` with a null scope and never retries (`:84-91`) — production resolver throws instead, so unreachable. **11.** `RelayAccountsCatalog` takes no tenancy parameter (`:34-41`). **12.** `AccountUpdateStream::next()` consumes the update before filtering, so a publisher exception loses it with no requeue (`:92-108`). **13.** `openssl_encrypt`'s `string|false` return is unchecked in `Obfuscated2Cipher.php:103-111`; a failure yields an empty write that silently drops payload.

## Rules out- **Zero-regex: CLEAN** — I verified this myself, independent of the children: 0 hits across `Control/`, `Services/`, `Transport/`; the only 3 tree-wide occurrences are comments *naming* the ban (`MessageSearchIndexer.php:92`, `PeerTarget.php:32`, `WarmLedger.php:171`). `phpstan.neon.dist:14-20` enforces it with `allowIn` limited to `src/Laravel/*` and `src/Schema/*`.
- **IDOR / missing authz: refuted.** Ownership is enforced by scoped query **before every side effect** in both controllers (`RelayPresenceController.php:45,69`, `RelaySwitchController.php:40`), and `ConcernsScopesVault.php:41` scopes on `owner_type` + `owner_id`, so `User#1` cannot reach `Admin#1`. Covered by tests.
- **CSRF / middleware: correct.** Routes sit in a group defaulting to `['web','auth']` + `tg.readonly` (`DashboardRoutes.php:58-68`); `web` carries CSRF.
- **Validation: correct.** `->whereNumber('id')` constrains to `[0-9]+`; no `findOrFail` or raw interpolation; both controllers read **no request body at all**.
- **Channel-name injection: refuted** — `%d` against an `int` from an ownership-verified row.
- **Never-dialed-at-construction: correct.** No constructor in the slice resolves a session or opens a socket; `RelayTerminal::__construct` uses first-class callable syntax (`$resolver(...)`) which does not invoke.
- **Frame pump lifecycle:** `withFramePump()` is a plain assignment — a second call *replaces* rather than double-starts.
- **Registry cross-tenant bleed:** safe *because* ids are global PKs, not despite it. Bounded by TTL.

Two honest caveats: findings 6, 4 and parts of 8 are host-wiring-only (no `src/` caller), and **several "defects" a review would flag are documented intentional** — the CAS subsumption at `RelayActiveAccount.php:126-129` is explicitly called "the residual window." Finding 1 is different: the two-key write-then-bump is *not* documented, and it fails silently rather than being a bounded window.

I read nothing into `.env`, ran no artisan/migration/network command, and edited nothing — `git status` still shows the same 12 pre-existing dirty entries, none in this subsystem.
