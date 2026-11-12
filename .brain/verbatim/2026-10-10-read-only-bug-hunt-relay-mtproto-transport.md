You are an L3 READ-ONLY bug-hunting subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES (violating any is a mission failure):
- NEVER edit, create, delete, stage, commit, revert, stash, or checkout ANY file. Read only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. NEVER open a Telegram/MTProto network connection (no `teleframe:relay`, no `teleframe:daemon`).
- Session strings are CREDENTIALS: never print one, never read or cat `.env` contents.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure to report.

YOUR SLICE (read these IN FULL, every line):
- src/Laravel/Services/RelayFactory.php
- src/Laravel/Services/RelaySessionResolver.php
- src/Laravel/Services/RelayActiveAccount.php
- src/Laravel/Services/RelayScope.php
- src/Laravel/Services/RelayDispatchContext.php
- src/Laravel/Services/RelayVaultTerminalFactory.php
- src/Laravel/Services/RelayTicketBroker.php
- src/Laravel/Services/RelayReadOnlyGrants.php
- src/Core/MTProto/Transport/RelayFrameDialBridge.php
- src/Core/MTProto/Transport/RelayServer.php
- src/Core/MTProto/Transport/Obfuscated2Codec.php
Also read as context: src/Teleframe/Control/AccountRelay.php, RelayTerminal.php, RelaySessionRegistry.php.

