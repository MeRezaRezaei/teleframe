# Subagent report `ses_f3b8e4e06ffeF4h6KCkLABngDP`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b91722cffeNTQUBlGZOXE8Si`
- title: Security audit (@general subagent)
- started: 2026-09-21T14:49:40Z
- messages: 30
- tokens in/out/reasoning: 45770/14246/0

---

Report written to `/tmp/pubg-g5/security.md` (no repo files touched).

**P0** — `pubgdomin` group (web.php:316-556) is domain-name filter, NOT auth. Anonymous users reach admin capabilities: password reset (`post/getpwd`, `/forgetme`), full-DB hash disclosure (`post/agreag/getlinklogin` → bcrypt+id), wallet balance manipulation via hardcoded `adminauth` (walletController.php:90,99), bulk credit to all (`giftchargeall`), mass SMS, arbitrary record status writes, MadeLine deal-adjudication (web.php:545-554). All CSRF-exempt (VerifyCsrfToken.php:14-38).

**P1** — No admin/role middleware exists (Kernel.php:64-76); `/admin/referrals*` bare `auth`; `loginCMS` matches plaintext passwords (AuthController.php:96-100); `loginkey` static-key login; `/pma-sso` injects DB_PASSWORD into session; TrustProxies `'*'`.

**P2** — No implicit typed bindings; IDOR via username/id fetches; `Clean\User::$fillable` includes `wallet_balance`/`user_type`/`status`.

**P3** — public hamster/mahdi data endpoints, open-redirect surface.
