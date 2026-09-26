# Subagent report `ses_f2ddce588ffecoDJE68ZGmKKmE`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Fix G63-CAP: CSRF exemptions (@general subagent)
- started: 2026-09-24T06:38:31Z
- messages: 28
- tokens in/out/reasoning: 53444/23628/0

---

G63-CAP complete. Atomic (depth 0), worktree-only, committed, not pushed.

## Report

**Legacy except list (verbatim, from `legacy-final/storage/backups/20260902-csrf-customreq/VerifyCsrfToken.php:14-35` — 20 entries):**
```
include/8gh74r89h49rt84h9yhYs40613c/*
post/agreag/setssyes
msg/sendtel
pay/a
msg/buyback
msg/sell
/change/changeadmin/*
/login/pnl/cms/148pubR3E608lQ56u3H8Pyx6482NHy
/midleline/*
/post/agreag/getlinklogin
/uc/buy/back
/Ge518QtGT4L92c5281Z04fqH2L6R4N/MadeLine/*
/noscrf/*
/3n5534s36z3fQQ9d3S15Jsjkit921s6g/*
/post/buy/courses/*/payback
/post/price/reg/payback
/charge/l/back
/pgw/*
/gesjhsiuehesirhjerg/klh5gw4nilk/recreate_group
/f061GMZ9uf07L67tG29d/*
```

**What I changed —** `app/Http/Middleware/VerifyCsrfToken.php`: appended the 12 dropped legacy paths to `$except` (all others already live; `MadeLine/*` already covered by the config-driven constructor). Added a comment documenting parity + the two live rails.

**Note on the test design:** `VerifyCsrfToken::runningUnitTests()` (console + `APP_ENV=testing`) short-circuits CSRF for *every* route under `php artisan test`, so a bare POST can never fail on a missing exemption — it's a false RED. The real gate is `inExceptArray()` (the exact production matcher: `trim('/')` + `Request::is()` globbing), asserted via reflection; the two POST smokes are kept as full-stack handlers' smoke tests as you specified.

**Tests (`tests/Feature/CsrfCallbackExemptionParityTest.php`, 5):**
- RED before fix: 3 failed (missing exemption set, `/charge/l/back`, `/msg/sendtel`), 2 POST smoke passed.
- GREEN after fix — output tail:
```
PASS  Tests\Feature\CsrfCallbackExemptionParityTest
✓ every legacy exemption is present in live except
✓ charge l back post callback is exempt
✓ msg sendtel post callback is exempt
✓ charge l back post without csrf token is not 419
✓ msg sendtel post without csrf token is not 419
Tests:  5 passed
```
- Regression check: `BnplChargeControllerTest|BnplBuyLegParityTest|SendtelHandoffParityTest|PayLaneParityTest` → **44 passed**.
- `php -l` clean on both files.

**Commit:** `4f961564` — `fix(g63-cap): restore legacy CSRF exemptions for /charge/l/back + msg/sendtel callbacks` (2 files, +139; worktree clean after; nothing else touched; no docs; no push).
