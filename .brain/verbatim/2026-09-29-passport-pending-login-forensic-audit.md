You are a READ-ONLY forensic audit subagent. Repo: /home/me/Documents/projects/teleframe

## CHILD LEVEL: L2 (narrow operations)
You OW: producing one analysis — the Passport field-error/pending-login state machine, including FakeUserScope fake-green behavior, swallowed exceptions, empty returns, and stubs. You must NOT re-plan, must NOT widen into other tracks (status writers, consent agreement, claim replay — those are three sibling agents), must NOT propose or write fixes, must NOT edit any file.

## TRACK: field errors, pending-login state, fake-green, stubs
Method:
1. Run `timeout -k 5 60 graphify query "passport field errors pending login state machine registry invalidate" 2>&1 | head -80` from the repo root BEFORE any focused grep/read.
2. Known ledger facts to confirm and chase: `getFile` and `setPassportDataErrors` each have ZERO hits in the tree. Confirm with:
   `timeout -k 5 30 rg -n --no-heading "getFile|setPassportDataErrors|PassportFieldError|PassportFieldErrorsException" src tests | head -80`
   If they have zero hits they are DEAD (or newly-added-unwired) — report as dead, and report whether that leaves the field-error surface unreachable from any controller/route.
3. Analyze, with exact file:line:
   a) STATE MACHINE: `CachePendingLoginRegistry.php` and `MemoryPendingLoginRegistry.php` — what states exist, what transitions are legal, and whether DUPLICATE state advancement is possible (e.g. two concurrent requests for the same pending login both advancing it, or a consumed/expired pending login being advanced again).
   b) INVALIDATION: is a pending login invalidated on (i) consume, (ii) expiry, (iii) account switch, (iv) new login superseding, (v) logout? file:line each. Missing ones are findings.
   c) TTL: pending-login TTL value + file:line; is it bounded and reasonable vs the claim/nonce TTL?
   d) SWALLOWED EXCEPTIONS: `try { ... } catch (Throwable $e) {}` or catch-and-ignore / catch-and-return-null inside `src/Teleframe/Passport/**`. Find them and say what security-relevant state is lost when they fire.
   e) EMPTY RETURNS: methods that `return;` or `return null;` on a path where the caller treats null as success. Find the caller and say whether a failure is presented to the user as success.
   f) STUBS: methods with an empty body, a `TODO`, a `throw new RuntimeException('not implemented')`, or a `return true;`/`return false;` hardcoded regardless of input. List them with file:line and whether they are on a security path.
   g) FAKE-GREEN: `FakeUserScope` (search `timeout -k 5 30 rg -n --no-heading "FakeUserScope|FakeDispatcher|Fake" src/Teleframe tests | head -80`). Does the fake make a test pass that would fail against the real implementation — specifically, does it return a verified/trusted identity where the real one would fail? Name the test(s) that pass only because of the fake, file:line.
   h) Check `tests/Standalone*` and any smoke test for a module that only asserts "constructible", proving nothing about behavior.
4. Every item is either `NOT A BUG` (file:line proving it) or a finding.
5. Note that the repo rule is: every module must be plain-PHP-constructible (`bin/standalone-smoke.php`); a "constructible" assertion is not a behavior proof — say so where a test relies only on that.

