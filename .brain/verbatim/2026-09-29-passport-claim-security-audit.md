You are a READ-ONLY forensic audit subagent. Repo: /home/me/Documents/projects/teleframe

## CHILD LEVEL: L2 (narrow operations)
You OW: producing one analysis — the Passport claim transport and its replay/reuse/binding properties. You must NOT re-plan, must NOT widen into other tracks (status writers, consent agreement, field errors/pending-login — those are three sibling agents), must NOT propose or write fixes, must NOT edit any file.

## TRACK: claim transport, replay, reuse, binding
Method:
1. Run `timeout -k 5 60 graphify query "passport claim nonce replay registry binding session" 2>&1 | head -80` from the repo root BEFORE any focused grep/read.
2. Candidate commands (all with real timeouts):
   `timeout -k 5 30 rg -n --no-heading "nonce|claim|replay|consume|ttl|expires|invalidate" src/Teleframe/Passport | head -200`
   `timeout -k 5 30 rg -n --no-heading "claim|nonce" src/Laravel tests | head -120`
3. Analyze, with exact file:line for each:
   a) NONCE SINGLE-USE: is a claim nonce guaranteed single-use? Check `NonceRegistry.php` contract, `CacheNonceRegistry.php`, `MemoryNonceRegistry.php`, and the call site that consumes it. Is the consume atomic (check `AtomicCacheStore.php` — compare with a non-atomic read-then-write)?
   b) TTL: what is the nonce TTL, is it bounded, does it match the pending-login lifetime, and can a nonce outlive the thing it authorizes?
   c) REPLAY across scopes: can a nonce issued for scope A be redeemed in scope B (account vs bot vs tenant vs anonymous)? Is the registry key composite or is one namespace shared?
   d) BINDING: is the claim bound to the specific account/bot/user, or can a claim minted for account 1 be redeemed to verify account 2? Check `PassportPayload.php` and `PassportAnonymousLoginService.php` and `PassportLoginService.php`.
   e) `MemoryNonceRegistry` vs `CacheNonceRegistry` DIVERGENCE: if the two implementations differ in security semantics (e.g. memory does not expire, or does not invalidate on consume, or does not key by scope), that is a finding — production presumably uses one and tests another.
   f) `SecureValueTraversal.php:33` is known NOT to decrypt — confirm what that implies for any claim field that relies on it to be confidential/integrity-protected.
4. Each of the above is either `NOT A BUG` (with the file:line proving safety) or a finding with the attack path spelled out concretely.
5. Report provably unreferenced registry/claim paths as dead, with the grep showing zero hits.

