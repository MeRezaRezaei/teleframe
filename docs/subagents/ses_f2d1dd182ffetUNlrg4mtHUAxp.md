# Subagent report `ses_f2d1dd182ffetUNlrg4mtHUAxp`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 24) (@explore subagent)
- started: 2026-09-24T10:07:13Z
- messages: 24
- tokens in/out/reasoning: 139763/14190/635

---

**NEXT GOAL: G70 — Restore the legacy "old panel" capability (`public/19MW3D7…/`) the operator named, which main deleted yet still links and redirects into.**

**Verbatim slice** (2026-09-24 capture, line 22): *"the last dev put code in places we dont expect like public_html … `public/19MW3D7…` … If it is code, it is captured"* + *"the full dirty code has refactored with all of its capabilities intact"* (line 16).

**Why uncovered:** The named-surface checklist shows `public/19MW3D7…` = NAMED, verification = NONE. The legacy FINAL capture (`origin/legacy/live-final-2026-09-24`) ships **138 files** there — a standalone admin panel (`dashboard/*.php` 30+, `index.php`, `include/`, `user_search/`, `clear.php`). Main (f65201b8):
- `.gitignore:42` still ignores `/public/19MW3D7…`; `git ls-files` = **0 tracked files**; CHANGELOG shows a prior session `rm -rf`'d it unilaterally (deny-blocked, 43 PHP/10864L).
- Yet main is self-inconsistent: `resources/views/nxpanel/layout.blade.php:437` renders a "پنل قدیمی" link to `/19MW3D7…/dashboard/index.php` (reachable via nxpanel.* routes), and `tests/Feature/CmsLoginRedirectValidationTest.php:101-104` **asserts** the CMS-login redirect to that exact URL — which 404s on any fresh deploy. `AdminParityTest.php:172` silently conditionals the existence check, masking the gap.
- Legacy `adminController.php` redirects into this panel after CMS login (1945, 1965, 1974, 2491, 2566) — it was a live-used capability, not junk (adjacent G52 fixed the identical gitignored-tree gap for `public/tour`).

**Success criteria (hermetic, push OK, no live/MySQL/secrets):**
1. Recover the tree from `origin/legacy/live-final-2026-09-24` into main `public/19MW3D7…`, byte-identical except secret-bearing files (`include/sql.php`, `required.php`, any embedded DB creds) redacted per SECURITY_ROTATION_MANIFEST precedent (4cb7a62b placeholder style) — never commit live secrets.
2. Remove the `.gitignore:42` blanket ignore (± scoped excludes for redacted files only), honoring the "ignore only vendor/node_modules" directive.
3. Confirm GET `/19MW3D7…/dashboard/index.php` and the nxpanel "پنل قدیمی" link resolve on a fresh clone; CMS-login redirect (CmsLoginRedirectValidationTest) lands on a 200, not 404.
4. Add a hermetic parity test (G52 pattern: every main blade/controller ref to `19MW3D7` → `is_file()`), replacing the existence-conditional guard in AdminParityTest.
5. Full suite stays 1043 passed / 4 skipped; `php -l` on ingested PHP; no migration.

**Elsewhere this pass:** funnel — all 5 steps routed; `/charge` + `/post/mf` forms dead in main *and* legacy (parity-inert, not goals). Assets — 197 static refs sweep; only static miss `images/bg/pubg-grid.webp` (cosmetic bg, `/uc2`→uc3, minor). API — api.php is 1 default sanctum route, Api/ empty, no consumer named. Console — no legacy-command gap surfaced in sampled surface.