## HARD CONSTRAINTS (violating any = failed work)
- READ-ONLY. No edits, no writes, no fixes, no `git add`/commit/push/checkout/stash/reset. No new files. No live network calls.
- EVERY command must be wrapped in a real timeout: `timeout -k 5 <secs> <cmd>` with <secs> sized to the real expected duration. Exit 124 is a named failure you report, not retried silently.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*` is banned there. NEVER propose a regex-based fix there.
- NEVER read or print secrets. Do not open `.env`, do not print `access_hash`, session strings, encryption keys, or bot tokens. If a line is credential-shaped, name it and give length only, never the value.
- No `composer verify`, no full test suite. At most ONE focused single-file test if truly decisive: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not use the native `task`/subagent tool; you are the delegate.

## RETURN FORMAT (return exactly this, no preamble, no praise)
STATE MACHINE
- legal states + transitions, file:line; can duplicate advancement happen? how

INVALIDATION GAPS
- missing invalidation trigger, file:line, and what it allows

TTL
- pending-login TTL value + file:line; comparison to the claim/nonce TTL if visible

SWALLOWED EXCEPTIONS
- <file>:<line> — what security state is lost when it fires

EMPTY RETURNS
- <file>:<line> — caller that treats the empty return as success

STUBS
- <file>:<line> — what it is, and whether it is on a security path

FAKE-GREEN
- <test file>:<line> — passes only because of the fake, and what real behavior it hides

DEAD
- <file>:<line> — grep result showing zero hits (include the getFile / setPassportDataErrors verdict)

CLEARED (NOT A BUG)
- <file>:<line> — why safe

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

I'll start with the graphify query and the targeted greps.

`getFile` clearly has many hits. Now checking `setPassportDataErrors` specifically, and the Passport module layout.

Now the state machine files.

Now the callers, TTL config, and the fakes.

Key signal: `PendingLoginRegistry::clear()` has no `src/` caller. Reading the provider wiring and the anonymous login service.

Now the swallowed exceptions, stubs, and the fakes.

`EloquentBindingWriter.php:78` is the key catch. Reading it plus `AuthorizationFormService`.

Now: field-error surface reachability from controllers/routes, and the fakes.

`FakeUserScope` echoes success for any non-`getDifference` method. Checking whether that reaches the passport wire path.

My `rg -rn` flag was interpreted as replace. Redoing that grep correctly and reading the standalone passport test.

STATE MACHINE
- Two registry classes, one 3-method contract: `PendingLoginRegistry` (`src/Teleframe/Passport/PendingLoginRegistry.php:54-79`).
- There are **no named states**. The marker is a bare set membership: present-with-binding vs absent. `issue()` (`MemoryPendingLoginRegistry.php:57-71`, `CachePendingLoginRegistry.php:61-75`) mints 128-bit `random_bytes` token + separate nonce, and writes fingerprint + `sha256(nonce)` in ONE indivisible write (`MemoryPendingLoginRegistry.php:64-68`, `CachePendingLoginRegistry.php:68-72`). No half-bound state is observable.
- Legal transitions: `absent → present` (issue), `present → absent` (consume, `MemoryPendingLoginRegistry.php:76` `unset` BEFORE any return; `CachePendingLoginRegistry.php:116-122` read-then-delete with the delete unconditional), `present → absent` (clear, `MemoryPendingLoginRegistry.php:89-92`, `CachePendingLoginRegistry.php:106-113`), `present → absent` by store TTL.
- `consume()` returning a `PendingLoginBinding` is a terminal one-shot; the only reads of `sf`/`nd` are `PassportAnonymousLoginService.php:265` (one-time consume), `:279` (session-fingerprint compare), `:307` (nonce-digest compare). All three are non-optional.
- **Duplicate advancement of a CONSUMED/EXPIRED marker is impossible.** Both impls delete before returning, so a replayed callback hits `$entry === null` (`MemoryPendingLoginRegistry.php:78-80`) or `! is_array($value)` (`CachePendingLoginRegistry.php:92-94`) → `null` → hard throw at `PassportAnonymousLoginService.php:266-270`. `tests/Passport/PendingLoginRegistryTest.php:180` (`test_a_consumed_marker_stays_consumed`) and `:91` (expiry) cover this.
- **Duplicate advancement of a CONSUMED marker under concurrency IS possible on a non-atomic store.** `CachePendingLoginRegistry.php:83-90` falls back to read-then-delete when `$store` is not `AtomicCacheStore`; two overlapping callbacks can both observe the binding. This is a **declared, defaulted-in** weakness: `PassportConfig.php:416` ships `require_atomic_nonce => false` and `PassportConfig.php:404` ships `nonce_store => ''`, so a default host gets `MemoryPendingLoginRegistry` (`PassportServiceProvider.php:340-342`) whose `isAtomic()` returns `true` at `MemoryPendingLoginRegistry.php:54` — TRUE from lack of concurrency, not from an indivisible op, and honestly caveated at `MemoryPendingLoginRegistry.php:16-25`. The default is not merely non-atomic, it is per-process, so on a real multi-worker host a marker issued by worker A is invisible to worker B and the callback fails at `PassportAnonymousLoginService.php:266` with "unknown, already spent or expired".
- Also: `issue()` is unbounded per session. There is no per-session count, so a caller can mint unlimited markers in a session; only the per-token one-shot bounds it.

INVALIDATION GAPS
- (i) **On consume — PRESENT.** `MemoryPendingLoginRegistry.php:76`, `CachePendingLoginRegistry.php:119`; non-atomic path covered at `CachePendingLoginRegistry.php:116-122` (delete runs before any return, so an expired/unknown token is never revived).
- (ii) **On expiry — PRESENT.** `MemoryPendingLoginRegistry.php:82-84` (`>=` boundary); `CachePendingLoginRegistry.php:68-72` passes `$this->ttl` to the store.
- (iii) **On account switch — MISSING.** Nothing in `src/` calls the pending registry's `clear()`. The only `clear()`-on-a-marker call sites in the whole tree are tests: `tests/Passport/PendingLoginRegistryTest.php:112`. (`src/Laravel/Console/PassportCommand.php:142` is `$this->nonces()->clear('')` — the **nonce** registry, a different type.) Allows: a marker issued to session S stays live for its whole 900 s TTL after S's account changes, so a callback that arrives after an account switch can still complete and mint a **new** session, not replace the switched-to one.
- (iv) **On new login superseding — MISSING.** `PassportController::loginStart` (`src/Laravel/Http/Controllers/Dashboard/PassportController.php:361-421`) calls `$passport->start($sessionFingerprint)` → `PassportAnonymousLoginService.php:202` → `issue()` unconditionally. There is no lookup of any prior marker for that session (the marker is keyed by random token, not by session, so a per-session supersede is not even representable) and no `clear()`. Allows: N concurrent starts from one browser leave N independently-consumable markers alive for 900 s; the last one to be presented wins, the others remain spendable.
- (v) **On logout — MISSING**, same evidence: zero `src/` callers of `PendingLoginRegistry::clear()`.

TTL
- Pending-login TTL is **not its own key** — it reuses the nonce TTL. `PassportServiceProvider.php:337` reads `teleframe.passport.nonce_ttl` and passes it as the `$ttl` of `MemoryPendingLoginRegistry` (`:341`) / `CachePendingLoginRegistry` (`:355`).
- Value: `nonce_ttl => 900` (`PassportConfig.php:403`, 15 min), also the default at `PassportServiceProvider.php:337`. `MemoryPendingLoginRegistry` constructor default is independently `900` (`MemoryPendingLoginRegistry.php:46`).
- Bounded, yes. Reasonable vs the claim/nonce TTL: **identical** — same key, same value, so the marker can never outlive or underlive the nonce it is bound to. Surfaced to the browser as `expires_in` at `PassportController.php:404`.
- Gap: nothing validates `nonce_ttl` is positive or sane. `PassportConfig.php:85-88` casts with no clamp, so `nonce_ttl => 0` yields a marker that is dead on arrival and `nonce_ttl => -1` a marker that never expires in the memory impl (`MemoryPendingLoginRegistry.php:82` `>=` against a past instant is always true → always refused, so negative fails closed there) — but a negative passed to a PSR-16 store is store-dependent.

SWALLOWED EXCEPTIONS
- `src/Teleframe/Passport/EloquentBindingWriter.php:76-80` — `catch (\Throwable)` around `$this->provenance(...)`, empty body, no log. Lost state: the **provenance stamp** on the identity binding row (when the passport login happened, which verified field TYPES). The delegate is `Bindings::recordPassportLogin` (`EloquentBindingWriter.php:54-56`). The swallow is deliberate and documented at `EloquentBindingWriter.php:64-73` (login already succeeded, must not become a logout, must not log a type list). Security-relevant loss is narrow: it degrades the **audit trail**, not the authentication decision — `bind()` at `:59-62` is NOT wrapped and its `\TypeError` is deliberately loud (`:41-46`). The genuinely unverifiable part: with the swallow, a *total* provenance-table failure is indistinguishable from success, and nothing anywhere counts or surfaces it.
- All other catches in `src/Teleframe/Passport/**` re-throw: `PassportAnonymousLoginService.php:233-239`, `PassportLoginService.php:85-91`, `PassportWireLogin.php:90-96`, `UserScopePassportWire.php:61-78` (re-throws unwrapped on purpose, `:76-77`), `PasswordConfirmer.php:81-83`, `PassportWireLogin.php:148-151` / `:178-181` (narrow `PassportRefusal::passwordRequired` discrimination, re-throw otherwise). **No empty catch anywhere else.**

EMPTY RETURNS
- `src/Teleframe/Passport/CachePendingLoginRegistry.php:108-110` — `clear('')` returns early. Safe: an empty handle is never a marker (`CachePendingLoginRegistry.php:79-81` treats it as refusal), so there is nothing to forget. NOT A BUG.
- `src/Teleframe/Passport/CachePendingLoginRegistry.php:92-94` and `:99-101` — `consume()` returns `null` on non-array or malformed entry. **The caller does NOT treat null as success**: `PassportAnonymousLoginService.php:266-270` throws `PassportLoginException`. NOT A BUG.
- `src/Teleframe/Passport/MemoryPendingLoginRegistry.php:79` and `:83` — same shape, same non-null-treating caller. NOT A BUG.
- `src/Teleframe/Passport/EncryptedCredentials::fromUpdate()` returning null is handled at `PassportAnonymousLoginService.php:288-292` with a throw. NOT A BUG.
- `src/Teleframe/Passport/UserScopePassportWire.php:53-56` — null scope throws loudly rather than returning an empty answer; the class docblock at `:19-21` names this as the exact failure the cycle exists to kill. NOT A BUG.
- **No caller anywhere in `src/` treats a `PassportLoginRegistry` empty return as success.** The `PassportFieldErrorsException`/`PassportLoginException` hierarchy (`PassportLoginException.php:28`) means every refusal is a throw, and the only `catch`es are re-throw or log-then-rethrow.

STUBS
- `src/Teleframe/Passport/MemoryPendingLoginRegistry.php:52-55` — `isAtomic()` hardcoded `return true` regardless of input. On a security path, but honest: consume at `:73-87` is a local array read + `unset` with no syscall and no yield point, so the claim is derivable, not assumed, and it is caveated at `:16-25` including the "a rewrite that adds I/O would silently lose this" warning. `MemoryNonceRegistry.php:62-63` is the same shape. Not a defect; the array staying the only state is the mitigation.
- `src/Teleframe/Passport/PendingLoginRegistry.php:77-78` — `clear()` is declared and implemented but has **zero production callers** (test-only). The stub-shaped half of this: an invalidation hook that no invalidation trigger uses. See INVALIDATION GAPS.
- `src/Core/Passport/PassportDecryptor.php:181` — docblock "NOT IMPLEMENTED AROUND THIS: the `getFile` download, the `SecureFile`…". This is the **KYC document surface**, and it is absent, not stubbed: no method body claims to do it.
- `src/Teleframe/Passport/SecureValueTraversal.php:34-43` — "It does NOT decrypt anything"; the traversal REACHES and COUNTS `front_side`/`reverse_side`/`selfie`/`translation`/`files` (`branchesVisited()`, `secureDataCount()`, `fileCount()`) but never downloads or decrypts. On a security path in the sense that a host reading "end-to-end KYC" would be misled — but it is self-declared, not disguised.
- `src/Teleframe/Passport/AuthorizationFormService.php:129-130` — `return true` is NOT hardcoded: both preconditions already threw (`field errors` at `:107-112`, `constructor !== boolTrue` at `:115-120`, with the comment "a silent false would claim values were shared"). NOT A BUG.
- No `TODO`, `FIXME`, `XXX`, `HACK`, or `throw new RuntimeException('not implemented')` anywhere in `src/Teleframe/Passport/**` or `src/Core/Passport/**` (grep returned only the three docblock mentions above).

FAKE-GREEN
- **`FakeUserScope` does NOT return a verified or trusted identity, and does not touch the passport security path.** Two distinct classes share the name:
  - `tests/Support/FakeUserScope.php:21-64` — extends the real `UserAccountScope`, overrides `call()` to answer only `updates.getDifference` from a script (`:50-63`), and **fails loudly** on an exhausted script (`:63`) rather than hanging. Used by AccountWorker/poller tests, not by any passport test. Its one risky line is `:46-48` — any non-`getDifference` method returns a canned `['_' => 'rpc_result', ...]` echoing the params, i.e. a fabricated success. No passport test uses this class: `tests/Passport/UserScopePassportWireTest.php` uses its own private anonymous `recordingScope()` (`:115` names it "the FakeUserScope pattern" but the class is declared inline, and it is script-driven and refuses unscripted methods at `:75-92`).
  - `tests/Notify/FakeUserScope.php` — a plain recording double for the Notify transport translation, with `failWith()`/`replyWith()`; not referenced by any passport test.
- The passport chain's real trust decision is made by `SessionFingerprint::matches()` (`PassportAnonymousLoginService.php:279`, `:307`) and `PassportVerifiedClaims`, neither of which any fake in the tree substitutes. `PassportAnonymousLoginServiceTest.php` drives the chain with `MemoryBindingWriter` / `MemoryPendingLoginRegistry` (real production classes, not fakes) plus an injected key loader closure.
- **Real fake-green in this track is the `Memory*` pair, not a "Fake":** every passport test uses `MemoryPendingLoginRegistry` and `MemoryNonceRegistry`, both of which report `isAtomic() === true` from absence of concurrency. A test asserting "consume is one-time" proves the array path only. The cache path's non-atomic window (`CachePendingLoginRegistry.php:83-90`) is only asserted as a *reported flag* — `tests/Passport/PendingLoginRegistryTest.php:170` (`test_the_cache_registry_reports_a_non_atomic_store_honestly`) — never as behaviour under concurrency. So no test proves the overlapping-callback case, and the module is honest about it, but the guarantee is unproven either way.
- `tests/Standalone/PlainPhpLoadTest.php:646` builds a `CachePendingLoginRegistry` over `NoopCache` (`:685-707`), which does NOT implement `AtomicCacheStore` and does plain get/delete — so this "standalone proof" exercises the **non-atomic** path while the module's shipped Redis path is atomic. Construct-only for the Cache registry; the `MemoryPendingLoginRegistry` block at `:655-668` asserts only that a `PassportConfig([])`-with-capabilities-off service throws `PassportLoginException` — a capability-gate refusal, not a login.

DEAD
- **`getFile` — ledger fact REFUTED, NOT dead.** 0 hits in `src/Teleframe/Passport/**` as a *passport document download* is correct, but `getFile` is heavily live elsewhere: `src/Bot/Services/BotClient.php:440-442` (Bot API `getFile`), `src/Teleframe/Store/TelegramStoreChannel.php:376`, `:670`, `:726-727`, `:1022` (upload.getFile download loop), `src/Teleframe/Backup/TelegramVault.php:920`, and the TL constructor at `src/Core/MTProto/TL/TLRegistry.php:136`. The dead part is only the passport-document variant.
- **`setPassportDataErrors` — CONFIRMED ZERO code hits; documented as absent, not unwired.** Hits are schema/doc only: `src/Schema/schema/methods-botapi.json:7387` (generated catalog) and `src/Schema/schema/sources/botapi-spec.json:9625-9626` (upstream spec). No PHP implementation, no test. Three docs say so explicitly and correctly: `docs/usage/passport.md:43-47` ("There is no `setPassportDataErrors` (Bot API) call and no `users.setSecureValueErrors` (MTProto) call"), `docs/reference/telegram-passport-official.md:370`, and `docs/verbatim-goals.md:2244`. NOT a silent dead-code finding — it is a self-declared unimplemented feature.
- **The field-error surface is UNREACHABLE from any shipped route, controller, or console command.** `AuthorizationFormService` is bound at `src/Laravel/PassportServiceProvider.php:280` (`PassportSupport::FORM_KEY`, declared at `src/Teleframe/Passport/PassportSupport.php:80`) and constructed nowhere else. Grep for `FORM_KEY` / `AuthorizationFormService` across `src/` returns only the provider binding, the class itself, and its own unit test. `PassportController` (`src/Laravel/Http/Controllers/Dashboard/PassportController.php:131,149,222,361,437`) never resolves it. So `getAuthorizationForm`/`acceptAuthorization` — the ONLY producer of `PassportFieldErrorsException` in a real call (`AuthorizationFormService.php:106-112`) — has no shipped caller. The exception type is exercised by tests only (`tests/Passport/AuthorizationFormServiceTest.php:103`, `:157`). A host must resolve `FORM_KEY` from the container itself.
- `PassportFieldErrorsException` is thrown in `src/` at exactly two places (`PassportAuthorizationForm.php:120`, `AuthorizationFormService.php:108`) and **caught nowhere in `src/`** — no controller, command, or listener narrows on it, so in a real host the per-field errors reach the client as an uncaught `PassportLoginException` subclass. `PassportController::refused()` (`:803`) takes a plain string, so a host cannot surface the typed field list from the shipped controller without its own catch.

CLEARED (NOT A BUG)
- `CachePendingLoginRegistry.php:116-122` — read-then-delete with the delete unconditional and before any return, so an expired or unknown token can never be revived by a later read. Explicitly designed and documented (`:28-32`).
- `MemoryPendingLoginRegistry.php:76` — `unset` before the null/expired checks, so a spent marker is gone regardless of outcome. Matches the "wrong browser cannot probe a token and leave it alive" property at `PendingLoginRegistry.php:33-35`.
- `MemoryPendingLoginRegistry.php:82` — `>=` at the expiry boundary: a marker at exactly `expiresAt` is refused, fails closed.
- `CachePendingLoginRegistry.php:79-81` and `:99-101` — empty handle and malformed entry are both refusals, never partial answers.
- `PassportAnonymousLoginService.php:195-200` — a blank session fingerprint is refused at `start()`, closing the "blank defeats the binding while looking exactly like a bound marker" hole.
- `PassportAnonymousLoginService.php:265-311` — consume (`:265`), session-fingerprint compare (`:279`), credentials presence (`:288`), nonce-digest compare (`:307`): four non-optional gates in order, all throwing. The parameters are server-derived digests, not request-body-choosable.
- `PassportAnonymousLoginService.php:320-325` — a live session is never replaced by a claim; the argument is a non-nullable `int $authenticatedUserId = 0` (`:227`), so the refusal cannot be skipped by omission. Same class of defence as the removed `?int $sessionUserId = null`.
- `PassportAnonymousLoginService.php:343-352` — `unknown_user=create` is reported as a configuration error and refused, so a host can never believe it is provisioning.
- `PassportAnonymousLoginService.php:360-364` — non-positive sender telegram id refused, `sender_chat` refused.
- `EloquentBindingWriter.php:41-46` — the `\TypeError` on a non-Model user is a deliberate loud throw, not a swallowed failure; `bind()` at `:59-62` is unwrapped.
- `UserScopePassportWire.php:52-56` — null scope throws instead of no-op'ing; `:77` re-throws unwrapped so `PASSWORD_REQUIRED` stays classifiable for the 2FA route.
- `AuthorizationFormService.php:107-120` — per-field errors surface before the bool check, and a non-`boolTrue` constructor is refused rather than silently false.
- `PassportServiceProvider.php:359-361` — `require_atomic_nonce` is honoured with a loud `NonAtomicNonceStoreException`, no quiet downgrade.
- `tests/Passport/PendingLoginRegistryTest.php:150` — the cache registry is asserted to store digests and never a plaintext nonce or session.
- `tests/Standalone/PlainPhpLoadTest.php:617-624` — this one is a real behavioural assertion, not a constructibility check: fingerprint inequality per session and `matches()` true/false both ways.
- **Constructibility-only assertions, flagged as such per the repo rule:** `bin/standalone-smoke.php:75-104` imports 30 Passport classes to prove plain-PHP loadability. That proves no container/facade/config call at construction and NOTHING about behaviour. `tests/Standalone/PlainPhpLoadTest.php:646-668` adds a Cache registry construct + an anonymous service that throws on a disabled capability gate. Neither is a security proof. The `NoopCache` used at `:646` also silently exercises the non-atomic branch.

UNPROVEN / GAPS
- Could not establish whether the **overlapping-callback** double-advance is exploitable in a real host: it needs two genuinely concurrent requests on a non-atomic PSR-16 store, and no test drives concurrency at all (`PendingLoginRegistryTest` has no concurrency case). There is no oracle I could run for this within the read-only budget.
- Could not establish whether a **default Laravel host** actually multi-workers. If it runs a single worker or `php artisan serve`, the `MemoryPendingLoginRegistry` default (`PassportServiceProvider.php:340-342`) works; under FPM/Octane/queue workers the callback will essentially always fail at `PassportAnonymousLoginService.php:266`. The repo has no gate asserting the binding is correct for the deployment shape. `timeout -k 5 20 rg -n --no-heading -A30 "'passport' =>" src/Laravel/config/teleframe.php` returned **zero lines** — there is NO `passport` key published in `src/Laravel/config/teleframe.php` at all, so the config file does not document `nonce_store`/`nonce_ttl`/`require_atomic_nonce` for a host at all (they come from `PassportConfig.php:401-418` defaults). I could not fully confirm whether `PassportConfigConfigParityTest.php` treats that as expected; I did not read it, being outside this track.
- **My own tool error, corrected:** I first ran `rg -rn "setPassportDataErrors"` — in ripgrep `-r` is *replace*, so it silently substituted `n` and corrupted two output blocks (they rendered as `setn`). The re-run without `-r` gave the true result reported above (zero code hits; schema + docs only). No other result in this report came from an `-r` invocation. No timeouts exited 124.
- Did not read `PassportVerifiedClaims.php`, `SecureValueTraversal.php` beyond its docblock, or `SenderUserId.php` in depth — those belong to the claim-replay and status-writer sibling tracks, and widening into them is the level-drift this L2 contract forbids.

SEVERITY
- **MEDIUM** — `src/Laravel/PassportServiceProvider.php:340-342` + `:337`: `nonce_store` defaults to `''` and `require_atomic_nonce` to `false` (`PassportConfig.php:404`, `:416`), so a default multi-worker Laravel host binds the per-process `MemoryPendingLoginRegistry` and every callback fails closed at `PassportAnonymousLoginService.php:266`; the module is honest (`MemoryPendingLoginRegistry.php:22-25`) but the default is a footgun, and no `passport` key exists in `src/Laravel/config/teleframe.php` to warn a host.
- **MEDIUM** — `src/Laravel/Http/Controllers/Dashboard/PassportController.php:361-421` / `src/Teleframe/Passport/PassportAnonymousLoginService.php:202`: no supersede. A new `loginStart` from the same browser leaves every prior marker independently consumable for 900 s, and `PendingLoginRegistry::clear()` (`PendingLoginRegistry.php:78`) has zero `src/` callers, so there is no invalidation on account switch or logout either.
- **MEDIUM** — `src/Laravel/PassportServiceProvider.php:280` (the only construction of `AuthorizationFormService`) and `src/Teleframe/Passport/PassportSupport.php:80`: the entire field-error surface — the sole real producer of `PassportFieldErrorsException` at `AuthorizationFormService.php:108` — is bound in the container but never reached by any controller, route, or console command, and the exception is caught nowhere in `src/`. Tests-only.
- **MEDIUM** — `src/Core/Passport/PassportDecryptor.php:181` and `src/Teleframe/Passport/SecureValueTraversal.php:34-43` with `setPassportDataErrors` (0 code hits; `docs/usage/passport.md:43-47`): the KYC document surface and the error-re-request path do not exist. Self-declared, so not deceptive — but a host reading "end-to-end KYC" gets counting, not documents.
- **LOW** — `src/Teleframe/Passport/EloquentBindingWriter.php:76-80`: total provenance-failure is indistinguishable from success, silently and without a log line. Audit-trail degradation only; the authentication decision at `:59-62` is unaffected.
- **LOW** — `src/Teleframe/Passport/CachePendingLoginRegistry.php:83-90` with `src/Teleframe/Passport/PassportConfig.php:416`: on a non-atomic store two overlapping callbacks can both observe one binding. Declared by `isAtomic()`, surfaced by `require_atomic_nonce`, and never exercised by a test.
- **LOW** — `src/Teleframe/Passport/PassportConfig.php:85-88`: `nonce_ttl` is cast with no positivity or sanity clamp, and the pending-login registry reuses this one key (no independent `pending_ttl`).
- **DEAD** — `setPassportDataErrors` (`0` code hits; only `src/Schema/schema/methods-botapi.json:7387` and `src/Schema/schema/sources/botapi-spec.json:9625`): not implemented, and documented as such. Ledger's "newly-added-unwired" reading is refuted; the ledger's "zero hits in `src/Teleframe/Passport/`" is confirmed.
- **DEAD** — `PendingLoginRegistry::clear()` (`src/Teleframe/Passport/PendingLoginRegistry.php:78`): implemented, documented, unit-tested at `tests/Passport/PendingLoginRegistryTest.php:107-112`, and called from nowhere in `src/`.
- **DEAD** — the passport-document `getFile`: absent from `src/Teleframe/Passport/**` and `src/Core/Passport/**`. The ledger's blanket "`getFile` has zero hits" is **refuted** — it is live at `src/Bot/Services/BotClient.php:440`, `src/Teleframe/Store/TelegramStoreChannel.php:670`, and `src/Teleframe/Backup/TelegramVault.php:920`.
- **NOT A BUG** — `src/Teleframe/Passport/MemoryPendingLoginRegistry.php:52-55`: hardcoded `isAtomic() === true`, derivable from a no-I/O consume, and caveated in-class.
- **NOT A BUG** — `tests/Support/FakeUserScope.php` and `tests/Notify/FakeUserScope.php`: no verified/trusted identity is fabricated; the Support one's echo-success line `:46-48` is unreachable from any passport test (`tests/Passport/UserScopePassportWireTest.php:115` uses its own inline `recordingScope()`).
