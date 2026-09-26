# Subagent report `ses_f2dfc70b1ffeSptkCP9sCQrdgd`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 20) (@explore subagent)
- started: 2026-09-24T06:04:03Z
- messages: 30
- tokens in/out/reasoning: 76997/13553/0

---

**NEXT GOAL: Port legacy per-phone OTP anti-spam counter (max 6 codes / 30 min) into `UserLoginController::loginuser`**

**Verbatim slice** (2026-09-23 mission): "the full app working the same using new codes refactored both front and back… same app behavior" — a branch live legacy enforces, main's login lane lost.

**Why uncovered** (pass 20 planes 1-5):
- **Plane 1 (auth)**: Login/Register/logout scaffold + `loginsController` (Google socialite) all ported; `loginkey` (G47), `getgift` (G50), `barcode>3` lockout, IpBlock all present. Register gift is commented-out in legacy (`// walletController::cpuadmin(10000,هدیه…)` — dead in legacy, correctly not ported). **BUT** legacy `cpuController::loginuser` (live-2026-09-20, `$maxPerPhone=6`, `$idleReset=1800`, `$attempts>=$maxPerPhone → die('تعداد درخواست کد برای این شماره زیاد شده است…')`, `sms_attempts=$nextAttempts`) is **missing** in main's `UserLoginController::loginuser` — which now writes `sms_attempts=>0` unconditionally (only 20s cooldown remains). Proof of intended port: `app/Services/Ai/BotAuth.php:55-90` carries the identical counter ("مثل سایت… حداکثر ۶") for the bot lane; the human lane lost it. No G-doc (G47/G50/sms sweep) ruled this branch.
- **Plane 2**: all 8 legacy `*back()` have main counterparts (paycoursesback→CourseController::callbackSecurity/Youtube, regpriceback→G55, regtourback→G58, ucbuyback→G61, payback/paypalcheckoutback→G46, paybuyback→G60, sendtelpostback→G44). No dead-branch candidates.
- **Plane 3**: snapshot diff = assets/docs/telapibot configs only; 0 new routes/controllers in `live-final-2026-09-24`.
- **Plane 4**: only non-NX non-WC admin route `/post/sell/change/panel` → `HomeController::selledit` **is ported** (web.php:584). Clean.
- **Plane 5**: suite 1007/4/0; skips = RedLineHookGuard(hook missing), NewTableMigrations×2 (non-canonical tables), InternationalPayment (paypalaport). Capture-mission deliverable = the analysis **report** (v6 verbatim-report) — sequence after grind; no hard deadline.

**Money/security**: every `loginuser` fires paid OTP SMS (template 28971). Without the cap, a caller burns unlimited SMS at 20s intervals (per-IP `throttle:public_post` ≠ legacy per-phone counter). Reachable, public route `/loginuser_RTDJegs`, hermetic-testable, push-OK.

**Success criteria**: restore `maxPerPhone=6`/`idleReset=1800`/`$nextAttempts` increment in `UserLoginController::loginuser` (clean-schema columns), keep sep2 lockout intact; +1 feature test: 7 mocked-SMS `POST /loginuser_RTDJegs` calls (updated_at +21s each) → 7th returns legacy Persian cap message; suite stays ≥1007/4/0.
