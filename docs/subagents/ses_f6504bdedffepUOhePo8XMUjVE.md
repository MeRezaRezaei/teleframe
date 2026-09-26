# Subagent report `ses_f6504bdedffepUOhePo8XMUjVE`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Audit custom-request payback path (@general subagent)
- started: 2026-09-13T13:35:52Z
- messages: 22
- tokens in/out/reasoning: 133070/21000/0

---

Appended as `## A6 custom-request payback audit (2026-09-13)` to `docs/analysis/graphify/OPERATING_GAP_INVENTORY.md`. Findings below.

**(a) LIVE route + controller**
- `routes/web.php:373` `POST /request/reg` → `CustomRequestController@reg`; `:374` `ANY /post/request/reg/payback` → `CustomRequestController@payback`; both in the **`auth` middleware group** (web.php:365–393). `GET /request` (:355) → `index` (public).
- NOT noscrf; bank POST works because `'/post/request/reg/payback'` is CSRF-exempt (`VerifyCsrfToken.php:31`) and returns to the user's session-authenticated browser.

**(b) Behavior spec (payback, `CustomRequestController.php:111–285`)**
- **Params**: session `pgsl_cr_pricepay/username/refidWallet/comment/type/walletprice/walletmark/walletsingle`; gateway via `$reg->var_infor['coursesport']` (`information_setting` → `varibaleInformationMiddleware`), values `bahamta|saman`.
- **Branches**: wallet-only → `walletController::kasr` + RefNum race check; bahamta → `bahamtaController::verify()` (pay_pan/pay_ref); saman → `sbpay("11584453","6104320",…)::receiverParams(ResNum,RefNum,State,SecurePan,TRACENO,username)` with distinct `tekrari`/`RefNum تکراری` errors; combined → `check()` then `kasr()`; tekrari → idempotent success view, else final RefNum-dup check → **insert** `customrequests` row (price=500000, ss=`wittaaed`, jdate Asia/Tehran, key1=randcode(10)) → `createinput::sendtelmass` admin notify → **`redirect('/request?reg=ok')`** (no `/switch`). Failures → `view('auth.msg', noe=e)`.
- Amount policy: fixed 500K Toman (=5,000,000 Rial ×10 to gateway), wallet-partial/negative-balance-forced settlement.

**(c) DDL** (`manual_sql/2026_customrequests_table.sql`): `id` INT UNSIGNED PK; `username` VARCHAR(20) NOT NULL (key); `type` VARCHAR(30) NNULL; `comment` TEXT NNULL; `ss` VARCHAR(20) default `wittaaed` (key); `price` BIGINT UNSIGNED default 500000; `RefNum` VARCHAR(120) NNULL (indexed, **not unique** — dedup is app-level); `key1/adminnote/datefa/ip/created_at/updated_at` nullable. InnoDB/utf8mb4.

**(d) CLEAN verdict: GAP** — zero hits for CustomRequest/customrequest/pgsl_cr_*/crwd*/request-reg/ودیعه across app,routes,resources,database; no route, controller, model, migration, view (`custom.index` absent), no `manual_sql/` dir, no CSRF exemption. The regprice sibling IS ported (`PricingController@callback`, CLEAN:437), but this deposit path is wholly absent → cutover 404s a live money callback.

**(e) Helpers**: `walletController::cpu/kasr/check/tekrar` exist (DONE, non-static → port must use container instance); `LegacyInputService::htmlspecialchars` (RENAMED); `bahamtaController` exists but **pay() returns URL instead of redirect — behavioral trap**; `App\sbpayment` class ABSENT (CLEAN uses `PaymentService`); `createinput`→`LegacyInputService::randcode`+`TelegramNotifyService::sendMass`; `jdf`→`JalaliService`; `varibaleInformationMiddleware`/`auth.msg` present (DONE); `customrequest` model + `custom.index` view GAP.

**(f) Env keys**: method reads none (all hardcoded). Port needs only existing CLEAN keys — `SEP_MERCHANT_ID`, `SEP_CALLBACK_URL`, `BAHAMTA_API_KEY`, `SAMAN_PROXY_KEY` (all in `.env.example`); values are live secrets, absent from both checkouts.

A4's GAP label for this money path is **confirmed, not refuted**.