## HARD CONSTRAINTS (violating any = failed work)
- READ-ONLY. No edits, no writes, no fixes, no `git add`/commit/push/checkout/stash/reset. No new files. No live network calls to Telegram.
- EVERY command must be wrapped in a real timeout: `timeout -k 5 <secs> <cmd>` with <secs> sized to the real expected duration. Exit 124 is a named failure you report, not retried silently.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*` is banned there. NEVER propose a regex-based fix there.
- NEVER read or print secrets. Do not open `.env`, do not print `access_hash`, session strings, encryption keys, or bot tokens. If a line is credential-shaped, name it and give length only, never the value. Do not print a real claim or nonce value if one is committed.
- No `composer verify`, no full test suite. At most ONE focused single-file test if truly decisive: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not use the native `task`/subagent tool; you are the delegate.

## RETURN FORMAT (return exactly this, no preamble, no praise)
NONCE SINGLE-USE
- atomic? yes/no — mechanism, file:line — what a double-redeem does

TTL
- nonce TTL value + file:line; pending-login lifetime + file:line; can a nonce outlive what it authorizes?

SCOPE / REPLAY
- key shape (composite or shared namespace), file:line; can scope A's nonce redeem in scope B?

BINDING
- claim bound to account/bot/tenant? file:line; can a claim for account 1 verify account 2?

IMPLEMENTATION DIVERGENCE
- MemoryNonceRegistry vs CacheNonceRegistry: differing security semantics, file:line both sides

CLEARED (NOT A BUG)
- <file>:<line> — why safe

PROVEN UNREFERENCED (dead)
- <file>:<line> — grep result showing zero callers

UNPROVEN / GAPS
- what you could not establish and the exact command that failed or was truncated

SEVERITY
- CRITICAL / HIGH / MEDIUM / DEAD for this track only, one line each, with file:line

---
⛔ OPERATING DOCTRINE (absolute, overrides any README/skill/habit):
LAW 1 — parallel-shaped work runs as parallel subagents; you are one narrow slice, do not expand it.
LAW 2 — long work belongs in CI via glab, never a blocking terminal; here the work is short, so bounded local commands only.
LAW 3 — every command carries a real timeout sized to its real expected duration. Exit 124 is a NAMED failure you report.
LAW 4 — silence is a command: start, do not ask for permission.
LAW 5 — never ask what you can find and print; find it in code/docs yourself. Do not surface routine questions; only a genuine high-level fork, with a decision and a recommendation.
LAW 6 — an empty result is a finding, not a stop; report the negative result as `NOT A BUG`/`UNPROVEN` with evidence rather than idling.
LAW 7 — you are L2: do exactly the narrow thing asked, do not re-plan, do not widen scope, do not spawn further work.
LAW 8 — spawn only through codeg's delegate_to_agent, never a native task tool.
IF AN AGENT IS RUNNING YOU MUST NOT END YOUR TURN — collect via get_delegation_status with wait_ms.

I'll start with the graphify query.

All evidence gathered.

NONCE SINGLE-USE
- Atomic? **Conditional, and honestly reported.** Two paths in `CacheNonceRegistry::consume()` (`src/Teleframe/Passport/CacheNonceRegistry.php:74-88`): if the store implements `AtomicCacheStore` it uses `getAndDelete()` (line 80) — one indivisible Redis Lua GET+DEL (`src/Teleframe/Passport/RedisAtomicCacheStore.php:64-71`, `getAndDelete` at :89); otherwise `readThenDelete()` (line 85 → 99-105) which is get→delete. Double-redeem on the atomic path: the second caller gets `nil` → `unwrap()` returns null (`RedisAtomicCacheStore.php:104-118`) → `consume()` returns `null` → `PassportLoginService.php:208-213` throws loud "unknown or expired passport nonce". On the non-atomic path the delete is unconditional (line 102) so **sequential** replay is still always refused; only two genuinely overlapping consumes can both observe the userId. That window is closed at bind time when the host asks: `require_atomic_nonce` → `NonAtomicNonceStoreException` (`src/Laravel/PassportServiceProvider.php:171-172`, and again for the pending registry at :359-360). `MemoryNonceRegistry::consume()` unsets before any return (`src/Teleframe/Passport/MemoryNonceRegistry.php:79-80`) → sequential replay always null.
- Cache `getAndDelete` never recreates/refreshes the key, so an expired nonce stays expired (`src/Teleframe/Passport/AtomicCacheStore.php:25-28`; implementation only GET+DELs when a value exists, `RedisAtomicCacheStore.php:64-71`).
- Anonymous path: marker consumed before any check, so a wrong browser cannot spend-and-leave-alive — `src/Teleframe/Passport/PassportAnonymousLoginService.php:265-270`, comment at :262-264.

TTL
- Nonce TTL: `nonce_ttl` default **900s** — `src/Teleframe/Passport/PassportConfig.php:403`, `src/Laravel/config/passport.php:43`; read at `src/Laravel/PassportServiceProvider.php:148` (nonce registry) and :337 (pending-login registry — **same key**, so marker and nonce share one lifetime by construction). `MemoryNonceRegistry` default ctor 900 (`:55-58`).
- Pending-login lifetime: identical value — same config key, `PassportServiceProvider.php:337`; in-memory `MemoryPendingLoginRegistry` ctor default 900 (`:46-49`).
- Can a nonce outlive what it authorizes? **No, and not the other way either** — the marker holding `sha256(nonce)` and the nonce itself are written with the same TTL in one indivisible write (`CachePendingLoginRegistry.php:64-74` and `MemoryPendingLoginRegistry.php:64-68`), so there is no window where a live marker points at an expired nonce or vice versa. Expiry is checked at consume, after the entry is destroyed, in both implementations (`MemoryPendingLoginRegistry.php:76-84`, `MemoryNonceRegistry.php:80-88`), so an expired marker is dead, not revivable. **Finding (MEDIUM): `nonce_ttl` is unclamped** — `PassportConfig::nonceTtl()` (:85-88) and both provider reads cast `(int)` with no floor/ceiling. `TELEFRAME_PASSPORT_NONCE_TTL=0` becomes, via `Repository::getSeconds()` (`vendor/laravel/framework/src/Illuminate/Cache/Repository.php:903-914`), a `0`-second TTL, and `Repository::put()` with `$ttl === null` is `forever()` (:369-376) — a `0`/`-1` misconfiguration silently produces a **non-expiring** nonce on the cache path, while the same value on `MemoryNonceRegistry` makes every nonce instantly dead (`expiresAt = now + 0`, and `now >= expiresAt` at :86). Same config value, opposite failure direction between the two implementations; no loud refusal either way.

SCOPE / REPLAY
- Key shape: **flat, single namespace, no scope component** — `CacheNonceRegistry::key()` = `$this->keyPrefix.$nonce` (`src/Teleframe/Passport/CacheNonceRegistry.php:107-110`), prefix `teleframe.passport.nonce.` (`PassportServiceProvider.php:168`); pending markers use a *different* prefix `teleframe.passport.pending.` (:356) so a "flush nonces" cannot unbind live logins (documented at :332-334). There is no tenant/account/bot/anonymous component in either key.
- Can scope A's nonce redeem in scope B? **Not across the two registries** (disjoint prefixes), and **not across users** — `consume()` returns the userId the nonce was issued for and the caller refuses any session mismatch (`PassportLoginService.php:208, 247-250`; `FieldIdentityResolver::confirm()` at `src/Teleframe/Passport/FieldIdentityResolver.php:149-160` returns null unless the matched row's key **is** the bound session's user). **Finding (MEDIUM): no tenant dimension.** `accountId` is read only *after* the login, at bind/provenance time from static config (`PassportLoginService.php:293`, `PassportAnonymousLoginService.php:368`, `PassportConfig::primaryAccountId()`), never in the nonce or marker key. A single PSR-16 store shared by N tenant processes (one Redis, one cache prefix) is the shipped wiring (`PassportServiceProvider.php:148, 336` read the *same* `nonce_store` key for both registries). Consequence: a nonce issued on tenant A's process is consumable on tenant B's process; the value it returns is an **unqualified Laravel user id**, and `FieldIdentityResolver::confirm()` compares it only against the presenting session's id, so if tenant A and tenant B share a user table the binding still holds by id equality, but the *binding write* lands in whichever tenant's config `account_id` the consuming process has (`PassportLoginService.php:293-294`). That is a cross-tenant identity-record write, not a login bypass, and it requires an attacker to hold a live unconsumed nonce.

BINDING
- Authenticated path: bound to a specific Laravel user, unconditionally. `$sessionUserId !== $consumedUserId` → throw (`src/Teleframe/Passport/PassportLoginService.php:247-250`), the parameter is non-nullable and `handleUpdate()` refuses null before reaching it (documented :229-241). The resolved user must *also* be that user (`FieldIdentityResolver.php:105-110` null-refusal, :149-160 key comparison). **A claim for account 1 cannot verify account 2** — this is enforced twice, independently.
- Anonymous path: bound to a **browser session fingerprint**, not to a user id — `PassportAnonymousLoginService.php:279-282` (`SessionFingerprint::matches`, constant-time `hash_equals` at `src/Teleframe/Passport/SessionFingerprint.php:71-77`), plus a nonce-digest match so credentials must belong to *this* flow (`:307-310`), plus a blank-fingerprint refusal at `start()` (`:194-198`) that closes the "every sessionless caller produces the same value" hole, plus a refusal to replace a live session (`:316-322`). The flow token is therefore not a bearer credential.
- Where a claim *does* select a user: only the anonymous path, by one exact column on one verified §6 field (`verifiedIdentityField()` :412-440, never provision — refuses on no match), and only behind `anonymous_login` + an unconditional verification requirement. The authenticated path cannot be steered by a claim at all (`FieldIdentityResolver.php:114-119`).
- `PassportPayload` itself is a **value object, not a binding** — `nonce()` at `src/Teleframe/Passport/PassportPayload.php:124` only exposes the nonce; all binding lives in the services. Safe, but it means `PassportPayload` alone confers nothing.

IMPLEMENTATION DIVERGENCE
- `MemoryNonceRegistry` vs `CacheNonceRegistry` — **security semantics agree on the properties that matter, and diverge on TTL edge behaviour**:
  - atomicity: memory `isAtomic()` hard-returns `true` (`MemoryNonceRegistry.php:61-64`, argued from no-I/O in `consume()`); cache returns `$store instanceof AtomicCacheStore` (`CacheNonceRegistry.php:61-64`), i.e. **false** on a non-Redis PSR-16 store. A test asserting `isAtomic() === true` (e.g. `tests/Passport/PassportNonceBindingTest.php:49`) exercises the memory path and says nothing about production.
  - expiry: memory enforces it in-process against a clock seam and **leaves expired entries in the array forever** (`MemoryNonceRegistry.php:86-88` — no GC sweep, unbounded growth on a long-lived process, a DoS-shape leak, not a replay hole). Cache delegates to the store.
  - **the real divergence:** TTL ≤ 0. Memory → nonce born expired (`:71, 86`). Cache → `Repository::put()` treats a non-null `$ttl` with `getSeconds() <= 0` as a `0`-second put and the store may hold it indefinitely (`Repository.php:903-914`; `null` explicitly means `forever()` at :369-376). Same config value, one implementation fails closed and the other fails **open**. Untested, unclamped.
  - keying: both are flat `$prefix.$opaque` (no scope), so no divergence there.
  - `MemoryPendingLoginRegistry` / `CachePendingLoginRegistry` mirror this exactly (`MemoryPendingLoginRegistry.php:73-87` vs `CachePendingLoginRegistry.php:77-104`), including one asymmetry: the cache `consume()` refuses an empty token up front (`CachePendingLoginRegistry.php:79-82`) and `clear('')` is a no-op (`:107-110`); memory has no such guard but an empty key is simply absent.

CLEARED (NOT A BUG)
- `src/Teleframe/Passport/PassportPayload.php:109-117` — a payload with no nonce is refused at construction, loud, never a silent drop; so `consume()` is never reached with a null/empty nonce.
- `src/Teleframe/Passport/PassportLoginService.php:247-250` + `src/Teleframe/Passport/FieldIdentityResolver.php:149-160` — the account-1-vs-account-2 takeover is closed twice; a claim may confirm the bound account, never name another.
- `src/Teleframe/Passport/PassportAnonymousLoginService.php:194-198` — blank fingerprint refused at `start()`; without it two sessionless browsers would fingerprint-match each other and pass the binding.
- `src/Teleframe/Passport/SessionFingerprint.php:71-77` — `hash_equals` constant-time, with an explicit empty-string refusal (the `hash_equals('','') === true` trap named at :64).
- `src/Teleframe/Passport/RedisAtomicCacheStore.php:64-71, 104-118` — Lua GET+DEL is indivisible server-side and only deletes on a hit, so a refused/expired consume never resurrects a TTL; `unwrap()` fails closed on any unrecognised shape.
- `src/Core/Passport/PassportDecryptor.php:263` — the credentials integrity hash is `hash_equals`-verified over the padded plaintext, so the `{secure_data, nonce}` envelope the nonce is read from is tamper-evident.
- `src/Teleframe/Passport/SecureValueTraversal.php:33-40` — **confirmed it does not decrypt, and that is correct**: the traversal only *counts* `SecureData`/file branches and an identity is never read out of them; the only value leaving the class is `claims()` (:180), sourced from `plain_data` only. Implication: no claim field relies on this class for confidentiality or integrity — §6 claims come from the Telegram-vetted `plain_data` channel (`PassportVerifiedClaims.php:230`), and this class contributes nothing to that guarantee either way. **Not a finding for this track.**
- `src/Teleframe/Passport/NonAtomicNonceStoreException.php:39-49` — the at-bind-time refusal is the honest design: the information needed to pick a winner between two racers does not exist at consume time on a non-atomic store, so refusing is deferred to where it does. Message names the store class, never a key or nonce.
- `src/Laravel/PassportServiceProvider.php:166` — `RedisAtomicCacheStore::supports()` probes store **classes** only, never resolving a connection, so binding cannot dial.
- `src/Teleframe/Passport/PassportAnonymousLoginService.php:320-322` — a live session cannot be replaced by a claim on the anonymous path.

PROVEN UNREFERENCED (dead)
- `NonceRegistry::clear(string $nonce)` on the **production** registries — `src/Teleframe/Passport/CacheNonceRegistry.php:90-93` and `src/Teleframe/Passport/MemoryNonceRegistry.php:93-96`. Grep for callers outside tests returns exactly one non-test hit: `src/Laravel/Console/PassportCommand.php:142`, `$this->nonces()->clear('')`. That call is itself a **no-op on both implementations** — memory `unset($this->nonces[''])` and cache `delete('teleframe.passport.nonce.')`; neither sweeps the namespace. The command's own message admits it ("the PSR-16 prefix sweep is wave-2 polish", `PassportCommand.php:144`). So `teleframe:passport flush` reports success while flushing nothing, and the documented per-nonce cancel path (`NonceRegistry.php:79-81`) has **zero production callers**. Test-only callers: `tests/Passport/NonceRegistryTest.php:90, 99, 100, 136`.
- `PendingLoginRegistry::clear(string $token)` — `src/Teleframe/Passport/MemoryPendingLoginRegistry.php:89-92`, `CachePendingLoginRegistry.php:106-112`. Grep across `src` + `tests` for `->clear(` intersected with nonce/pending: only `tests/Passport/PendingLoginRegistryTest.php:112, 333`. **Zero `src/` callers** — there is no host-cancel of a pending anonymous flow.
- `PassportConfig::nonceTtl()` and `nonceStore()` — `src/Teleframe/Passport/PassportConfig.php:85-93`. Grep: the provider reads `config->get('teleframe.passport.nonce_ttl')` directly (`PassportServiceProvider.php:148, 337`) and never through the accessor; no `src/` and no `tests/` caller of `nonceTtl()`/`nonceStore()`. The accessors are decorative — the TTL is unclamped *and* the two read paths bypass the class that was supposed to own it.

UNPROVEN / GAPS
- **Whether a real Telegram §6 claim is integrity-protected end to end.** I established that the *credentials envelope* is hash-verified (`src/Core/Passport/PassportDecryptor.php:263`) and that the claims travel in a **sibling** channel outside that envelope (`EncryptedCredentials::fromUpdate()` :184-210 reads `PassportData` / `action.values`; the blob is only `{secure_data, nonce}`, `PassportPayload.php:46-47`). The claim channel's own authenticity therefore rests entirely on the **webhook secret** — `src/Laravel/Http/Controllers/TelegramWebhookController.php:24-33` — and on `webhook_require_secret`, which defaults to true but can be turned off (`:90`). I did not establish whether a host with `webhook_require_secret=false` plus the anon path enabled can be fed a forged claim by anyone who can reach the endpoint. Not resolvable from the Passport module alone; the anonymous path's threat model turns on that host setting. Command attempted: `rg -ln "X-Telegram-Bot-Api-Secret-Token|secretToken" src` — succeeded, but only the controller-level secret check surfaced, so the claim channel has no second, module-level authenticity check.
- **No live concurrency proof.** Atomicity is established by reading the Lua script and the branch, not by executing two racing consumes. I did not run `PassportNonceBindingTest.php` (it asserts capability flags and sequential replay, not a race, so it would not have been decisive anyway).
- `graphify query` truncated at 52 of 455 nodes (~2k-token budget, 403 cut). The nodes I needed were all in the shown set; I did not re-query with a larger budget, so a cross-file caller *outside* the truncated set that uses a nonce/claim path under a name I did not grep could exist. Mitigating: the greps above were on `src` and `tests` directly, not on the graph.
- `PassportDecryptor` lives at `src/Core/Passport/`, not `src/Teleframe/Passport/` (first grep failed with ENOENT; located by `find`). No consequence, noted so the path discrepancy is not mistaken for a missing file.

SEVERITY
- MEDIUM — `nonce_ttl` unclamped, and ≤0 fails **open** on the cache path (non-expiring nonce) while failing closed on the memory path: `src/Teleframe/Passport/PassportConfig.php:85-88`, `src/Laravel/PassportServiceProvider.php:148, 337`, `vendor/laravel/framework/src/Illuminate/Cache/Repository.php:903-914`.
- MEDIUM — no tenant/account dimension in the nonce or pending-marker key; cross-process sharing of one store lets a tenant A nonce be consumed under tenant B's `account_id` at bind time: `src/Teleframe/Passport/CacheNonceRegistry.php:107-110`, `src/Laravel/PassportServiceProvider.php:168, 356`, `src/Teleframe/Passport/PassportLoginService.php:293`.
- DEAD — `teleframe:passport flush` reports success while flushing nothing; `clear('')` is a no-op on both registries, and per-nonce `clear()` has zero `src/` callers: `src/Laravel/Console/PassportCommand.php:142-144`, `src/Teleframe/Passport/CacheNonceRegistry.php:90-93`, `src/Teleframe/Passport/MemoryNonceRegistry.php:93-96`.
- DEAD — `PassportConfig::nonceTtl()` / `nonceStore()` have zero callers and are bypassed by the provider's direct `config->get()`: `src/Teleframe/Passport/PassportConfig.php:85-93` vs `src/Laravel/PassportServiceProvider.php:148, 337`.
- LOW (DoS shape, not replay) — `MemoryNonceRegistry` never GCs expired entries: `src/Teleframe/Passport/MemoryNonceRegistry.php:86-88`.
- UNPROVEN (config-dependent, outside this module) — claim-channel authenticity rests on `teleframe.webhook_secret` + `webhook_require_secret`: `src/Laravel/Http/Controllers/TelegramWebhookController.php:24-33, 90`.
- Not findings in this track: nonce single-use, session/account binding, and `SecureValueTraversal`'s non-decryption are all sound as written.
