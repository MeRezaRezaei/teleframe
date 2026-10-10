# Subagent report `ses_f380729d2ffeVpKVFlAP5S7SBc`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Item2 bots hot-load surface (@general subagent)
- started: 2026-09-22T07:16:08Z
- messages: 40
- tokens in/out/reasoning: 79516/29706/80

---

Cycle-5 item 2 complete. All gates green.

## Summary

**Files changed (mine only):**
- `src/Teleframe/Teleframe.php` — `observe(int|string, handler, int $priority = 0, int $kind = self::KIND_ANY)` with `KIND_ANY=0`/`KIND_ACCOUNT=1`/`KIND_BOT=2`; kind filter collapses to ANY when no DB seam (`dbReachable()`), per-frame `kindMatches()` resolves `TfAccount::query()->whereKey(...)->value('kind')` (missing row → strict filter-out; lookup throwable → conservative accept).
- `src/Teleframe/Handler/HandlerRegistry.php` — additive optional `?string $tag = null` on `on()` + `onMessage()` (default = current behavior), passed onto the `Handler` record.
- `src/Teleframe/Handler/Handler.php` — `public readonly ?string $tag = null` (identity + introspection data; part of `hashable()`); no pipeline reads it.
- `tests/Handler/ObserveBotKindTest.php` (new, 5 tests) — bot-kind accounted/wildcard filters, account-kind complement, DB-less container accept-all non-crash, generic/garbage-tag hot-registration without a DB.

**Tests + results:**
- `vendor/bin/phpunit tests/Handler/` → **OK (141 tests, 301 assertions)** (includes new 5; existing `HandlerRegistryTest`/`ObserveApiTest` untouched and green).
- `composer verify` → **1393 tests / 16538 assertions / 20 skipped, PHPStan L5 0 errors**.
- `php bin/standalone-smoke.php` → **EXIT=0**.

**Constraints honored:** zero `preg_*` in `src/`; no session strings; no commit; untouched `src/Laravel/**`, `Ingest/**`, `AccountLifecycle/**`, `docs/**`.

**Deferred:** `ignore()` bot/kind awareness, `docs/handlers.md` §7 (docs-owned), regression idempotence/regen + PG gates (out of scope).
