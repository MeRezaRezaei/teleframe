# FIX — F1-1 / F1-2 / F1-3, the V1.1 logger half

**Lane:** `f1-logger-wiring` · **Scope:** `.brain/evidence/2026-10-15-v1-1-audit.md` §2
**Input:** `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-36`
**Claim under repair:** the headline is *"it's more like logger **system**"* — and the logger
half was unreachable, the rate guard shipped in the posture the same clause argues against, and
the premium rows were inert.
**Verdict: ALL THREE FIXED. 5 files, +488/−62. Nothing committed.**

---

## 0. PATH CORRECTION (recorded, not worked around)

The brief said "the published config default(s) in `src/Laravel/config/teleframe.php`". The
notify config is **not** in that file — it is `src/Laravel/config/notify.php`, merged under
`teleframe.notify` by `NotifyServiceProvider::register()`
(`src/Laravel/NotifyServiceProvider.php:158` `mergeConfigFrom(__DIR__.'/config/notify.php', …)`).
Measured: `grep -n "notify" src/Laravel/config/teleframe.php` → **no hits**. So the shipped
defaults I changed are in `src/Laravel/config/notify.php`, which is the file the brief meant.
`teleframe.php` was **not** touched.

---

## 1. F1-1 — THE LOGGER HALF IS NOW REACHABLE (MED-HIGH)

### 1.1 The defect, pasted before the fix

```
$ timeout -k 5 30 grep -rn "Psr3NotifyBridge\|NotificationLogger" src/ ; echo "EXIT=$?"
src/Teleframe/Notify/NotificationLogger.php:17: * adapter (Psr3NotifyBridge) stays wave-2 per design §9; this class is
src/Teleframe/Notify/NotificationLogger.php:21:final class NotificationLogger
src/Teleframe/Notify/Psr3NotifyBridge.php:12: * Psr3NotifyBridge (design §2/§7, spec §7 G2 — a wave-2 non-goal for
src/Teleframe/Notify/Psr3NotifyBridge.php:41: * wires `new Psr3NotifyBridge($service)` and lets the sync queue run the
src/Teleframe/Notify/Psr3NotifyBridge.php:47:final class Psr3NotifyBridge implements LoggerInterface
EXIT=0
```

**Five hits, all inside the two classes' own files.** Not one construction site. The bridge's own
docblock (`:41`) told hosts *"Inside Laravel the real service resolves from
FacadeSupport::SERVICE_KEY"* — which resolves a `NotifyService`, not a logger. A stock install
could not point a log channel at this package without hand-writing the bridge.

### 1.2 The fix — a provider binding, following the existing provider conventions

No new public API was invented. Both seams are container bindings in `NotifyServiceProvider`,
the same mechanism, the same `teleclient.*` naming and the same lazy-sink discipline the provider
already used for `ExceptionReporter`, `PremiumProbe` and the queue/transport seams.

| What | Where |
|---|---|
| New seam keys | `src/Teleframe/Notify/FacadeSupport.php:56` `PSR3_KEY = 'teleclient.notify.psr3'`, `:70` `LEVEL_LOGGER_KEY = 'teleclient.notify.level_logger'` |
| `registerLoggers()` | `src/Laravel/NotifyServiceProvider.php:398` (called from `register()` at `:166`) |
| Bridge binding | `:401` singleton on `Psr3NotifyBridge::class`, `:410` aliased to `FacadeSupport::PSR3_KEY` |
| Level-logger binding | `:412` singleton on `NotificationLogger::class`, `:418` aliased to `FacadeSupport::LEVEL_LOGGER_KEY` |
| Shared topic registry | `topicRegistry()` `:368` — extracted so `NotificationLogger` and `NotifyService` route to the **same** rows |

Three decisions that are load-bearing, not decoration:

1. **The sinks resolve the service per CALL, not per resolve.** Binding a logger must never build
   the notify service — and therefore never resolve the queue, the sender or a transport — for a
   host that is only checking whether the seam exists.
2. **NOT bound as `Psr\Log\LoggerInterface`.** Notify logs its own internal warnings through
   `LoggerInterface`; a bridge bound there would feed notify's diagnostics back into a notify
   send, forever. The cycle is closed at the provider instead —
   `hostLogger()` `:427` returns `null` when the host's logger *is* this package's bridge.
