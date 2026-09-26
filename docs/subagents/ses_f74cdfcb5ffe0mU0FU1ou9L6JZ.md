# Subagent report `ses_f74cdfcb5ffe0mU0FU1ou9L6JZ`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f74ce997bffeIunq9f5Z5q1OWm`
- title: Read all controllers (@general subagent)
- started: 2026-09-10T12:01:45Z
- messages: 5
- tokens in/out/reasoning: 33484/14922/0

---

Analysis complete. **54 controllers** analyzed and written to `docs/CONTROLLER_ANALYSIS.md`.

### Key findings:

**Heavy-hitters (most models/columns):**
- **ListingController** — `clash` + `User`, full lifecycle with Telegram/SMS/wallet
- **HomeController** — KYC verification with 15+ User columns written
- **Admin/UserVerificationController** — raw `DB::table($tablename)` (**SQL injection risk**)
- **Admin/NotificationController** — 9-branch notification dispatcher across `clash`/`buy`/`User`
- **moarefController** — referral commission engine touching 5 models

**Payment gateways:** Bahamta, Saman, PayPal, Payeer — all with HMAC session integrity

**Facade/proxy controllers (zero direct DB):** `AdminPanelController`, `cpuController`, `PublicController`, `BotController`, `styleController`, `rubikaController`

**Security issues found:**
- SQL injection in `Admin/UserVerificationController::verifyRowCMS()` — `$tablename` from request
- Hardcoded API tokens in `authuserController` (line 10) and `apitranslatelanguageController` (line 19)
- Plaintext password comparison in `Admin/AuthController::loginCMS()`
- Hardcoded admin auth tokens in `walletController`

**Most-referenced models:** `User` (13 controllers), `clash` (12 controllers), `buy` (7 controllers), `uc` (4 controllers)
