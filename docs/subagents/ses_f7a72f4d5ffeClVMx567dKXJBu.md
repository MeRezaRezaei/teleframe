# Subagent report `ses_f7a72f4d5ffeClVMx567dKXJBu`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Independent standards/code review (@general subagent)
- started: 2026-09-09T09:43:28Z
- messages: 16
- tokens in/out/reasoning: 182689/7019/0

---

I now have enough to produce the review. Here's the full output:

---

## Senior Code Review — Telegram ID Mirror + Generated Relations + Account Isolation

**Git range:** `24496e7..c5c985b` (5 commits)

---

### Strengths

1. **PeerIdTool canonical encoding** — Clean, correct, fully tested (user/chat/channel roundtrip), zero-regex, `declare(strict_types=1)`, final class. The boundary between positive (user), negative (chat), and below-2^31 (channel) is mathematically sound and explicitly asserted in tests.

2. **AccountContext singleton** — Stack-based nesting with exception-safe restore. `for()` guarantees the prior account is restored even when the closure throws. The fallback to `config('teleframe.primary_account_id')` is a clean seam for non-Laravel hosts.

3. **AccountScope + AccountScoped** — Minimal bootable trait, global scope applied at boot time, `forAccount()` overrides, `acrossAccounts()` drops. The trait is correctly ignored by phpstan (`trait.unused`) since boot is side-effecting.

4. **PeerResolution** — Scope methods (`wherePeerIsUser/Chat/Channel`) provide clear query semantics without coupling to specific models. The `classMap` seam in `resolvePeerModel` is well-tested with fake models.

5. **PSR-16 consistency** — Every layer that needs caching (EchoEliminator, ReplayDedup, StageState, FilesystemCache, InMemoryCache) implements `Psr\SimpleCache\CacheInterface` fully. No hardcoded cache keys beyond the documented prefix constants.

6. **FilesystemCache key validation** — Uses `strcspn()` (zero-regex) to enforce PSR-16 key character rules. TTL handling is correct with lazy expiry on read.

7. **Generated models** — `TlMessageMessage` boots `AccountScoped` + `PeerResolution`, uses `HasTlChildren` for child relations, `BelongsTo` for object refs. The reverse `hasMany` on anchors is correctly emitted.

8. **Tests** — Cover: PeerIdTool roundtrip, AccountContext nesting/exception, global scope filtering, `acrossAccounts`, `forAccount`, `resolvePeerModel` with classMap seam, cross-account query via canonical peer long, relation generation (BelongsTo/HasMany), scope boot verification. All tests use local fake models to avoid coupling to the 2928 generated files.

9. **Regex ban** — Zero `preg_*` calls in `src/Teleframe/` and `src/Schema/`. Verified by grep.

10. **SchemaRegenerator** — Deterministic wipe/rebuild, 30% safety gate with `--force` override, preserves app-owned migrations (`tl_user_bindings`), ships curated namespaces via `loadMigrationsFrom`.

---

### PSR Verdicts

| PSR | Verdict | Evidence |
|-----|---------|----------|
| PSR-1 | **APPLIED** | `declare(strict_types=1)` in all reviewed files; final classes; no global functions; correct namespace + class structure |
| PSR-4 | **APPLIED** | `composer.json` maps `MeRezaRezaei\Teleframe\` → `src/`; all reviewed files use correct namespace; `Schema\Eloquent\` is a proper PSR-4 sub-namespace |
| PSR-7 | **N/A** | No PSR-7 Message objects created in the diff; the codebase uses `Illuminate\Http\Request` (which implements PSR-7's `ServerRequestInterface` since Laravel 10). This is a deliberate architectural choice. |
| PSR-11 | **APPLIED** | `ContainerInterface` used in `UpdateDispatcher` and `StageMiddleware`; `AccountContext` registered as singleton; `has()`/`get()` used correctly |
| PSR-12 | **APPLIED** | Opening braces on same line; `strict_types`; return types; visibility modifiers; no trailing whitespace in reviewed files |
| PSR-16 | **APPLIED** | `CacheInterface` used throughout; all implementations provide full contract (get/set/delete/clear/has + multiples); FilesystemCache validates keys per spec |
| PSR-17 | **N/A** | No PSR-17 factories used; `Illuminate\Http\Request::create()` is used instead. The framework's HTTP abstraction is the appropriate seam in a Laravel package. |

---

### Issues

**Critical:** None.

**Important:**

| # | File | Line | Issue |
|---|------|------|-------|
| 1 | `src/Schema/Generator/SchemaRegenerator.php` | 216 | Magic number `0.30` (constructor drift threshold). Should be a named constant: `private const MAX_CTOR_DRIFT_RATIO = 0.30;`. The 30% guard is critical for preventing accidental schema wipes but the threshold is not self-documenting. |
| 2 | `src/Teleframe/Message/FilesystemCache.php` | 70 | `serialize()`/`unserialize()` on values. The docblock documents this as safe (no objects stored), but the PSR-16 contract doesn't guarantee scalar values. A consumer storing an object would silently corrupt. Consider adding an `is_resource()`/`is_object()` guard in `set()` with a logged warning, or document this as a known limitation more prominently. |
| 3 | `src/Schema/Generator/SchemaRegenerator.php` | 52,69 | `glob()` returns `false` on I/O error. The code handles this with `?: []` but silently swallows errors. Consider adding a `if ($files === false)` check that throws `TlRegenerateException` to fail loudly on filesystem issues rather than proceeding with an empty schema. |

**Minor:**

| # | File | Line | Issue |
|---|------|------|-------|
| 4 | `tests/Schema/PeerIdToolTest.php` | 29 | Comment says "below negative 2to32" — imprecise. The actual boundary is `-(1 << 31)` which is `-2147483648` on 64-bit PHP. Suggest: "below -(2^31)". |
| 5 | `src/Teleframe/Stage/StageState.php` | 145–158 | `normalize()` has redundant `is_string()`/`is_array()` checks on data from PSR-16 cache. This is correct defensive coding for untrusted cache storage — no change needed, just noting the pattern. |
| 6 | `src/Schema/Eloquent/AccountScoped.php` | boot method | The `addGlobalScope` call in `boot()` silently skips if `AccountContext::current()` is null. This is by design (no-op when no account is set) but could surprise developers expecting an exception. The test at line 138 of `AccountIsolationTest.php` covers this case. |

---

### PSR-17 Seam Recommendation

**No action required.** The codebase deliberately uses `Illuminate\Http\Request::create()` (which is Laravel's PSR-7-compatible implementation) rather than pulling in `psr/http-factory` as a dependency. This is the correct choice for a Laravel package — adding PSR-17 factories would introduce an unnecessary dependency when the framework already provides the equivalent functionality. The `StageMiddleware::dispatchFormRequest()` method at line 198 is the only place this pattern appears, and it's appropriately confined.

---

### Assessment

**Production-ready.** The change is well-architected, PSR-compliant, and thoroughly tested. The canonical PeerIdTool encoding is clean and correct. Account isolation via AccountContext + AccountScope + AccountScoped is minimal and well-tested. The PSR-16 cache seam is consistently applied across all layers. Generated models correctly boot required traits and expose expected relations. No regex violations. The only improvements needed are a named constant for the drift threshold, a `glob()` error check, and minor documentation polish. No blocking issues.
