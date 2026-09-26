# Subagent report `ses_f65c36f92ffePB9Y9db7c0EZMN`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Audit MOC completeness (@general subagent)
- started: 2026-09-13T10:07:35Z
- messages: 45
- tokens in/out/reasoning: 247685/41318/0

---

Audit complete. Here's the MOC coverage proof.

## (a) External call surface enumeration

Every external system the reachable business logic talks to, mapped to its transport and fixture:

| # | System | Call sites (app/) | Transport |
|---|--------|-------------------|-----------|
| S1 | Saman Bank proxy | `PaymentService::initiateSamanPayment` (bluepay_token.php), `verifySamanPayment` (shaparak.pubg-sell.ir/proxy.php) | `Http::` JSON/form |
| S2 | SMS: sms.ir SDK + internal proxy + telegram fallback | `SmsService::sendMessages/sendVerificationCode/sendMultiParamSms/sendFinancialNotification/getCredit` (api.sms.ir, `http://100.100.7.100:10449/proxy.php`, `MADELINE_URL`/api/sendMessage) | `Http::` |
| S3 | Telegram Bot API (MTProto-NG, HTTP) | 15 services: 14 `app/Services/Bot/*` + `TelegramNotifyService` | `Telegram\Bot\Api` SDK |
| S4 | MADELINE_URL sidecar | `MadeLine::UltimateFunction/After_Deal/SendMessage`, `Admin\NotificationController::sendPMSell` (pmBillToPay/saveandsendhi), `SmsService::sendViaTelegram` | `Http::` JSON |
| S5 | Translate: RapidAPI | `translateController::translate`, `OfferTranslationService` (via cpuController) → nlp-translation.p.rapidapi.com | `Http::` form |
| S6 | Translate: Google | `apitranslatelanguageController` → translate.googleapis.com (element.js + translate_a/t) | `Http::` |
| S7 | KYC bank lookup | `authuserController`/`KycGatewayService` → `100.100.7.100:10449/proxy.php?endpoint=*` + ehraz.io direct | `Http::` |
| S8 | Bahamta webpay | `bahamtaController::pay/verify` → webpay.bahamta.com | `Http::` GET |
| S9 | Hamster GamePromo | `GamePromoClient` (login-client/register-event/create-code) | `Http::` |
| S10 | Webshare proxy pool | `ProxyPool::refresh` (proxy.webshare.io) | `Http::` withToken |
| S11 | MahdNovin scrape | `MahdScrapeService::scrapeRange` (mahdroo.ir) | `Http::` |
| S12 | PayPal | `LaravelPayeerCheckoutController::handlePayment/backpaypalaport/checkpayments/paymentSuccess` | `Srmklive\PayPal` SDK (Guzzle) |
| S13 | Payeer SDK | `LaravelPayeerCheckoutController::index` | `Dipesh79\LaravelPayeerCheckout` SDK |
| S14 | YouTube upload | `Admin\NotificationController::sendPMSell` sendyoutube branch | `Dawson\Youtube` facade (Google client) |
| s1-s14 | out-of-scope surfaces (dead in this checkout) | Rubika raw-curl, danog MadelineProto, Shetabit multipay, typa_root | — |

## (b) Gap table (system → MOC preset → per-test fake → status)

