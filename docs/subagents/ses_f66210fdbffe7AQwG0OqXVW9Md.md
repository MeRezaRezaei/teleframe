# Subagent report `ses_f66210fdbffe7AQwG0OqXVW9Md`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Inventory tests and mocks (@explore subagent)
- started: 2026-09-13T08:25:19Z
- messages: 46
- tokens in/out/reasoning: 112081/37490/0

---

All data gathered. Here is the full inventory report.

---

# pubg-sell.ir — Test Coverage Inventory Report

**Branch:** `refactor/inner-laravel-clean` @ `1f9d0988` — read-only audit, no files modified.

---

## 1. TEST SUITE STRUCTURE

### Test harness files (non-test support)

| File | Purpose |
|---|---|
| `tests/TestCase.php` | Base harness for legacy-connection tests. Re-points `pubg_sell_clean` to a per-PID file-backed sqlite and migrates the clean schema once per process (`setUp`, lines 59-86). Replaces `database.default` philosophy: legacy tables run on `:memory:` sqlite from phpunit.xml. |
| `tests/CleanTestCase.php` | Harness for clean-layer (P3) tests — `migrate:fresh` of `database/migrations` per class onto `pubg_sell_clean` file sqlite (lines 24-35). |
| `tests/CreatesApplication.php` | Standard Laravel app-boot trait. |
| `tests/DuskTestCase.php` | Laravel Dusk/WebDriver harness (`tests/Browser` suite; not in default `phpunit.xml`). |
| `tests/bootstrap_fadmin.php` / `tests/bootstrap_worktree_autoload.php` | Worktree-safe autoload rebasing for parallel lane worktrees (shared `vendor/`). |
| `tests/Browser/Pages/Page.php`, `HomePage.php`, `ExampleTest.php` | Dusk page objects + 1 smoke test (not part of default suite). |

### Total test methods: **461** (Unit 194 + Feature 266 + Browser 1)

### Suite naming families in filenames

- **`*Parity*` (23 Feature files)** — Lane A-G behavior-freezing suites that pin refactored code to the legacy/live behavior (Lane A site-settings, B cpu, C notify, D storefront, E finance, F admin, G hamster, plus L2/L3/L4 ports).
- **`*Clean*` (8 Unit files)** — clean-schema (P3) domain gate tests (`AuthClean`, `ContentClean`, `TournamentClean`, `P3OrderClean`, `P3PaymentClean`, `P3WalletClean`, `UcCourseClean`, `CleanSchemaNaming`).
- **`` P3*Api `` (`6 Unit files`)** — P3 model query-surface tests (`P3BotApi`, `P3ContentApi`, `P3FollowUpApi`, `P3MarketplaceApi`, `P3PaymentApi`, `P3TournamentApi`).
- **`*Router*` (2 files)** — `PaymentRouterTest`, `BotInviteRoutingTest`.

### Unit suite (23 files — 194 tests)

