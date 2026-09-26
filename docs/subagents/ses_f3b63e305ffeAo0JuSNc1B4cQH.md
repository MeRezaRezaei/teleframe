# Subagent report `ses_f3b63e305ffeAo0JuSNc1B4cQH`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Security recon (read-only) (@explore subagent)
- started: 2026-09-21T15:36:00Z
- messages: 15
- tokens in/out/reasoning: 73703/6263/0

---

Plan written to /tmp/pubg-wave5/C-security-plan.md; STATUS appended. Summary:

**1. Admin auth** — `pubgcheckdomainMiddleware.php:17-24` checks host only (namesite); applied `web.php:316`; Kernel alias `:74`. Add NEW `app/Http/Middleware/EnsureAdmin.php` (key1/2/3 vs AdminUser, per `web.php:563-573`), bind `'admin.auth'` in Kernel, apply to nested group over `web.php:318-350,442-533` (NOT whole pubgdomin — it holds public commerce). Blast: AdminParityTest:151-204, AuthCleanLaneTest:202-219, LegacyCmsParityTest:102-121, TelegramAutomationTest:95 break (need admin session). New test: unauth POST → 302. **fix-in-repo**

**2. getLoginLink** — `Admin/AuthController.php:190-201` returns `https://pubg-sell.ir/loginkey?...&password=<bcrypt>` for any username; route `web.php:334`, CSRF-exempt `VerifyCsrfToken.php:24`; replayable via raw-hash login `UserLoginController.php:126-149` → account takeover. Zero callers/tests → DELETE route+method+CSRF entry (fallback: admin-only + HMAC one-time URL). Blast: none. **fix-in-repo**

**3. CSRF** — KEEP signed callbacks: `pay/a`, `msg/sell`, `msg/buyback`, `/uc/buy/back`, course/price/request paybacks, `/bot/webhook`; KEEP-but-patch `Madeline/*`: `After_Deal` (`MadeLine.php:509`) missing `auth` check (add abort(401) vs `secrets.madeline_auth`; TelegramAutomationTest:95 still green). REMOVE: `include/8gh74…`, `setssyes`, `msg/sendtel`, `/change/changeadmin/*`, `/login/pnl/cms/…`, `getlinklogin`, `/noscrf/*`, `/3n…/*`, `/gesjh…`, `/f061…/*`, `/midleline/*`, bot mgmt (redundant, `web.php:610`). Blast: client POSTs without CSRF token → 419; AdminParityTest etc. must send tokens or `withoutMiddleware`. **fix-in-repo** (+needs-operator: Telegram webhook secret, `BotController.php:18` has no HMAC)