3. **Fixed `teleclient.*` keys + FQCN aliases**, so a host reaches it either way
   (`app(FacadeSupport::PSR3_KEY)` or `app(Psr3NotifyBridge::class)`), and rebinding works.

Documented where an operator actually looks: `src/Laravel/config/notify.php:29-47` (a comment
block — deliberately **no new config key**, see §4).

### 1.3 The defect, pasted after the fix — construction sites exist

```
$ timeout -k 5 30 grep -rn "Psr3NotifyBridge\|NotificationLogger" src/ \
    | grep -v "^src/Teleframe/Notify/Psr3NotifyBridge.php\|^src/Teleframe/Notify/NotificationLogger.php"
src/Laravel/NotifyServiceProvider.php:27:use ...\NotificationLogger;
src/Laravel/NotifyServiceProvider.php:34:use ...\Psr3NotifyBridge;
src/Laravel/NotifyServiceProvider.php:355:     * Extracted so NotificationLogger and NotifyService resolve the SAME
src/Laravel/NotifyServiceProvider.php:383:     * THE LOGGER HALF (F1-1). `Psr3NotifyBridge` and `NotificationLogger`
src/Laravel/NotifyServiceProvider.php:385:     * "Psr3NotifyBridge\|NotificationLogger" src/` returned only their own
src/Laravel/NotifyServiceProvider.php:401:        $this->app->singleton(Psr3NotifyBridge::class, static fn ($app): Psr3NotifyBridge => new Psr3NotifyBridge(
src/Laravel/NotifyServiceProvider.php:410:        $this->app->alias(Psr3NotifyBridge::class, FacadeSupport::PSR3_KEY);
src/Laravel/NotifyServiceProvider.php:412:        $this->app->singleton(NotificationLogger::class, static fn ($app): NotificationLogger => new NotificationLogger(
src/Laravel/NotifyServiceProvider.php:418:        $this->app->alias(NotificationLogger::class, FacadeSupport::LEVEL_LOGGER_KEY);
src/Laravel/NotifyServiceProvider.php:435:        return $logger instanceof Psr3NotifyBridge ? null : $logger;
src/Laravel/config/notify.php:34-45: (config comment block: the two seams + a logging.channels example)
src/Teleframe/Notify/FacadeSupport.php:47,60,65,71: (the seam contract + @see)
```

**Two real construction sites: `NotifyServiceProvider.php:401` and `:412`.**

---

## 2. F1-2 — THE RATE GUARD NO LONGER THROWS BY DEFAULT (MED)

`src/Laravel/config/notify.php:169`

```php
'enforce' => (bool) env('TELEFRAME_NOTIFY_BUDGET_ENFORCE', false),   // was: true
```

and the provider's own fallback moved with it, so a missing key means the same thing as a shipped
`false` — `NotifyServiceProvider.php:346` `?? false` (was `?? true`).

**The guard is untouched.** `CapabilityCheck::checkRate` still runs on every send against the same
rows, counters still live in the host's PSR-16 store, and an over-budget send is still LOUD — at
`warning` through the injected logger rather than as a `NotifyException`
(`NotifyService.php:684` `applyRateVerdict()`). Enforcement is the one-key opt-in
(`TELEFRAME_NOTIFY_BUDGET_ENFORCE=1`).

**The `per_chat_rate` base row was NOT changed.** `CapabilityTable.php:120` still reads 1 msg/s
because that is Telegram's real per-chat bot limit. Raising it to hide the throw would have been
editing a fact to make a symptom disappear; relaxing *enforcement* is the posture the verbatim
(`:10-11` — "no one uses telegram for high rate of notifications") actually asks for.

**Honest limit, stated because it is a real asymmetry:** the `NotifyService` **constructor**
default stays `enforceBudgets: true` (`NotifyService.php:97`). A hand-constructed service is a
deliberate choice, so it gets the strict posture; the *shipped config key* is what a stock install
gets, and that is now advisory. `tests/Notify/RateLimitedSendTest.php:268` constructs without the
argument and asserts enforcement — flipping the ctor default would have meant editing an
assertion to match my own change, which is the thing a gate must never be used for.

---

## 3. F1-3 — THE PREMIUM CHECK IS NO LONGER INERT (LOW-MED)

The audit measured two independent off-switches: `premium_probe.user_id` = 0 **and** the
`PREMIUM_TRANSPORT_KEY` seam unbound. Both had to be cleared before the probe was built
(`NotifyServiceProvider.php:308`, old: `$premiumUserId > 0 && $app->bound(self::PREMIUM_TRANSPORT_KEY)`).
On a stock user-scope install neither existed, so the ×4.5 multiplier rows could not fire.

**Off-switch 2 removed.** The probe now dials through the account scope the notify transport
*already* resolves — `UserAccountScope` already exposes `call(string, array): array`, the exact
`PremiumProbe` `$call` shape. A host-bound `PREMIUM_TRANSPORT_KEY` still wins verbatim
(`premiumDialer()` `:441`).

**Off-switch 1 removed.** With `premium_probe.user_id` unset, the account's own id is read from
the resolved scope's `SessionData::$userId` (`UserAccountScope::getSession()`,
`src/Core/MTProto/SessionData.php:20`) — the value `users.getFullUser` needs and the one an
operator would otherwise have to look up and hardcode.

| What | Where |
|---|---|
| Lazy id derivation | `NotifyService::resolvedPremiumUserId()` `src/Teleframe/Notify/NotifyService.php:172` |
| New ctor seam | `?\Closure $premiumUserIdResolver = null` appended at `:135` (appended, so every existing named-arg construction is valid) |
| `premiumStatus()` no longer requires a non-null id | `NotifyService.php:139` |
| Provider: derived id | `accountUserIdResolver()` `NotifyServiceProvider.php:498` |
| Provider: scope-backed dialer | `premiumDialer()` `:441`, wired at `:488` |

**One scope, not two.** `TeleframeClient::user()` (`src/Laravel/Services/TeleframeClient.php:120`)
builds a *new* scope per call, so the probe and the transport would each have resolved their own —
two accounts' worth of state and a second dial for an account already live. `accountScope()`
(`:512`) memoizes ONE `LazyUserScope` holder that `registerTransport()` (`:568`) and the premium
path both read. Still resolved at resolve-time only, never at register.

**Why the resolver can never break a send:** it is wrapped in `try/catch` and answers `null` on
every failure — unresolvable scope, a scope with no `getSession()`, a session with no id. `null`
means the static `teleframe.notify.premium` flag governs, exactly as before.

**Honest limit:** a **bot**-transport install still has no probe — `users.getFullUser` is MTProto
and a bot token cannot call it. That is the transport's real ceiling, not an inert setting, and
`src/Laravel/config/notify.php:96-98` now says so instead of implying the probe is merely
unconfigured.

---

## 4. CONFIG KEYS: NONE ADDED, DELIBERATELY

`tests/Config/DeclaredKeyCoverageTest.php` requires every key declared in a published config to be
classified in `tests/Config/ConfigKeyRegistry.php`. This lane changed **defaults and prose only**
— no new key — so no registry edit was needed and none was made. The logger seam is documented as
a comment block (`config/notify.php:29-47`), not as a key, because it is not a setting: it is
bound on every install and needs no opt-in.

---

## 5. GATES RUN — all pasted, none taken on trust

### 5.1 phpstan, the mandated gate

```
$ timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Notify
Note: Using configuration file /home/codeh/Documents/projects/teleframe/phpstan.neon.dist.
 [OK] No errors
EXIT=0
```

```
$ timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel/NotifyServiceProvider.php
Note: Using configuration file /home/codeh/Documents/projects/teleframe/phpstan.neon.dist.
 [OK] No errors
EXIT=0
```

The provider is analysed too because it is where all three fixes land; it is the file most likely
to break from these edits.

### 5.2 PHPUnit — targeted only. `ls tests/ | grep -i notify` → `Notify`; nearest = `tests/Notify/NotifyServiceProviderTest.php`

```
$ timeout -k 5 180 vendor/bin/phpunit tests/Notify/NotifyServiceProviderTest.php \
    tests/Notify/Psr3BridgeTest.php tests/Notify/NotifyPremiumProbeWiringTest.php \
    tests/Notify/NotifyCapabilityGuardrailTest.php tests/Notify/RateLimitedSendTest.php \
    tests/Notify/UserScopeTransportReachabilityTest.php tests/Config/DeclaredKeyCoverageTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33
Configuration: /home/codeh/Documents/projects/teleframe/phpunit.xml.dist

.......................................................           55 / 55 (100%)

Time: 00:00.190, Memory: 57.00 MB

OK (55 tests, 196 assertions)
EXIT=0
```

Seven files, chosen as the nearest neighbours of what changed: the provider (F1-1/F1-2), the
bridge's own unit test, the premium wiring, the capability/rate guardrails, the user-scope
transport whose scope I made shared, and the declared-key coverage test guarding the config file I
edited. **`tests/Notify/` as a whole and the full suite were NOT run** — AGENTS.md forbids it on
this host.

### 5.3 Two new regression tests, in the nearest file

`tests/Notify/NotifyServiceProviderTest.php` (+86 lines):

- `test_the_logger_half_is_bound_and_a_psr3_call_reaches_a_telegram_send()` — both seams resolve
  from the `teleclient.notify.*` key **and** the FQCN, the bridge is *not* the host's
  `LoggerInterface`, and an ordinary `$bridge->warning()` really lands as a `sendMessage` on
  `app.warning` thread 4. It is not decoration.
- `test_the_rate_guard_is_advisory_by_default_and_enforcement_is_the_opt_in()` — asserts the
  shipped posture is advisory, that two same-second sends BOTH go out, and that the one-key opt-in
  flips it back to a loud `NotifyException`.

### 5.4 FALSIFICATION — a gate never observed failing is not a gate

**F1-2 gate, observed RED.** `TELEFRAME_NOTIFY_BUDGET_ENFORCE` default reverted to `true`:

```
....F                                                               5 / 5 (100%)

1) ...NotifyServiceProviderTest::test_the_rate_guard_is_advisory_by_default_and_enforcement_is_the_opt_in
the shipped posture must not throw on ordinary use
Failed asserting that true is false.
/home/codeh/Documents/projects/teleframe/tests/Notify/NotifyServiceProviderTest.php:159

FAILURES! Tests: 5, Assertions: 28, Failures: 1.
EXIT=1
```

Restored → `OK (5 tests, 34 assertions)` EXIT=0.

**F1-1 gate, observed RED.** `registerLoggers($config)` commented out of `register()`:

```
Caused by
ReflectionException: Class "teleclient.notify.psr3" does not exist
/home/codeh/Documents/projects/teleframe/tests/Notify/NotifyServiceProviderTest.php:118
ERRORS! Tests: 5, Assertions: 23, Errors: 1.
EXIT=2
```

Restored → `OK (5 tests, 34 assertions)` EXIT=0.

Both reds were produced by breaking the source, not by weakening an assertion. One process note
recorded honestly: the first restore used `/tmp/opencode/notify.php.bak` and **failed on permission
denied**, leaving the config broken. It was restored by hand and re-verified green (`:169` reads
`false`, 5/5 OK) before anything else ran. The second falsification used an in-repo `.bak` and
removed it.

### 5.5 Whole-tree fast gates

```
$ timeout -k 5 180 php bin/scan-credentials.php
credential-guard: PASS with 3 receipted exposure(s) still reachable — purge them (SEC-3), then delete their line from .credential-guard-baseline
credential-guard: clean (5717 files scanned (git working tree (tracked + untracked)), min run 200, fragment on, history scanned (every commit reachable from all; 931 of 931 commits present, object set COMPLETE — not shallow, no object absent)
EXIT=0
```

```
$ timeout -k 5 180 php bin/standalone-smoke.php
  ✗ Bus\StreamSchema encode/decode round-trip — InvalidArgumentException: Bus entry carries
    the v1 "update" payload key; this encoder only emits v2 committed-key entries.
  ✓ Supervisor\OpsReadModel snapshots the failed-work ledger (redis double)
SMOKE_EXIT=1
```

**The single failure is `Bus\StreamSchema` — another lane's in-flight bus-inversion work, exactly
as the brief stated. NOT this lane's failure, NOT touched here, NOT worked around.** It was run
because this lane adds a `NotifyService` constructor parameter and the smoke gate is what proves
plain-PHP constructibility survived: `NotifyService.php` remains plain-PHP constructible with the
new arg defaulted, and no Notify line regressed. `git status` confirms `src/Teleframe/Bus/**`,
`src/Laravel/PassportServiceProvider.php` and `bin/**` are untouched by this lane.

### 5.6 Not run, by rule

`composer verify`, bare `vendor/bin/phpunit`, and any whole-directory suite run — forbidden on
this host by AGENTS.md. No live Telegram, no real credentials, no `.env` read.

---

## 6. DIFF SUMMARY — 5 files, +488 / −62

```
 src/Laravel/NotifyServiceProvider.php      | 297 +++++++++++++++++++++++++----
 src/Laravel/config/notify.php              |  79 ++++++--
 src/Teleframe/Notify/FacadeSupport.php     |  29 +++
 src/Teleframe/Notify/NotifyService.php     |  59 +++++-
 tests/Notify/NotifyServiceProviderTest.php |  86 +++++++++
 5 files changed, 488 insertions(+), 62 deletions(-)
```

| File | Change |
|---|---|
| `src/Teleframe/Notify/FacadeSupport.php` | +2 seam keys (`PSR3_KEY`, `LEVEL_LOGGER_KEY`) with the contract each one carries — including *why* neither is `Psr\Log\LoggerInterface` |
| `src/Laravel/NotifyServiceProvider.php` | `registerLoggers()` (F1-1); `topicRegistry()` extracted and shared; `hostLogger()` loop-breaker; `premiumDialer()` + `accountUserIdResolver()` + shared memoized `accountScope()` (F1-3); `registerTransport()` reads the shared scope; `budgets.enforce` fallback `true`→`false` (F1-2) |
| `src/Laravel/config/notify.php` | `budgets.enforce` default `true`→`false`; `premium_probe.user_id = 0` now documented as "derive"; new comment block documenting the two logger seams. **No new key.** |
| `src/Teleframe/Notify/NotifyService.php` | `premiumUserIdResolver` ctor seam (appended); `premiumStatus()` consults it; `resolvedPremiumUserId()` — `try/catch` → `null`, never throws into a send |
| `tests/Notify/NotifyServiceProviderTest.php` | 2 regression tests, both observed failing without their fix (§5.4) |

**Not touched:** `src/Teleframe/Bus/**`, `bin/**`, `src/Laravel/PassportServiceProvider.php`,
`src/Laravel/config/teleframe.php`, anything under `docs/`. **Nothing committed**, per the brief.

---

## 7. WHAT IS PROVEN, AND WHAT IS NOT

**Proven by pasted output:** both logger seams resolve on a stock install and a PSR-3 call really
becomes a Telegram send through the shared send path; the shipped posture is advisory and the
one-key opt-in restores the loud throw; the premium probe is now *constructed and reachable*
without any host binding on a user-scope install, and its user id is derived lazily with a
fail-soft resolver; phpstan level 5 clean on both touched trees; 55 targeted tests green; both new
gates observed red without their fix.

**Not proven — stated, not implied:**

- **No live premium round-trip.** `users.getFullUser` has never been called against a real account
  by this lane. F1-3 is proven as *wiring*: the dialer builds, the id derives, the probe is
  constructed and memoized. The RPC answer is untested against Telegram.
- **No live send.** Every test send went to `FakeBotClient`. The transport, the queue ladder and
  the MTProto scope are unexercised end-to-end here.
- **`premium_probe.user_id` derivation reads `SessionData::$userId`** off the resolved scope. A
  scope the host binds that is NOT a `UserAccountScope` (no `getSession()`) answers `null` and
  falls back to the static flag — by design, and it is the one case where premium still does not
  fire.
- **The whole tree is not green.** `php bin/standalone-smoke.php` exits 1 on `Bus\StreamSchema`
  (§5.5). No whole-tree green claim exists in this working tree and none is made.
- **Docs are not updated.** `docs/usage/notify.md:138` still mentions PSR-3 only as eight level
  NAMES and never as an input seam — the audit's second half. `docs/` is outside this lane's
  ownership, so the seam is documented in `src/Laravel/config/notify.php` instead. **This is a
  known gap, not a completed one.**
- **The judge is not this lane.** One input to the parent's VERIFY.
