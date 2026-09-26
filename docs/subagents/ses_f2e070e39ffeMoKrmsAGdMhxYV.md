# Subagent report `ses_f2e070e39ffeMoKrmsAGdMhxYV`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e0836ecffeSUC1pBaiOLNVRf`
- title: Analyze helpers/Bnpl/MadeLine/Support diff (@general subagent)
- started: 2026-09-24T05:52:28Z
- messages: 20
- tokens in/out/reasoning: 59930/14437/0

---

# LEGACY STANDALONE → REFACTORED PARITY REPORT (Subagent scope: standalone helpers + Bnpl/MadeLine/Support/Exceptions/Providers/rubika)

## STANDALONE HELPERS
| Legacy path:line | What it does | Main functional status |
|---|---|---|
| createinput.php:19 (1193 ln) | Input/normalize/label/form helpers + tg-broadcast (`converttoinit`, `normalizePhone`, `getinfor`, `get`, `randcode`, `apitel`, `ipblockcheck`, `telgram*`, `getrow`, `sendtelmass`) | PORTED → LegacyInputService.php:12-170, LegacyFormService.php:12, Phone.php:25/45, ListingPostService.php:13, ListingTelegramService.php:10, ListingCaptionService.php:6, TelegramNotifyService.php:31/42/87. `sendpmtoalluserbot` (L:376) NOT PORTED (0 refs in M) |
| sbpayment.php:18 | Saman SEP client: proxy-verify, BluePay token, payctx session+Cache snapshot, reverse/lastCheck | PORTED (partial) → PaymentService.php:13 (`initiateSamanPayment`:40, `verifySamanPayment`:85, `initiateBluePay`:145, `generateSamanForm`:182, `callBankVerifyProxy`:196). reverseTrans/lastCheck (L:269,463) NOT PORTED; payctx write (L:501-510) absent from PaymentService — preserved only via RestorePayContext.php:38,49 + BnplGateway.php:213-215 |
| sbpayment2.php:28 | mysqli Saman client (Guzzle proxy-verify, BluePay) | PORTED (superseded) → PaymentService + Clean\SbPayment replace mysqli persistence. MySQL rows now Clean\SbPayment |
| sbpayment_sep.php:26 | 2018 SAMAN script, SOAP `verifyTransaction` | PORTED → proxy path in PaymentService::callBankVerifyProxy (SOAP replaced by HTTP proxy). Note: no SEPA/SEPG/SEPV/BER classes exist in ANY L file — false lead |
| sendsms.php:7 | sms.ir MessageSend token client | PORTED → SmsService::sendMessages:114 (Ipe\Sdk\SmsIrService) |
| sms.php:13 | sms.ir UltraFastSend + code proxy (`sms.pubg-sell.ir`) + tg fallback | PORTED → SmsService::sendVerificationCode:44, sendViaProxy:149, sendViaTelegram:175; SendSmsJob byte-same |
| sms2.php:3 | Broken orphan `SendSms()` (wraps mismatched nested `sms` class) | NOT PORTED (dead; sms.ir not kavenegar — both are sms.ir) |
| jdf.php:8 | Jalali lib (`jdate`/`jmktime`/`gregorian_to_jalali`…) | PORTED → JalaliService.php:24-170 (morilog wrapper). jstrftime/jmktime/jgetdate/jcheckdate/jdate_words dropped — 0 callers in L (grep verified) |
| nusoap_client.php:88 | nuSOAP SOAP client (~353KB) | NOT PORTED — 0 `nusoap` matches in M; 0 usages in L outside file (dead) |
| Number_TId.php:5 | Empty Eloquent model (table id/T_Id/UserName) | NOT PORTED; only residue is commented stub M/MadeLine/MadeLineProto.php:718 |
| proxy.php | Standalone SEP verifyTransaction SOAP endpoint (5 retries) | Externalized — M calls infra `shaparak.pubg-sell.ir/proxy.php` / `100.100.7.100:10449` (PaymentService.php:196) |
| unzip.php:14 / extractor.php:5 | ZipArchive extraction util / zip-gz-rar dispatch | NOT PORTED — only refs are COMMENTED lines in L threejsController.php:32-33; M threejsController.php has none |
| shetabit_visit.php:7 | Empty Eloquent model | NOT PORTED (dead; "shetabit" survives only in Bnpl driver comments) |

## Bnpl (± parity, NO dropped logic)
BaseDriver, BnplGateway, SnappPayDriver, TorobPayDriver DIFF = refactor-only: DB facade → Clean models (`BnplGatewayRow`/`BnplOrder`/`BnplGatewayCredential`), `loadCredentials()` (M/BaseDriver.php:39-62) reads child table `bnpl_gateway_credentials` replacing legacy `credentials` JSON column, added `user_id` (BnplGateway.php:189) + `Log::warning` on revert failure. All public callback/payment/booking verbs intact. DigipayDriver, TaraDriver, AdPayment, TempToggle byte-same.

## MadeLine
MadeLineProto.php: all **14 public methods identical** L vs M (GetSelf…Export_Group_Link; M lines 31-1302). Only internal query/transport rewiring (58KB→56.6KB). No dropped methods.

## Providers drift
- AppServiceProvider: L:30-33 `View::share(['namesite','var_infor'])` from `languageController@getinformationallsite` → M rerouted to ViewComposer (M:71-72 + GlobalViewComposer.php:18-23); no sbpayment/PgwCreateViewer/alias bindings existed in L (grep empty). M adds Sanctum `ignoreMigrations` + RED LINE guard. Tests: M gates share under `!runningUnitTests` (L didn't).
- BroadcastServiceProvider: byte-identical (CRLF-only diff). RouteServiceProvider: L had zero bindings; M only ADDS `configureRateLimiting` (public_post:10/min, api:60/min). Auth/Event byte-same. Exceptions: 4 L files identical; M adds TournamentDuplicateException.
- rubika/: byte-identical (both sha).

## Grep-verified quotes
1. `M/Services/Phone.php:10-11` — "`convertDigits()` = legacy createinput::converttoinit (LIVE:21-35)"; "`normalizePhone()` = legacy createinput::normalizePhone (LIVE:37-48)" (byte-faithful port claim).
2. `grep -rn nusoap app/` → **0 matches** (library eliminated; likewise only 0 usages in L).
3. `M/Services/PaymentService.php:207-210` — `post($this->proxyUrl, ['refNum'=>$refNum,'merchantID'=>$merchantID])` = semantic port of legacy `sbpayment::verifyTrans()` proxy call + `proxy.php` SOAP verify.