HUNT FOR REAL, REACHABLE DEFECTS in this priority order:
1. LAZY-VIOLATION (highest priority): the vault scope is supposed to be NEVER DIALED AT CONSTRUCTION — "lazy()" and RelayFactory::bridgeFor() must derive the EncryptedConnection from a live scope's getSession() on FIRST USE, never before. Find ANY constructor, property initializer, or eager call that resolves a session or opens a socket. Also find any path where the lazy is invoked more than once (double-dial / double getDC).
2. MULTI-ACCOUNT SWITCH WINDOW (cross-tenant data leak if reachable): swapScopeResolver() on RelayFrameDialBridge is the multi-account switch. Find a window where a request uses account A's session while the active account has already been switched to B — i.e. a stale resolved scope captured in a closure, a singleton, a static, or a cached property that is NOT invalidated on switch. Trace RelaySessionResolver + RelayActiveAccount + RelayVaultTerminalFactory carefully for this.
3. SESSION-STRING LEAK: RelayActiveAccount persists the ACTIVE context in PSR-16 and must NEVER store a session string. Verify that literally. Does ANY path serialize a session string into PSR-16, into a cache key, into a log line, into an exception message, or into the ticket broker? Check RelayTicketBroker and RelayVaultTerminalFactory for the same. Report file:line for any leak.
4. FRAME PUMP LIFECYCLE: RelayFrameDialBridge::withFramePump() — find a pump started twice (two concurrent pumps on one connection), a pump never stopped, or a pump that keeps a socket open after the request ends (leak across requests). Check every exit path including exceptions.
5. RelayServer / Obfuscated2Codec: unbounded reads, missing length bounds, a frame that can be spoofed to exceed an allocation, a missing/incorrect auth-key or message-seq validation, and any socket that is not closed on error.
6. ZERO-REGEX VIOLATION: `preg_*()` is FORBIDDEN anywhere in src/Teleframe/** and src/Core/**. Report ANY occurrence with file:line.

METHOD: for each candidate, build a CONCRETE failure scenario (specific inputs/state → specific wrong behavior). Try hard to REFUTE each suspicion by reading further, and say what you read that refutes it. Report only reachable defects; anything unproven goes in a separate SUSPECTED section with confidence + the refutation attempt.

RETURN a numbered findings list. For each: SEVERITY (critical/high/med/low), `file:line`, one-sentence defect, concrete trigger, confidence (high/med/low) + what you tried to refute it. Then a "RULES OUT" section listing what you checked and found correct. Quote real code lines (short) as evidence. NEVER invent a defect — if you find nothing in a category, say so.

I'll start by reading the slice files in full.

## FINDINGS

---

### 1. SEVERITY: **critical** — cross-account dispatch: a stale `RelayContext` is seated and the *new* generation is recorded, permanently pinning the terminal to the wrong account

**`src/Laravel/Services/RelayVaultTerminalFactory.php:177-187`**

```php
$ctx = $this->currentContext();              // 177  ← read #1 (account key)
$generation = $this->currentGenerationScoped(); // 178 ← read #2 (generation key)
...
if ($generation !== $this->seatedGeneration || $this->terminal === null) {
    $this->relay    = $this->factory->forAccount($ctx);      // 185  ← ctx may be STALE
    $this->terminal = $this->factory->terminalFor($ctx);    // 186
    $this->seatedGeneration = $generation;                   // 187  ← records the NEW gen
}
```

The two PSR-16 reads are **not atomic with each other and not atomic with the writer**. `RelayActiveAccount::switchFor()` (`RelayActiveAccount.php:81-91`) writes the account key *first* and bumps the generation *second* — two round-trips to Redis.

**Concrete trigger:**
1. ACTIVE = account 5, generation = 3. Terminal seated on 5.
2. Dashboard POST `accounts/9/switch` fires `switchFor()`. The controller process runs `cache->set('relay:active:account', …9…)`, then — before the `increment()` returns — the daemon's dispatch closure executes:
   - line 177 reads the **account** key → gets the *pre-switch* value… except the `set` already landed, so instead read #1 gets **9**… The failing interleaving is: read #1 at `t1` (gets **5**, before the `set`), writer `set(9)` at `t2`, writer `increment` at `t3`, read #2 at `t4` (gets **4**).
3. Line 184: `4 !== 3` → re-seat. Line 185/186 build relay/terminal for `ctx` = **account 5**. Line 187 records `seatedGeneration = 4`.
4. Every subsequent dispatch: `currentContext()` → **9**, `currentGenerationScoped()` → **4**. `4 !== 4` is false and `$this->terminal !== null` → **no re-seat**. The singleton now dispatches every RPC against account **5** while the UI/ACTIVE context says account **9**, until some *further* switch bumps the generation again.

This is not a single-request race only: `RelayVaultTerminalFactory` is a **process singleton** (`TeleframeServiceProvider.php:560`) and `$inner` is a closure bound to `$this`, so `$relay`/`$terminal`/`seatedGeneration` are shared mutable state across *all* concurrent socket connections in the daemon. Two concurrent RPCs in the same process that straddle one switch are enough.

**Net effect:** a tenant/socket holding a ticket for account 9 has its RPCs executed on account 5's Telegram session, and vice versa.

**Confidence: high.** Refutation attempt: I read `RelayActiveAccount::switchFor()` (writes-then-bumps), `bumpGeneration()` (Redis `INCR` fast path — *does* make the generation bump atomic with itself, but not with the account-key write), `currentContext()`/`currentGenerationScoped()` (two independent `CacheInterface::get` calls), and `tests/Laravel/AccountStateW09Test.php:69-119` (only exercises **sequential** switches, never an interleaved read pair). I looked for a lock, a versioned single-key payload, or a compare-and-set on `seatedGeneration` — there is none. Nothing refutes it.

---

### 2. SEVERITY: **high** — the dashboard switch writes a *scoped* key; the only production dispatch consumer reads the *global* key, so a switch never activates the account (and can silently dispatch the previous one)

**`src/Laravel/Providers/TeleframeServiceProvider.php:575-584`** (constructs the factory with `scope: null`) vs **`src/Laravel/Http/Controllers/Dashboard/RelaySwitchController.php:50-58`** (writes with `$this->scopeId($request)`).

```php
// RelaySwitchController.php:50
$switcher->switchFor($this->scopeId($request), new RelayContext(...));
//   → writes relay:active:account:App\Models\User#7   and bumps relay:active:generation:App\Models\User#7

// TeleframeServiceProvider.php:575 — no `scope:` argument ⇒ $scope = null
return new RelayVaultTerminalFactory($app->make(RelayFactory::class), $app->make(RelayActiveAccount::class), ...);
//   → RelayVaultTerminalFactory.php:133-148 reads current() / currentGeneration()  = the GLOBAL keys
```

**Trigger:** a user switches account 9 in the dashboard. The write lands on `relay:active:account:<User#7>`. The relay daemon (which resolves `app(RelayVaultTerminalFactory::class)` — `RelayCommand.php:87`) reads `relay:active:account` (global). Two outcomes: (a) nothing ever wrote the global key (`switchTo()` has **no production caller** — grep across `src/` finds only the BC definition), so the daemon throws `RuntimeException('… no active account — call RelayActiveAccount::switchFor first')` (`RelayVaultTerminalFactory.php:181`); or (b) an earlier BC/global write exists, so the daemon **keeps dispatching the old account** while the UI shows9.

**Confidence: high.** Refutation attempt: I grepped every `new RelayVaultTerminalFactory(` (only line 575) and every `switchTo(`/`switchFor(` call site in `src/` (only `RelaySwitchController.php:50`, scoped). I read `currentContext()`/`currentGenerationScoped()` (lines 131-148) — the `null`-scope branch is the legacy global path, confirmed. Nothing refutes it.

---

### 3. SEVERITY: **med** — `swapScopeResolver()` drops the cached `EncryptedConnection` without closing it → socket/fd leak per account switch

**`src/Core/MTProto/Transport/RelayFrameDialBridge.php:125`**

```php
$this->seatScope = $resolver(...);
$this->seated = null;     // ← old EncryptedConnection orphaned, socket still open
```

`EncryptedConnection` exposes `close()` (`EncryptedConnection.php:1019-1024`) but has **no `__destruct`** (grep confirms: only `Client.php:724` has one). So dropping the last reference to a *dialed* connection never `fclose()`s its socket — the fd survives until process exit.

**Trigger:** bridge seated on account A, first RPC dialed A's DC and left `$this->seated->socket` open. Dashboard `swapScopeResolver(fn => B)` runs. Next `surface()` builds a fresh connection for B. A's socket is leaked. Repeat N switches → N leaked Telegram TCP connections in the long-lived `teleframe:relay` daemon.

**Confidence: med.** *Not currently reachable in production*: `swapScopeResolver()` has **no caller anywhere in `src/`** (grep shows only its own definition and docblocks; `bin/standalone-smoke.php` doesn't call it either). The leak is real for any host that wires the documented multi-account switch. Also note the swapped-out connection is the one a *host's* `withFramePump` may still hold.

---

### 4. SEVERITY: **med** — `RelayServer` reads the header with **no socket timeout**: one silent client stalls the entire accept loop (pre-auth, single-threaded)

**`src/Core/MTProto/Transport/RelayServer.php:179`** and **`:332-344`**

```php
$header = self::readExact($client, Obfuscated2Codec::HEADER_SIZE);
// readExact(): while (strlen($buffer) < $length) { $chunk = @fread($socket, …); … }
//               — no stream_set_timeout() anywhere in the class
```

`stream_socket_accept()`'s `$acceptTimeoutSeconds` bounds only the **accept** (`RelayServer.php:161`), not the subsequent read. `stream_set_blocking($client, true)` is set in `pump()` but the header read happens before that, on a default-blocking socket.

**Trigger:** any peer that completes the TCP handshake then sends nothing (or1 byte) holds `serveOnce()` blocked in `fread` **forever**. `acceptLoop()` (`RelayServer.php:212-222`) is a serial `for(;;) { serveOnce($server); }` — one such connection stops every other client from being served, and nothing times it out. Reachable whenever the raw leg is bound at all: default loopback (`:136` only guards *non*-loopback binds without a secret), or any legitimate bind with `TF_RELAY_TCP_SECRET` set — where it is a pre-authentication, pre-`hash_equals` denial of service from any host that can reach the port.

**Confidence: high.** Refutation attempt: I read `readExact()` in full, `serveOnce()`, `acceptLoop()`, and grepped for `stream_set_timeout`/`set_blocking` across `src/Core/MTProto/Transport/` — neither appears for the header path. No timeout, no `stream_select` guard around the read.

---

### 5. SEVERITY: **low** — OpenSSL failure silently turns relayed payloads into **empty** writes instead of failing the connection

**`src/Core/MTProto/Transport/Obfuscated2Cipher.php:103-111`** (used by `RelayServer.php:193-198`)

```php
$keystream = openssl_encrypt(str_repeat("\0", $length + $skip), 'aes-256-ctr', …);
// $keystream is string|false — return value unchecked
return $data ^ substr($keystream, $skip, $length);
```

`openssl_encrypt` returns `false` on failure (bad cipher/iv length, OpenSSL error). Verified on this host: PHP's string `^` with unequal-length operands yields `""`, so `"payload" ^ ""` → `""`. `writeAll($upstream, "")` (`RelayServer.php:302`) writes nothing and the loop continues — the client believes its request is proxied while the bytes are silently dropped.

**Trigger:** any OpenSSL-level failure in the cipher (provider/entropy hiccup, FIPS-restricted build refusing aes-256-ctr).

**Confidence: low** (real defect, but I could not construct an environment that triggers it; the missing return check is provable, the trigger is not). Refutation attempt: confirmed `openssl_encrypt`'s signature returns `string|false` and that nothing between line 103 and 111 inspects it.

---

## SUSPECTED (could not prove reachable)

- **`RelayServer.php:199`** — `catch (Obfuscated2Exception|RuntimeException)` is narrow; any other `Throwable` escapes `serveOnce` and terminates `acceptLoop()`. I enumerated candidate throwers (`unpack()` on `false`, `ord()` on an empty byte, `$cipher` `TypeError`) and every one is guarded by exact-`substr` lengths upstream, so I found **no provable trigger**. Confidence: low.
- **`RelayFrameDialBridge::seated()`:222** — the derived `EncryptedConnection` is a *fresh, never-initialised* connection (`inited = false`, no socket, new random `sessionId`), distinct from the `UserAccountScope`'s own `MTProtoClient` connection. If a host's `withFramePump` pushes into it, the frames land on a connection that never performed the MTProto handshake. I could not prove reachability: `withFramePump()` has no caller in `src/` either. Confidence: low.
- **`RelaySessionResolver::defaultVaultLoader()`:89** — `TelegramAccount::query()->find((int) $accountIdRef)` has **no tenant predicate**. Safe on the only production path (`RelaySwitchController` validates via `scopedAccounts($request)->whereKey($id)` before the id ever reaches a `RelayContext`), but the BC `switchTo()` surface has no tenancy check at all. Confidence: low / defence-in-depth.

## RULES OUT (checked, found correct)

1. **LAZY-VIOLATION — none found.** Every construction path is lazy:
   - `RelayFrameDialBridge::lazy():97-107` builds `new EncryptedConnection($placeholder)` at *build* time, but `EncryptedConnection::__construct` (`EncryptedConnection.php:104-110`) only assigns `$socket = null`, mints a `sessionId` from `random_bytes`, and copies `serverSalt`. **No socket, no I/O.**
   - `RelayFactory::forAccount/terminalFor/bridgeFor` (all 3) only assemble closures; `AccountRelay::__construct` stores the resolver; `RelayTerminal::__construct` does `$resolver(...)` (first-class callable syntax — it does **not** invoke it), and `resolveScope()` is gated on `$this->resolved` (line 84-91).
   - `RelayVaultTerminalFactory::__construct` only wraps `config()` in a `Closure::fromCallable`; `RelayActiveAccount::__construct` only assigns.
   - No property initializer in the slice resolves a session or opens a socket.
2. **Double-dial / double-resolve — none.** `seated()` caches into `$this->seated` (`:197-198`); `surface()`, `lease()` and `pumpFrame()` all route through it. `resolveScope()` in `RelayTerminal` resolves exactly once.
3. **SESSION-STRING LEAK — none found.** `RelaySessionResolver` holds `$session` in a local only: it is passed to the client factory (`RelaySessionResolver.php:64`) and never returned, logged, cached, or interpolated — the failure message at `:56-59` contains only `accountId` and `dcId`. `RelayActiveAccount::switchFor` (`:83-88`) persists only `{account_id, dc_id, label, switched_at}` — no session field. `RelayTicketBroker::mint` (`:84-89`) stores only `{account_id, user_id, read_only, consumed}` and the cache key is `telegram_relay_ticket:<uuid>.<256-bit>`. `RelayVaultTerminalFactory` logs only `id=%d (dc=%d)` at `:189-194` and the method name at `:207-210`. `RelayScope` carries only `client` + `dcId` (`:18-21`). `RelaySessionRegistry` stores `relay_id`/`started_at`/`last_seen_at` only.
4. **FRAME PUMP — no double-start, no leaked socket from the bridge.** `withFramePump()` (`:148-153`) is a plain assignment — a second call *replaces* the pump, it does not start a second one; `pumpFrame()` (`:161-166`) is a per-frame synchronous invoke with no loop of its own, so the bridge starts nothing it can fail to stop, and it keeps no socket of its own.
5. **Obfuscated2Codec — no unbounded read, no spoofable allocation.** `parseHeader` hard-requires exactly 64 bytes (`:99-103`), does all key derivation on `substr` slices of that fixed window (`:128-134`), and decrypts only the fixed 8-byte tail (`:139-144`). The tag is matched by exact `array_search(..., strict)` against the three known constants (`:147-152`). `readExact()` is bounded by a caller-supplied constant (64 / 64). The relay is a byte proxy — it never parses a length field, so no client-controlled length reaches an allocation. `serveOnce()`'s `finally` (`:201-208`) closes **both** sockets on every exit path including exceptions, and `pump()`'s own trailing `fclose` is skipped safely because `is_resource()` is false after `fclose`.
6. **Auth-key / seq validation** — N/A by design and documented at `Obfuscated2Codec.php:37-42`: the accept-mode codec authenticates nobody; the guard is `acceptToken` (HMAC-SHA256) checked with `hash_equals` over exactly `AUTH_TOKEN_BYTES` (`:172-177`), and `listen()` refuses any non-loopback bind without a secret (`:136-140`, verified via `isLoopbackHost` handling IPv4 `127.`, `::1` and `localhost`).
7. **ZERO-REGEX — clean.** `rg -n "preg_(match|replace|split|grep|search|filter|quote|replace_callback|match_all|gsub)"` over `src/Teleframe` and `src/Core` returns **one hit, and it is a comment**: `src/Teleframe/Ingest/MessageSearchIndexer.php:92` — `* needs either a preg_split (banned here) or a hand-rolled UTF-8 scanner; the`. Not a call site, and outside my slice. No slice file contains any `preg_*` call.