| System | MOC/base fake | Per-test fake | Covered |
|--------|--------------|---------------|---------|
| S1 Saman | `fakeSamanProxy()` (+`PaymentGatewayResponseFactory` saman bodies) | `SamanProxyParityTest` (Http::fake numeric/500), `FinanceParityTest` | ✅ |
| S2 SMS | `fakeSmsIr()`, `SmsGateFake::forge()/for()` | `NotifyParityTest` (Http::fake + assertSent), `SendSmsJobTest`, `AdminParityTest` rowaccount | ✅ |
| S3 Telegram Bot | `TelegramApiFake::blank()/withQueueOfUpdates/recordingSend` | `BotServiceFullBehaviorTest`, `TelegramNotifyParityTest` (FakeTelegramApi) | ✅ |
| S4 MADELINE | `fakeMadeline()` | `TelegramAutomationTest` (Ultimate/After_Deal/SendMessage/auth-reject), `NotifyParityTest` financial, `AdminParityTest` rowbuytel/pmbilltopay | ✅ |
| S5 RapidAPI | `fakeRapidApiTranslate()` | `NotifyParityTest` (3 translate tests), `OfferTranslationService` path | ✅ |
| S6 Google translate | `fakeGoogleTranslate()` (tk snapshot preserved) | `NotifyParityTest` (flow + 4 tk vectors) | ✅ |
| S7 KYC | `fakeKycProxy()` | `KycGatewayTest` (4), `KycSubmissionTest` (controller mock), `FinanceParityTest` (proxy+direct) | ✅ |
| S8 Bahamta | `fakeBahamta()` (+factory) | `BahamtaGatewayTest` (pay/verify success+fail) | ✅ |
| S9 GamePromo | `fakeGamePromo()` | `HamsterParityTest` (single-path + farming loop) | ✅ |
| S10 Webshare | (none) | `HamsterParityTest::test_proxy_pool_refresh...` (Http::fake callback + key assertions) | ✅ (inline only) |
| S11 MahdNovin | `fakeScrapeTarget()` | `ScrapeParityTest` (scrapeRange, dedupe, quirks) | ✅ |
| S12 PayPal | `PaymentGatewayResponseFactory` paypal bodies | `InternationalPaymentTest` (Mockery overload, @runInSeparateProcess) | ✅ (routes are commented out; overload when route uncommented) |
| S13 Payeer | factory `payeerSignedPayload/Success/Failure` | `InternationalPaymentTest::test_payeer_success...` (signature verified, DB-absent quirk) note: `index()` returns `redirect('/')` at line 140 → SDK call unreachable | ✅/dead |
| S14 YouTube | **none** | **none** | ❌ **GAP** |

**Per-preset matching semantics verified:** first-match-wins accumulates; `fakeAllGateways()` installs specifics first then `'*'` fallback (HttpFakeKit.php:21-25, 323-336) — correct.

## (c) Hard gaps (no mock anywhere)

1. **S14 YouTube — `\Dawson\Youtube\Facades\Youtube::upload()`** (NotificationController.php:190-201). Package `dawson/youtube` is installed and facade registered in config/app.php, so `class_exists` is always true in tests. This is the **only genuinely unmocked live external call**: no preset, no overload, zero tests touch `Youtube`. Triggered via admin POST `.sendpmsell` with `noevalsend == 'sendyoutube'`. Its Google-client HTTP cannot be intercepted by `Http::fake`.
2. **Webshare (S10)** has no named preset (only inline `Http::fake` in HamsterParityTest). Not a hard gap functionally, but `fakeAllGateways()` will not hermetic the webshare call on its own.
3. **Dead-but-broken**: `MadeLine::ReportTest` (MadeLine.php:848-852) references `$M->ReportToAdmins()` with `$M` never assigned and line 850 commented — would fatal if hit; `MadeLineProto` imports `danog\MadelineProto\API` which is **not in composer.json** (any `new API()` fatals). All its callers are commented out → not a live surface, but the Route stubs (web.php:479-486) still point at them.
4. **SMS telegram fallback (S2)**: only the `/api/sendMessage` path is frozen/asserted; the `/api/message` fallback (sendViaTelegram) is exercised in `NotifyParityTest::test_send_financial_notification_billsell...` but **not** covered in the dormant-jobs test.

## (d) Recommended fixes per hard gap
- **S14 YouTube**: add `Youtube` to a mocked-bound service in tests (intercept via `Mockery::mock('overload:\Dawson\Youtube\Facades\Youtube')` + `shouldReceive('upload')`), or inject a `class_exists→harmless-noop` for the admin route; add an AdminParityTest coverage for the sendyoutube branch (currently only branch-count asserted).
- **S10 Webshare**: add `fakeWebshare()` preset (proxy.webshare.io) and include it in `fakeAllGateways()` so the blanket hermetic preset list is exhaustive.
- **Dead routed stubs**: comment out route group web.php:479-486 (or remove) so broken MadelineProto handlers are unreachable; remove the `danog\MadelineProto\API` import or add the package to composer if those features are intended.
- **Keep parity tests blocked on real SDKs**: PayPal/Payeer only overloaded when route exists; already safely guarded — leave.

## (e) Verdict
**MOC is complete and hermetic for all 11 reachable external systems (S1–S11), with exactly one live-network hard gap: S14 YouTube upload** (only via admin `sendyoutube`; no fake anywhere). `fakeAllGateways()` + the per-section fakes prove "no mock gap" for `Http::`-backed transports. PGW-partner, Bnpl, Shetabit-registry, typa_root, and Rubika are **not** reachable in this checkout (verified absent/commented), so their absence is NOT a MOC gap — flag them in the audit as ruled-out, not omitted. Webhare lacks a named preset (inline-only) and YouTube lacks any mock: those are the actionable items.
