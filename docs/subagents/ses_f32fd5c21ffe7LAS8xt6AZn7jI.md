# Subagent report `ses_f32fd5c21ffe7LAS8xt6AZn7jI`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G25 gate referrals behind admin (@general subagent)
- started: 2026-09-23T06:44:57Z
- messages: 26
- tokens in/out/reasoning: 84302/12946/0

---

Done. G25 complete.

**RED proof:**
- `admin/referrals must sit behind EnsureAdmin (G25/G19 P2 #20) — Failed asserting that an array contains 'admin.auth'.`
- `Failed asserting that 200 is identical to 302.` (auth-only member read the referral tree = the defect)

**Wrapping style** (mirrors the :334 block's `Route::group(['middleware' => 'admin.auth'], ...)`):
```php
// G25: EnsureAdmin gate (G19 P2 #20); legacy has no admin-referral surface...
Route::group(['middleware' => 'admin.auth'], function () {
    Route::middleware('auth')->group(function () { /* 3 referrals routes unchanged */ });
});
```
`->where('code')` and `name()` prefixes untouched.

**Guard test:** 3 tests added to `G19RouteSecurityGuardTest` (route carries `admin.auth`, member→302, CMS-cookie admin→200) → GREEN, 16 passed.

**route:list:** 3 rows; tinker confirms each = `['web','admin.auth','auth']` (column shows `web` — same rendering as existing `setssyes` admin-auth row).

**Named suites:** ReferralLaneParity|AdminParity|AuthCleanLane → 45 passed / 2 skipped.

**Full suite:** **792 passed / 4 skipped / 0 failures** (789 + 3 new).

**Deviation:** `docs/verbatim-report.md` is dirty — NOT mine; mtime 08:05 predates my edits (08:47/08:48), modified by a concurrent background agent. Left untouched per instructions.
