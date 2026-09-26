# Subagent report `ses_f33639676ffejCMKMmEfmbhCoW`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G22 fix CMS-login open redirect (@general subagent)
- started: 2026-09-23T04:53:17Z
- messages: 15
- tokens in/out/reasoning: 24888/10342/0

---

Done. All gates green, tree dirty in exactly the right places.

## G22 Report — CMS-login open redirect fix

**RED proof (pre-fix, `CmsLoginRedirectValidationTest`):**
```
• cms login never redirects to absolute external url
  Failed asserting that two strings are not identical.
  at tests/Feature/CmsLoginRedirectValidationTest.php:44
```
2 failed / 2 passed pre-fix (Location === `https://evil.com` / `//evil.com`).

**Fix:** `app/Http/Requests/Admin/LoginCMSRequest.php:12-26` — `redirect_to` rule now `['sometimes','string',closure]` rejecting `^https?://` and `//` prefix, failing with "The redirect_to must be a local path." Controller untouched (`AuthController.php` unchanged). Protects G8's EnsureAdmin flow at the validation layer.

**Guard tests** (`tests/Feature/CmsLoginRedirectValidationTest.php`, new file, `Tests\TestCase`+`RefreshDatabase` — no edits to G20's lanes):
- `test_cms_login_never_redirects_to_absolute_external_url` ✓
- `test_cms_login_never_redirects_to_scheme_relative_url` ✓
- `test_cms_login_redirect_to_local_path_is_preserved` (`/admin`) ✓
- `test_cms_login_redirect_to_dashboard_path_is_preserved` ✓

**Results:** new file 4/4, `php -l` clean ×3; neighbors `AuthCleanLaneTest|AdminParityTest` = **39 passed / 2 skipped**; full suite = **774 passed / 4 skipped / 0 failures** (baseline 765 + my 4, plus G20's concurrent additions — strictly better).

**Git status:** only `M LoginCMSRequest.php` + `?? CmsLoginRedirectValidationTest.php` are mine. The three docs/ files are G20's parallel edits — I did not touch docs/, routes/, or any other test. Not committed.
