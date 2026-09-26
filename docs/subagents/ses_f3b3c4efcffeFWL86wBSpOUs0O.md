# Subagent report `ses_f3b3c4efcffeFWL86wBSpOUs0O`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: P1 defects fix spec (@explore subagent)
- started: 2026-09-21T16:19:14Z
- messages: 38
- tokens in/out/reasoning: 110812/52984/0

---

Spec written to `/tmp/pubg-wave6/p1-spec.md`. Final report:

## Counts

- **Still-broken P1s: 6** — F1 hardcoded-secrets cluster (P1-7), F2 `loginCMS` plaintext + `loginkey` (P1 bullet 4), F3 `/pma-sso` DB-password leak (bullet 5), F4 `TrustProxies='*'` (bullet 6), F5 no admin/role middleware (P1-8), F6 `Clean\User::$fillable` (bullet 8).
- **Already-fixed at source: 3 (+1 sub-vector)** — P1-4 `authuserMiddleware` (zero refs in routes/app/config; courses group now `['auth']` at `web.php:471`, `:480`), P1-5 duplicate `loginuser` (only one `/loginuser_RTDJegs` at `web.php:286`, both `loginuser*` routes throttled — proven by `route:list`), P1-6 DemoSeeder enum (the report said "uncommitted"; it is now **committed** in `4b173e77`, `git show HEAD` proves `'charged'`, working tree clean), plus the `getLoginLink` hash-disclosure sub-vector (removed in `0ea4445d`, zero refs anywhere).

## Single hardest still-broken P1

**F1 (P1-7, hardcoded secrets)** — root-cause line: `app/Http/Controllers/walletController.php:99`:

```php
if ($adminauth != 'z3fQQ9d3S15Jsjkit921s6go6rUR0M0tA827') {
```

A hardcoded pin in source gates an anonymous, CSRF-exempt (`VerifyCsrfToken.php:27`) wallet credit/debit endpoint (`web.php:329-330`). The cluster spans 8 files and 6 credential classes (Google key `apitranslatelanguageController.php:19` + `withoutVerifying()` `:33/:168`, `Bot@2026!` `config/worldcup.php:22`, committed MadeLine token `web.php:531-540` + CSRF-exempt `VerifyCsrfToken.php:25`, `DB_PASSWORD 'root'` `MadeLineProto.php:60`), and it directly underwrites the whole P0-3 anonymous-admin surface.

## Could not verify (with why)

- Everything in the spec was verified by direct file read or `php artisan route:list`. Two claims are verified **statically only** because a full dynamic run needs a seeded DB: (1) the F5 admin-middleware behavior on `admin.referrals`/`wc2026.admin.*` (no existing test touches those routes — `grep` in `tests/` returns zero hits, so no test regression is expected, but I did not boot a DB to exercise the new gate); (2) F6's `forceFill`/`forceCreate` equivalence for `sms_attempts`/`gift_status`/seeder wallet values — verified by reading the call sites and the `DemoSeederParityTest` row-count contract, not by running it. No finding was left unverifiable at the source level.
- Two report citations were stale and I resolved them against the actual code rather than flagging them: `AuthController.php:115-119` (now the loginCMS cookie loop, not pma-sso) and the MadeLine token line numbers (`web.php:541,545-553,486` → current `531-540`).
- Pre-existing PHP static-analysis noise (undeclared `$M`, non-static-called-statically) exists in `MadeLine.php`/`OrderController.php`/`UCController.php`/`CourseController.php` — unrelated to the P1 findings and not part of this spec.
