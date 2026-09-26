# Subagent report `ses_f31afdaa7ffesb8FOB6Vb4iQRX`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 20 quota-bypass fix (@general subagent)
- started: 2026-09-23T12:49:14Z
- messages: 53
- tokens in/out/reasoning: 147516/43431/27

---

## Report

**Decision: (a) account-wide on top of per-token rows.** Per-token semantics are load-bearing: `BillingSchemaTest::test_quota_consume_and_remaining_tracks_per_token` and `test_quota_usage_sums_daily_and_ignores_prior_days` assert `remainingToday($user, $tokenA/B)` and per-token row sums — so I kept the existing per-token accounting intact and added the account-wide enforcement layer: `EnforceApiQuota` now gates on `remainingToday($user)` (sum across ALL of the user's tokens today) and writes the request's `token_id` only as an audit trail. The null-token duplicate-account race (#4) disappears on the HTTP path (it never inserts a null-token row), and `consume()` was hardened to fold a lost insert-race into the winner's row.

**New tests (all hermetic):**
- `QuotaBypassTest::test_account_wide_quota_budget_is_shared_across_all_tokens` — 3 fresh-login tokens, 100 searches round-robin = 200 each; 101st (on a token with ~67 of its own old-style budget left) → 429. Failed pre-fix (200).
- `QuotaBypassTest::test_each_fresh_token_records_its_own_audit_row` — per-token rows preserved, enforcement sum account-wide.
- `AuthThrottleTest::test_register_is_rate_limited_per_ip_after_five_rapid_requests` — 6th register from one IP → 429 (failed pre-fix: 201).
- `AuthThrottleTest::test_login_with_rotating_emails_still_hits_the_per_ip_ceiling` — 21 rotated emails → 429 (failed pre-fix: 401).
- `AuthThrottleTest::test_same_email_from_the_same_ip_is_blocked_after_five_login_attempts` — existing 5-then-6 contract.
- `TokenExpiryTest::test_token_issued_today_is_rejected_after_the_expiration_window` — default 30d asserted; token 401 after 31 days (failed pre-fix: null config).
- `TokenExpiryTest::test_token_with_past_expires_at_is_rejected_by_protected_endpoint` — mechanism guard.
- `PruneCommandTest` ×3 — expired tokens deleted / window-aged null-expires_at tokens swept / quota_usage >90d dropped, fresh kept.

**Register throttle:** 5/min per-IP, env-configurable (`LAWSEARCH_REGISTER_RATE_MAX/…_DECAY`), consistent with login. **Token expiry:** `SANCTUM_EXPIRATION` default 30 days (43200 min); pinned to 43200 in `phpunit.xml` so the test is .env-independent. **Prune:** `law:prune-tokens`, `--retention-days=90`, scheduled `law:prune-tokens` at 04:00 daily in `routes/console.php`. **Schema:** no migration — no column/key change; `token_id` stays nullable as audit (unique key unchanged).

**Existing tests adjusted:** none (verified via git diff; only new files + source/config).

**Gates:** `php artisan test` 239 total / 237 passed / 0 failures / 2 skips unchanged (baseline 229/227/2) → **+10 tests, +158 assertions**; all new tests individually green; `pint --test` passed; `phpstan analyse` 0 errors. No DB, no embedder :8082, no commit.