| File (# tests) | What it covers |
|---|---|
| `tests/Unit/P3TournamentApiTest.php` (22) | P3 query surface: tournament scopes (upcoming/live/finished/registration), matches, participants, UC products, courses, course purchases. |
| `tests/Unit/P3ContentApiTest.php` (20) | P3 CMS query API: settings `valueOf`/`bySection`/`informationSettings`, pages, nav, sliders, tags, cms_admin. |
| `tests/Unit/P3FollowUpApiTest.php` (14) | P3 follow-up queries: wallet transactions, discount codes, en-* CMS (nav/page/slider/tag/zir-nav), visitors, admin logs, ip_blocks, visitor metrics. |
| `tests/Unit/P3BotApiTest.php` (12) | P3 bot surface: bot users, subgroups, offers, messages, DM states, group chats, bot settings. |
| `tests/Unit/ContentCleanTest.php` (11) | P3 `InformationSetting` cutover: 21 legacy columns, `bySectionCasted()` typing, admin cell update, section isolation, null preservation, delete. |
| `tests/Unit/TournamentCleanTest.php` (11) | `TournamentService`: team registration media, Instagram participants claim with codes, setting counters. |
| `tests/Unit/P3OrderCleanTest.php` (11) | `OrderService` on clean schema: base price (fa/pubgen), discount codes, VAT, vaseteh fee, presoff, fulfillment guards, session clear. |
| `tests/Unit/P3MarketplaceApiTest.php` (11) | P3 marketplace queries: users/top sellers, listings (active/pinned/popular), purchases, comments, referrals, reg prices. |
| `tests/Unit/P3PaymentApiTest.php` (10) | P3 payment queries: sb_payments, gateway transactions + logs, receipts, pgw partner/payment/settlement. |
| `tests/Unit/AuthCleanTest.php` (9) | P3 `User` auth domain: clean defaults, auto-register, OTP hash update, barcode increment, gift flip, AdminLog write shape, IpBlock state machine. |
| `tests/Unit/P3WalletCleanTest.php` (8) | `WalletService`: credit/debit, deposit processing (immediate/pending), balance/history/summary. |
| `tests/Unit/P3PaymentCleanTest.php` (7) | `PaymentService::initiateSamanPayment`/`verify` against P3 `SBPayment`: pending record, verify statuses, duplicate rejection, reservation uniqueness. |
| `tests/Unit/ModelRelationTest.php` (6) | Eloquent relations resolve: Buy↔Clash↔User, scopes (active/pinned/vip/ordered), BotUser relations. |
| `tests/Unit/CleanSchemaNamingTest.php` (5) | Naming guards: no legacy-leaked columns (ref_num, kindof…), Laravel plural snake_case, table counts, live-absent tables exist. |
| `tests/Unit/WalletControllerTest.php` (5) | `walletController::cpu` add/subtract balance, `kasr` finalize/double-spend guard/authorization. |
| `tests/Unit/UcCourseCleanTest.php` (15) | `UCService` price & daily limits (60-UC math) + `CourseService` purchase ownership/fulfillment on clean schema. |
| `tests/Unit/KycGatewayTest.php` (4) | `KycGatewayService` payloads/responses: card-to-iban, national-with-mobile, card-info, direct API mode — via `Http::fake`. |
| `tests/Unit/UcServiceConfigTest.php` (4) | `config('site.uc.maneguc_csv')` resolution vs `varInfor` fallback precedence. |
| `tests/Unit/InputSanitizerTest.php` (3) | Persian→English digit conversion, `randcode`, `porsel` codes. |
| `tests/Unit/ConfigTest.php` (2) | Config secrets accessible; canonical keys exist without live values. |
| `tests/Unit/EnvContractTest.php` (2) | Every config env key is documented in `.env.example`; no duplicate keys. |
| `tests/Unit/SchemaAsUsedGapClosureTest.php` (1) | Machine gate: all live-code-touched columns exist in clean schema (per `docs/p3-schema-as-used.md`). |
| `tests/Unit/P3FactoryTest.php` (1) | All 29 factories create successfully on clean schema. |

### Feature suite (39 files — 266 tests)

| File (# tests) | What it covers |
|---|---|
| `tests/Feature/BotSupportServiceTest.php` (36, `@test`) | BotSupportService: container resolvability, `Api` retrieval, 14 service getters, `routeCommand` routing to all sub-services, user state, `handleUpdate` (messages + callbacks), admin/buy/sell action dispatch, `broadcast`, `getBotStats`. Fakes `Telegram\Bot\Api` in `setUp`. |
| `tests/Feature/AdminParityTest.php` (21) | Lane F admin panel parity: frozen `triggerMadeline` byte-identity, `sendpmsell` row branches (account/online/video/buytel), `updateUCStatus` senduc/reject/refund, login cookies, logsadmin JSON, dispatcher thinness. |
| `tests/Feature/NotifyParityTest.php` (20) | Lane C notify+translate: SMS.ir→proxy→telegram fallback order, targoman legacy joins/replace, financial-notification channel map, token service + google-translate tk vectors, rapidapi translate. |
| `tests/Feature/CpuSplitParityTest.php` (20, `@test`) | Lane B cpu split: sitemap XML snapshot, watermark image snapshot, SMS-bulk delegation (no raw curl), login helpers + loginuser OTP flow. |
| `tests/Feature/AdminFinancialServiceTest.php` (20, `@test`) | Admin wallet ops: creditUser, gifttoall flag, cash/refid flows, settlement delegation against clean `wallet_transactions`. |
| `tests/Feature/FinanceParityTest.php` (13, `@test`) | Lane E finance: wallet transaction linkage, legacy HMAC signature, settlement consumption, KYC proxy transport, `PaymentService` implements gateway interface. |
| `tests/Feature/StorefrontParityTest.php` (10) | Lane D storefront: buy/clan/callof/channelpage/sold/index rendering, is_pin preservation, sellpost→finalize→promote lifecycle (mocked collaborators). |
| `tests/Feature/HamsterParityTest.php` (10) | hamster promo: gamepromo client proxy modes, register-event dup quirk, code claiming x1/x4 snapshot, proxy pool refresh/rotation, proxy fallbacks. |
| `tests/Feature/LegacyCmsParityTest.php` (10) | L4 port of 9 missing 19MW CMS methods to `AdminPanelController` (forgetMe, sendPMSell, pmBillToPay, changeCoursesUC, autoRegisterUser, manageUserVerification…). |
| `tests/Feature/ScrapeParityTest.php` (7) | `MahdScrapeService`: link extraction selectors, dedupe, list pagination, detail quirks, range-save via `Http::fake`. |
| `tests/Feature/SiteSettingsParityTest.php` (7, `@test`) | Lane A: 303-key defaults snapshot, `getinformationallsite` dictionary merge (fa/en-us), DB overrides, chooseoffer texts, fallback record. |
| `tests/Feature/IpBlockParityTest.php` (5) | P3 `IpBlockService` parity: wait ladder, expiry re-open, login die preservation, unblock. |
| `tests/Feature/MergeSmokePathsTest.php` (5, `@test`) | Cross-lane E2E smoke: buy page, sell-post, wallet logs, admin login, sms verify routes dispatch without 5xx. |
| `tests/Feature/AccountPurchaseTest.php` (3) | P3 buyback fulfillment: already-sold guard, signature mismatch, successful purchase → `P3\Purchase` row. |
| `tests/Feature/BahamtaGatewayTest.php` (3) | bahamta gateway pay/verify success & failure via `Http::fake`. |
| `tests/Feature/BotInviteParityTest.php` (3) | L3.2 referral invite parity with legacy `start.php`-equivalent DB writes. |
| `tests/Feature/BotInviteRoutingTest.php` (3) | `routeCommand` start/joinChannel referral writes; Telegram `Api` mocked to avoid CommandBus fatals. |
| `tests/Feature/HamsterKeyTest.php` (4) | hamster-key storefront: code claim with coins, rate limit on code post. |
| `tests/Feature/JalaliParityTest.php` (3, `@test`) | `jdate` vectors, empty-timestamp-now behavior, conversion helpers. |
| `tests/Feature/LeaderboardTest.php` (4) | buyers/sellers/wallet leaderboards + date filtering. |
| `tests/Feature/ListingCaptionParityTest.php` (4) | L2.3f caption builder: dollar block, eitaa branches, price 000-quirk, pubg/callof channel tables. |
| `tests/Feature/ListingPostParityTest.php` (4) | L2.3 post builder: get/getrow/sendtelmass2/video payload parity. |
| `tests/Feature/ListingTelegramParityTest.php` (3) | New-post message-id writes, vip threshold, sold suffix, noneimage noop. |
| `tests/Feature/LiveBackendParityTest.php` (4) | MadeLine backend: generous timeouts, after/before-deal message wrapping, no undefined `m_reporter`. |
| `tests/Feature/TelegramAutomationTest.php` (4) | Madeline HTTP automation: after-deal group close, uc-charge payload, invalid auth no API call, before-deal payload. |
| `tests/Feature/TelegramNotifyParityTest.php` (4) | Channel routing, sendChange target, sendMass robating writes. |
| `tests/Feature/PaymentRouterTest.php` (3) | `payController` connect (Saman form + cookies) & backpay success/failure with `PaymentService` mocked. |
| `tests/Feature/ReferralSystemTest.php` (3) | moaref commission + user association, cookie creation, registration code. |
| `tests/Feature/SamanProxyParityTest.php` (4, `@test`) | P3 `verifySamanPayment`: success, non-OK state, tekrari duplicate, bank-proxy failure — via `Http::fake`. |
| `tests/Feature/SystemUtilitiesTest.php` (3) | date helper real logic, ip-block check, sms send delegating to mocked `SmsService`. |
| `tests/Feature/BotInviteParityTest.php`, `KycSubmissionTest.php` (2) | KYC submission: invalid national code rejection, success path (mocks `authuserController::CardToIban`). |
| `tests/Feature/InternationalPaymentTest.php` (2) | PayPal create-order redirect (`overload:` mock), payeer success DB log. |
| `tests/Feature/NewTableMigrationsTest.php` (2) | Stuck-data tables exist with core columns/indexes; accept and read back rows. |
| `tests/Feature/LegacyBlockParityTest.php` (3, `@test`) | telegram env keys exist without live values, telapibot config quarantined, nginx/htaccess block legacy PHP. |
| `tests/Feature/LegacyInputParityTest.php` (4) | `converttoinit`, `htmlspecialchars`, label maps, `randcode` match legacy. |
| `tests/Feature/LivePushParityTest.php` (2) | Push campaign default shape; subscribe rejects invalid endpoint. |
| `tests/Feature/PresoffServiceTest.php` (3, `@test`) | presoff discount ladder math parity + listing service delegation. |
| `tests/Feature/PythonLogParityTest.php` (1) | python log stores request IP (not server superglobal). |
| `tests/Feature/LiveFrontendParityTest.php` (1) | `sell.js` noe10 price matches live. |
| `tests/Feature/LaneMockFactoryTest.php` (3) | Lane mock factories (`IpBlockFactory`, `InformationSettingFactory`, hamsterkey `Game/Code/UserCode`) produce schema-shaped rows; seeder runs clean. |
| `tests/Feature/AdminControllerSnapshotTest.php.bak` (disabled) | Snapshot test of `/admin/login` — **renamed `.bak`, excluded from suite** (leftover 1 MB snapshot in `__snapshots__/`). |

### Browser suite
- `tests/Browser/ExampleTest.php` (1) — Dusk `HomePage` smoke (needs `phpunit.dusk.xml` + webdriver; not in default suite).

---

## 2. MOCK INFRASTRUCTURE

### Laravel facade fakes

| Mechanism | Occurrences | What it fakes |
|---|---|---|
| `Http::fake` | **~50 call sites** (see breakdown) | Every outbound HTTP integration |
| `Http::fakeSequence` | **0** | — |
| `Queue::fake` / `Event::fake` / `Storage::fake` / `Mail::fake` / `Notification::fake` / `Bus::fake` / `Cache::fake` / `Redis::fake` | **0** (none anywhere in `tests/`) | — |

`Http::fake` call sites (file:line):
- `tests/Unit/KycGatewayTest.php:25,55,86,107` — KYC proxy endpoints (`v1/convert/card-to-iban`, `v1/match/national-with-mobile`, `v1/info/card-info`, direct API mode)
- `tests/Feature/AdminParityTest.php:200,223,237,251,265,290,306,324,342,362` — madeline/telegram/sms outbound callbacks in admin flows (`290` = blanket `'*' => Http::response('ok', 200)`)
- `tests/Feature/NotifyParityTest.php:60,82,106,126,167,198,215,230,243,261,270,286,307,321,334` — sms.ir / internal proxy / telegram / google endpoints for fallback-order tests (`106` = 500 "down")
- `tests/Feature/FinanceParityTest.php:174,216,235` — KYC bank proxy + saman bluepay proxy
- `tests/Feature/ScrapeParityTest.php:142,156` — mahdnovin scrape target pages
- `tests/Feature/BahamtaGatewayTest.php:21,60,104` — `webpay.bahamta.com` create_request / confirm_payment
- `tests/Feature/SamanProxyParityTest.php:24,65,87` — bank proxy returning `'150000'` / 500
- `tests/Feature/HamsterParityTest.php:179` (callable), `241,273,304` — `api.gamepromo.io` register-event/login/create-code + proxy modes
- `tests/Feature/TelegramAutomationTest.php:34,80,125,158` — `MADELINE_URL` `/api/sendMessage`
- `tests/Feature/AccountPurchaseTest.php:82,156` — bluepay/saman proxies during purchase
- `tests/Feature/MergeSmokePathsTest.php:40` — blanket fake for live gateways
- `tests/Feature/CpuSplitParityTest.php:205` — proves no raw `api.sms.ir` curl on bulk send

### Mockery usage (file:line)

| Location | Fakes | Technique |
|---|---|---|
| `tests/Feature/StorefrontParityTest.php:21,361,364-366,495-496` | `ListingService` (makePartial, stubs `processListingImages`), spies on `ListingTelegramService`/`TelegramNotifyService`, `SmsService` (`sendVerificationCode`→true), `PaymentService` (`initiateSamanPayment`→`<form>`) | `Mockery::mock` + `spy` + container `app()->instance()` |
| `tests/Feature/NotifyParityTest.php:16,85-86,50` | `Ipe\Sdk\SmsIrService` SDK + `$sdkResult` (`isSuccessful`/`verifySend`) | `Mockery::mock` + `Mockery::close()` |
| `tests/Feature/CpuSplitParityTest.php:24,207,402-410` | `SmsService` (`sendMessages`, `sendVerificationCode`), `IpBlockService` (`check`→false), `LegacyInputService` (`randcode` sequence) | `Mockery::mock` + `app()->instance()` |
| `tests/Feature/BotSupportServiceTest.php:21,33,41` | `\Telegram\Bot\Api` bound in container in `setUp` (36 tests run against it) | `Mockery::mock` + `instance()` |
| `tests/Feature/BotInviteRoutingTest.php:13,90,80` | `Telegram\Bot\Api` — avoids SDK CommandBus singleton fatals | `Mockery::mock` + `instance()` |
| `tests/Feature/KycSubmissionTest.php:10,39` | `authuserController::class` partial (`CardToIban` → IbanInfo object) | `Mockery::mock` |
| `tests/Feature/InternationalPaymentTest.php:7,29` | `Srmklive\PayPal\Services\PayPal` via `Mockery::mock('overload:…')` with `@preserveGlobalState disabled` (setApiCredentials/getAccessToken/createOrder) | overload mock |
| `tests/Feature/SystemUtilitiesTest.php:20` | `SmsService::sendMessages` | `$this->mock()` |
| `tests/Feature/PaymentRouterTest.php:18,41,73` | `PaymentService::initiateSamanPayment` / `verify` | `$this->mock()` |
| `tests/Feature/ReferralSystemTest.php:92` | `walletController::cpuadmin` (prevents P3\User MySQL bridge) | `$this->mock()` |
| `tests/Unit/KycGatewayTest.php` | — (uses `Http::fake` responses, not Mockery) | |

### Custom fakes / stubs / providers
- **No `*Fake*`/`*Stub*` classes exist in `tests/`** (filename search: 0 hits). "Lane mock factories" (`tests/Feature/LaneMockFactoryTest.php`) are **schema-shape model factories**, not system mocks.
- **No mock/test service provider** in `app/Providers/`. The only test-aware provider logic is `app/Providers/AppServiceProvider.php:33-35` (remaps `mysqluser_hamster_key` connection to sqlite when `runningUnitTests()`).
- Fixture files: `tests/Fixtures/cpu/sitemap-snapshot-example.test.xml` (byte-exact sitemap oracle), `tests/Feature/fixtures/triggerMadeline_body.txt` (byte-identity body), `tests/Feature/__snapshots__/site_settings_defaults.php` (303-key defaults), plus a stale 1 MB admin snapshot for the disabled `.bak` test.
- Translator stub: `tests/Feature/ListingCaptionParityTest.php:13` stubs the translator as identity (docblock claim) so RapidAPI is never hit.

---

## 3. EXTERNAL DEPENDENCIES TO BE MOCKED (app surface)

### 3.1 Payment gateways

| Service / controller | File | External system | Already mocked? |
|---|---|---|---|
| `PaymentService::initiateSamanPayment` / `verify` (`PaymentGatewayInterface`) | `app/Services/PaymentService.php:12,33-180` | Saman Bank via SEP proxy `https://shaparak.pubg-sell.ir/proxy.php` + `bluepay_token.php` (`Http::withoutVerifying()->post`, lines 128, 178); **hardcoded test-grade merchantID `11584453`/password `6104320` at lines 12-13** | ✅ `P3PaymentCleanTest`, `SamanProxyParityTest`, `PaymentRouterTest`, `FinanceParityTest`, `StorefrontParityTest` |
| `bahamtaController` | `app/Http/Controllers/bahamtaController.php:11-12,23,52` | `https://webpay.bahamta.com/api/create_request` + `/confirm_payment` (legacy `sbpayments` table) | ✅ `BahamtaGatewayTest` |
| `LaravelPayeerCheckoutController` | `app/Http/Controllers/LaravelPayeerCheckoutController.php:29-59,141,166` | `srmklive/paypal` `PayPalClient` (createOrder/getAccessToken) + `Dipesh79\LaravelPayeerCheckout` + payeer signature check | ⚠️ PayPal overload-mocked (`InternationalPaymentTest:29`); **payeer SDK + payeer signature NOT tested** (routes commented out, `routes/web.php:142-154`) |
| `DepositService` (gateway A dispatch) | `app/Services/DepositService.php:52-96` | branches `Aportaway` saman/bahamta/payeer | ⚠️ partial (via gateway tests above) |
| `ListingService::initiateGatewayPayment` | `app/Services/ListingService.php:320-336` | `portfarei` → bahamta or payeer (`paypalsell`) | ⚠️ partial (StorefrontParity covers saman path) |
| Shetabit multipay drivers (config-dormant) | `config/payment.php` — 17 drivers (asanpardakht, behpardakht, idpay, irankish, nextpay, parsian, pasargad, payir, paypal, payping, paystar, poolam, sadad, **saman**, yekpay, zarinpal, zibal) | — | ❌ **Not exercised anywhere in app code or tests** (registry only) |
| `Enums\PaymentMethod` (saman/wallet/payeer/gateway) | `app/Enums/PaymentMethod.php` | — | ⚠️ used in tests |
| PGW partner gateway tables | `app/Models/P3/PgwPartner|PgwPayment|PgwSettlement.php` | partner payment gateway (legacy `pgwPartner` controller per graph) | ❌ **Query-API only tested; no producer/service tests** |
| Legacy ledger | `app/Models/{sbpayment,payeerpay,gateway_transaction,gateway_transactions_log}.php` | — | ⚠️ bahamta path only |

### 3.2 KYC / bank info
- `app/Services/KycGatewayService.php:43-88` — proxy transport + direct JSON transport (`Http::withoutVerifying`). ✅ `KycGatewayTest`, `FinanceParityTest`, `KycSubmissionTest` (CardToIban mocked at controller level).

### 3.3 SMS (sms.ir)
- `app/Services/SmsService.php` — `Ipe\Sdk\SmsIrService` SDK constructed when key present (lines 25-28, `config('secrets.sms_ir')`), falls back to internal proxy (`sms.pubg-sell.ir` / `100.100.7.100:10449`, lines 12-13), then Telegram (`MADELINE_URL /api/sendMessage`, line 218). `config/sms.php` templates/line_number. ✅ `NotifyParityTest` (mocks the SDK + fakes proxies), `CpuSplitParityTest`, `SystemUtilitiesTest` (delegation only). **`sendMessages` bulk path only asserted via delegation mock, not end-to-end.**
- `app/old_Jobs/SendSmsJob.php` — queued job; **no `Queue::fake` anywhere** → untested job behavior.

### 3.4 Telegram
- **Bot SDK (`irazasyed/telegram-bot-sdk`)**: `Telegram\Bot\Api` used by 15 `app/Services/Bot/*` services (`BotRegisterService.php:6` … `BotPaymentService.php:7`), `TelegramNotifyService.php:7`, `ListingTelegramService.php:7`, `ListingPostService.php:7`. ✅ `BotSupportServiceTest` + `BotInviteRoutingTest` mock `Api`; `StorefrontParityTest` spies services; `TelegramNotifyParityTest` covers routing logic. ⚠️ The 12 other `Bot*Service` classes (Ads, Admin, Contact, Help, Link, Lottery, Payment, Pubg, Score, Stats, Register, Offer) have **no dedicated suites** — only via `BotSupportServiceTest` routing assertions.
- **MadelineProto** (`danog\MadelineProto\API`): `app/MadeLine/MadeLineProto.php:15,69` — constructs real `API` with **MySQL settings + serialized session** (`storage/MadeLineSessions/Session/S.madeline`, lines 42-69); packaged in `app/Http/Controllers/MadeLine.php` with `Http::withHeaders` → `MADELINE_URL /api/message|/api/sendMessage` (lines 247, 831, 866). ⚠️ **`MadeLineProto` itself is never mocked** (would need a fake `API` class or session); only the HTTP sidecar calls are faked (`TelegramAutomationTest`) and timeouts asserted (`LiveBackendParityTest`).
- `Admin/NotificationController.php:184,254,259` — `MADELINE_URL` posts. ✅ covered by `AdminParityTest` `Http::fake`.

### 3.5 YouTube
- `Admin/NotificationController.php:192-195` — `Dawson\Youtube\Facades\Youtube::upload($url, …)` guarded by `class_exists`. ❌ **Not mocked/tested** (would need facade fake).

### 3.6 Rubika (messaging platform)
- `app/rubika/RubikaPHP.php:142-176` — **raw `curl_init`/`curl_exec`** to `https://getdcmess.iranlms.ir/` + `https://web.rubika.ir/...`. `app/Http/Controllers/rubikaController.php:12`. ❌ **Not interceptable by `Http::fake` (raw curl) and untested** — needs curl hijacking or transport refactor.
- `app/rubika/crypto.php` — AES-256-CBC helpers (pure PHP, testable).

### 3.7 Translation
- `app/Http/Controllers/translateController.php:23-26` — **RapidAPI** `nlp-translation.p.rapidapi.com` (`config('secrets.rapidapi')`); `:80` Google. ✅ `NotifyParityTest`.
- `app/Http/Controllers/apitranslatelanguageController.php:33-39,168-170` — **Google Translate** `translate_a/t` + tk generator (`element.js`); `:165` file cache. ✅ `NotifyParityTest` (tk vectors + flow); ⚠️ `file_get_contents` cache line untested.
- `app/Services/TranslationService.php:22,48`, `OfferTranslationService.php`, `GoogleTranslateTokenGenerator.php` — ✅ `NotifyParityTest`.

### 3.8 Scraping / promo / proxies
- `app/Services/MahdScrapeService.php:45` — `Http::get` scrape target. ✅ `ScrapeParityTest`.
- `app/Services/GamePromoClient.php:15,39-50` — `https://api.gamepromo.io` hamster; ✅ `HamsterParityTest`.
- `app/Services/ProxyPool.php:27,60` — **Webshare** `Http::withToken` proxy API. ✅ `HamsterParityTest`.
- `app/Services/PromoService.php`, `HamsterResponseService.php` — ✅ via `HamsterParityTest`/`HamsterKeyTest`.

### 3.9 Store verification / JWT / ECDSA (typa_root)
- **Not in the current `app/`** — these live only in the legacy worktree `legacy-live-2026-09-09`:
  - `typa_root/lib/sign.php` — **ECDSA-SHA256** entitlement signing (`build_entitlement_payload`, `sign_payload`) for the Android app.
  - `typa_root/lib/jwt.php` — **HS256 JWT** (`jwt_hs_encode`) for Cafe Bazaar dynamic discount.
  - `typa_root/public/api/v1/bazaar/discount.php` — bazaar discount endpoint.
  - `typa_root/lib/entitlements.php` — `active_skus_for_device()`, `grant_purchase()` (graph nodes).
  ❌ **No PHPUnit coverage exists for any of it** (outside `app/`, inside a separate worktree). Bazaar/Myket/Google-Play verification has **no current-app code path**.

### 3.10 Raw transport (NOT Http::fake-interceptable) — highest mock risk
- `app/rubika/RubikaPHP.php:142,176` — raw curl.
- `app/MadeLine/MadeLineProto.php:69` — `danog\MadelineProto\API` with MySQL + session file.
- `app/Http/Controllers/apitranslatelanguageController.php:165` — `file_get_contents` cache reads.
- `app/Services/SmsService.php` — the `Ipe\Sdk` SDK (third-party class; only `NotifyParityTest` mocks it).
- `app/Services/CourseService.php:95` — `fopen` for streamMedia (local file, not external).

---

## 4. COVERAGE TOOLING

| Check | Result |
|---|---|
| `composer.json` phpunit | `phpunit/phpunit: ^9.5.10` → installed **PHPUnit 9.6.36** |
| `composer.json` mockery | `mockery/mockery: ^1.4.4` (present, used heavily) |
| `composer.json` coverage driver | none declared (no pcov package) |
| PHP | **PHP 8.3.33** (cli, NTS) |
| `php -m` | **xdebug: YES, pcov: NO** |
| xdebug mode | `xdebug.mode` **unset** (default) → coverage NOT active unless `XDEBUG_MODE=coverage` is exported |
| `phpunit.xml` coverage section | ✅ `<coverage processUncoveredFiles="true"><include><directory suffix=".php">./app</directory></include></coverage>` — whitelist covers **all of `app/`**; no `<report>` configured (reports need `--coverage-*` flags on CLI) |

**Implication:** the coverage config is ready at the XML level; `vendor/bin/phpunit --coverage-text` will work if run with `XDEBUG_MODE=coverage` (or xdebug.mode set in ini). Test env (phpunit.xml): sqlite `:memory:` + `pubg_sell_clean` file sqlite, sync queue, array mail/cache/session, `BCRYPT_ROUNDS=4`, group `legacy-die-flow` excluded.

---

## 5. EXISTING INVENTORY DOCS

| Doc (main checkout) | One-liner |
|---|---|
| `docs/APP-OVERVIEW.md` (194 L) | Product newcomer overview; names sources of truth (`routes/web.php`, `p3-domain-map`, `MASTER-INVENTORY`, `CONTROLLER_ANALYSIS`). |
| `docs/CONTROLLER_ANALYSIS.md` | Controller-by-controller inventory/analysis (legacy surface). |
| `docs/FLOWS.md` (270 L) | Canonical money/user-critical flows: purchase, payment, referral, bot-webhook, listing lifecycle. |
| `docs/database/ERD.md` (671 L) | ERD of clean `pubg_sell_clean` schema (80 tables, 45 P3 models, enum semantics). |
| `docs/p3-verify/MASTER-INVENTORY.md` (168 L) | Definitive inventory of the 66-table fresh-suite migration set with per-table source mappings. |
| `docs/p3-verify/payment-gateway.md` (193 L) | Payment/gateway schema verdict — Saman writes clean `sb_payments` vs bahamta writes legacy `sbpayments`; missing columns noted. |
| `docs/analysis/graphify/LEGACY_BUSINESS_LOGIC.md` (102 L) | Ground-truth business-logic extraction from the legacy graph (3813 nodes/410 communities; invariants traceable to graph nodes). |
| `docs/project_brain/TEST_GATE.md` | Suite gate authority: `php artisan test` PASS, 17 parity suites, route-list line count, elimination proofs. |
| `docs/project_brain/TEST_STANDARDS.md` (52 L) | Testing methodology: Feature (controller/DB, RefreshDatabase + external API mocks) vs Unit (pure logic) categories. |
| `docs/project_brain/plans/2026-09-09-live-parity-comparison-and-test-coverage.md` | Plan doc covering live parity comparison + test coverage effort. |
| `docs/project_brain/plans/2026-09-09-test-gap-matrix.md` | Test-gap matrix plan (P0/P1/P2 gates). |
| `docs/project_brain/SERVICE_CALL_DOCS.md`, `docs/ARCHITECTURE_SYNTHESIS.md`, `RISK_REGISTER.md` | Service-call documentation and architecture synthesis supporting inventory. |
| `docs/p3-design.md`, `docs/p3-domain-map.md`, `docs/p3-schema-as-used.md` | P3 clean-schema design, domain map, and schema-as-used column source. |

**Not in main checkout (legacy worktree only):** `docs/ai-nuances.md`, `docs/partner-gateway.md`, `ai-global.md`, `ai-playbook.md`, `ai-pricebook.md` — they live in `/home/me/Documents/projects/pubg-sell.ir.worktrees/legacy-live-2026-09-09/docs/`.

---

## 6. LEGACY GRAPHIFY GRAPH (`legacy-live-2026-09-09/graphify-out/GRAPH_REPORT.md`)

**Graph:** 3,813 nodes · 8,148 edges · 410 communities (83 shown, 129 thin omitted); 82% EXTRACTED / 18% INFERRED (1,484 edges, avg confidence 0.85). Built from commit `e603b3c5`.

**God nodes (most connected — the "hub" abstractions):**
1. `db()` — **356 edges** (legacy `typa_root/lib/db.php` PDO helper; cross-community bridge with betweenness 0.193)
2. `TgBot` — 204 edges (bot framework layer)
3. `createinput` — 167 edges (shared legacy request/input helper)
4. `adminController` — 144 edges (the old monolithic admin)
5. `clash` — 131 (listing model)
6. `BotSupport` — 128 + 110 (bot dispatcher)
7. `User` — 117
8. `DmState` — 102 (bot DM state machine)
9. `walletController` — 82

**Surprising connections (INFERRED):**
- `up()` (Laravel migration `2026_06_11_000000`) `--calls--> db()` from `typa_root/lib/db.php` — i.e. the **Laravel migration and the legacy PHP db helper got linked**
- `mark_payment()` (typa_root `public/api/v1/pay/callback.php`) → `db()`
- `active_skus_for_device()` (typa_root `lib/entitlements.php`) → `db()`
- `grant_purchase()` (typa_root `lib/entitlements.php`) → `db()` — entitlements + payments both route through the raw helper
- Root `docker-compose.yml` → docker/dev compose refs

**Hyperedges (group relationships):**
- AdGuard Ad Review Pipeline (docs + 8 service nodes)
- Partner Gateway Payment Flow (pgw_create/back/status/api_key/shaparak/payments)
- UC Stale Order Cancellation Flow (UcStaleService, cancel command, pending query)
- Dev & Live docker-compose configuration clusters
- AI System Documentation (ai-global/nuances/playbook/pricebook)

**Notable communities relevant to test coverage planning:** `BaseDriver` (DigipayDriver, SnappPayDriver, TaraDriver, TorobPayDriver), `BnplGateway`, `PaymentService`, `SmsService`, `MadeLineProto`, `PartnerGatewayController`, `LaravelPayeerCheckoutController`, `jwt.php`, `pgwPartner`, `sbpayment`, `WcMatch` (World Cup 2026 subsystem), `AiResponder`/`ClaudeSubscription`, `AdGuard`.

**Knowledge gaps / risks for parity work:** 218 isolated nodes (≤1 connection); `db()` has **351 inferred edges** and `TgBot` has **159** — flagged by the report itself as "model-reasoned connections that need verification". No import cycles.

---

## Key Takeaways for the "Full Business Logic Automated Test Coverage" Effort

1. **Strong existing skeleton:** 461 tests across 23 Unit + 39 Feature files, with 23 `*Parity*` suites freezing lane behavior — the pattern to extend is well established.
2. **Mocking is `Http::fake`-centric (Laravel facades) + Mockery.** No queue/event/mail/storage/notification fakes exist, and the *only* `overload:` mock is PayPal. Anything using **raw curl** (`RubikaPHP`), the **MadelineProto `API` object**, the **`Ipe\Sdk` SMS SDK**, or **`dawson/youtube` facade** needs new mock strategy (interface fakes, partial mocks, or `Class::exists` handling).
3. **Biggest uncovered surfaces:** Payeer SDK + signature verification, the 17 dormant Shetabit multipay drivers, all 14 `Bot*Service` classes beyond routing, `MadeLineProto` internals, Rubika, YouTube upload (`Admin/NotificationController:192`), pgw partner write paths, `SendSmsJob` (no `Queue::fake`), and the entire `typa_root` ECDSA/JWT entitlement + bazaar discount surface (outside `app/`).
4. **Coverage is a command away but not currently aggregated:** `phpunit.xml` already whitelists `./app` with `processUncoveredFiles`; just needs `XDEBUG_MODE=coverage` (Xdebug present, pcov absent, mode currently unset).
5. **Existing inventory docs to reuse as the source of truth:** `docs/FLOWS.md`, `docs/p3-verify/MASTER-INVENTORY.md`, `docs/p3-verify/payment-gateway.md`, `docs/database/ERD.md`, `docs/project_brain/TEST_STANDARDS.md` + the two coverage plan docs, and `docs/analysis/graphify/LEGACY_BUSINESS_LOGIC.md` for legacy invariants.
