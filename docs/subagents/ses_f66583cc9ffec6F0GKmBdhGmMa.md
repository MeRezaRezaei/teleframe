# Subagent report `ses_f66583cc9ffec6F0GKmBdhGmMa`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Scout A: Laravel app boundary (@general subagent)
- started: 2026-09-13T07:25:03Z
- messages: 22
- tokens in/out/reasoning: 95883/18835/0

---

Analysis complete. No files modified. Here is the deliverable.

---

## APP_LOOSE_PHP

| File | Lines | Class | Justification |
|---|---|---|---|
| `app/createinput.php` | 1175 | **business** | In-house helper (`randcode`, digit convert, info TId mappings); instantiated across ListingService:165, OrderService:85, adminController, bot stack. Core live flow. |
| `app/sms.php` | 277 | **business** | sms.ir client wrapper actively used for verification codes (VerifyAutoApprove:6, BotAuth:7, HomeController:12, adminController:31). |
| `app/sendsms.php` | 164 | **business** | sms.ir MessageSend client; used by analizController:8 and cpuController:11 (both have live routes). |
| `app/sbpayment.php` | 552 | **business** | In-house SAMAN/SEP bank-gateway client (error tables in Farsi, DB-write helpers); used by adminController:28, CustomRequestController:8, HomeController:10. |
| `app/proxy.php` | 51 | business (infra glue) | Standalone non-namespaced SoapClient verify proxy; reached as external URL by PaymentService:14, PartnerGatewayController:32, SmsService:10. Deployed endpoint, not autoloaded — closest to infra. |
| `app/jdf.php` | 653 | **third-party-lib** | Unmodified Jalali calendar lib "jdf.scr.ir" (vendored); actively used (CustomRequestController:6, FinanceReport:6). Generic utility, not business. |
| `app/nusoap_client.php` | 8345 | **third-party-lib (dead)** | Vendored NuSOAP toolkit (LGPL, 2002–2010). Zero references anywhere. |
| `app/unzip.php` | 211 | **third-party-lib (dead)** | Vendored MIT Unzip class; only consumer is threejsController whose routes are commented out (web.php:125-127). |
| `app/extractor.php` | 137 | dead | In-house unzip wrapper; only used by threejsController (routes disabled). |
| `app/rubika/` (RubikaPHP.php, crypto.php) | ~22k | **third-party-lib (dead)** | Vendored Rubika messenger client; only consumer rubikaController has its route commented (web.php:104). |
| `app/MadeLine/MadeLineProto.php` | 58k | business (thin wrapper) | In-house class wrapping `danog\MadelineProto` (composer) + custom exception holding; used by live MadeLine controller (web.php:426-435) and adminController (mostly commented). |
| `app/sms2.php` | 174 | dead | Broken: `function SendSms()` re-declares `class sms` inside the function; hardcoded creds; zero references. |
| `app/sbpayment2.php` | 576 | dead | Alternate SAMAN client (netparadis template); zero references anywhere. |
| `app/sbpayment_sep.php` | 362 | dead | Alternate SEP client; zero references. |
| `app/shetabit_visit.php` | 10 | dead | Empty model stub; no references. |
| `app/Number_TId.php` | 11 | dead | Empty model; only mention is a comment (MadeLineProto:753). |
| `app/old_Jobs/SendSmsJob.php` | — | dead | Legacy queued job superceded by SmsService. |

## DOMAINS (controller + service mapping)

**Marketplace (account buy/sell, listings, pricing, fulfillment)**
Controllers: `adminController` (6.4k-line monolith — buy/sell/uc/clan/callof/warzone/sold/receipts), `ListingController`, `OrderController`, `PricingController`, `PublicController`, `HomeController`, `postformController`, `PayController`(via pay), `walletController`, `moarefController`, `leaderboardController` (+`LeaderboardController`), `cpuController` (fulfillment mechanics, random codes, setssyes), `getnumbertogatherController`, `analizController`, `styleController`, `changeinormationController`, `authuserController`+`authuser_class` (legacy user ops dispatch via closure web.php:188-190).
Services: `ListingService`, `OrderService`, `PricingController/PaymentService`, `WalletGuard`, `UserService`, `UserNotify`.

**UC / UC-Course fulfillment**
Controllers: `UCController`, `NextPanel\UcController`, adminController (`/uc`, `/uc/buy`, `/uc2`, `upuuc`, `changecoursesuc`).
Services: `UCService` (price calc/rounding), `UcStale`, `UcStaleCancel` (stale-order cancellation cron).

**Bot / Telegram automation (Ai)**
Controllers: `BotSupport` (2.8k-line bot controller), `MadeLine`, `AiControlWebhook` (tg-hook, web.php:30), `AiBridgeController`, `AiHealthcheck`, `AiPurgeDownAlerts`, `NextPanel\BotOversightController`, `NextPanel\MadelineController`, `rubikaController` (dead).
Services: `app/Services/Ai/*` (~54 files: BotIngest, BotGroupFlow, BotSupport, BotAuth, BotKyc, BotPay, Dm*, Playbook*, AdGuard/AdPolicy, PriceBook, RoleLabeler, ActionExecutor, AdminAction{,Executor}, etc.), plus `TelegramIngest`, `TelegramObserver`, `TelegramBackfill`, `MadelineOutbox`, `MadelineHealth`, `GroupInviteFallback`, `BillMessenger`.

**Payment / Finance**
Controllers: `PaymentController`, `LaravelPayeerCheckoutController` (paypal/payeer — live routes web.php:340-341), `BnplChargeController`, `PartnerGatewayController` (PGW api, web.php:226-229), `NextPanel\FinanceController`, `NextPanel\PartnerGwController`, `NextPanel\BnplController`, `payController` (epay pingpong).
Services: `PaymentService` (Saman initiate/verify + BluePay), `Finance\FinanceReport`, `WalletGuard`; `app/Bnpl/` drivers (DigipayDriver, SnappPayDriver, TaraDriver, TorobPayDriver).

**Courses & YouTube-earn**
Controllers: `CourseController`, `NextPanel\CourseController`, adminController (`course`, `course_youtube`).
Services: `CourseService` (fulfillCourseOrder, incrementViewCounters).

**Tournament**
Controllers: `TournamentController`, `NextPanel\TournamentController`, adminController (`regtour`/`tournomentinstagrami`).
Services: `TournamentService`.

**World Cup 2026** (recent greenfield mini-domain)
Controllers: `world_cup_2026Controller`, `WcAdminController`. Models: WcMatch/WcPrediction/WcTeam/WcUserProfile. Seeders: `WcTeamsAndMatchesSeeder`.

**Admin NX Panel** (app/Http/Controllers/NextPanel/*, 30 files)
Dashboard, Table, Search, Analytics, Push, Prefs, User, Verify, Receipt, Ads, Code, RegPrice, CustomRequest, Comment, Moaref, System, Dedicated. Plus legacy `AdminPanelController` (dead, 0 route hits).

**Auth**
Controllers: `Auth/*` (6 Laravel auth), `loginsController` (google social), `push` webhook.

**Crypto/ops leftovers (mostly dead)**: `hamsterkeyController` (all routes commented, web.php:80-90), `pythonController` (commented), `threejsController` (unzip demo, commented), `apitranslatelanguageController` (0 routes), `languageController` (0 routes), `translateController` (1 live test route), `mahdiController` (live mahdi/api/*), `AiBridgeController` (live), `AiPurgeDownAlerts`/`AiHealthcheck` (reachable via console/other).

## ROUTES
- `routes/web.php` — **197 active** (244 raw incl. commented). Monolith. Groups: `middleware 'newstatedomin'` (web.php:194), `middleware 'pubgdomin'` (web.php:209, the main marketplace group), `middleware 'auth'` (web.php:365). Prefixes include: `/`, `/noscrf/ai/*`, `/world_cup_2026/*`, `/wc2026/admin/*`, `/getnumbertogather*`, `/payment/process`, `/push/*`, `/contact`, `/courses/*`, `/mf/{code}`, `/uploads/*`, `/buy /clan /callof /sold /warzone /othergames /channelpage`, `/uc /uc/buy`, `/r/{row} /t/{row}`, `/sell /price /request`, `/earn_money_youtube`, `/leaderboard/*`, `/pay* /a/{price} /apaypal`, `/charge/l/{token}` (BNPL), `/pgw/*`, `/Ge518QtGT4L92c5281Z04fqH2L6R4N/MadeLine/*`, `mahdi/api/*`, plus obfuscated secret URLs; `require routes/nxpanel.php` at end.
- `routes/nxpanel.php` — **125 active**, all under `Route::prefix(config('nxpanel.prefix'))` = **`/nxp-83Kq2Zr7Vd51mW9t`** (env `NXPANEL_PREFIX`), name prefix `nxpanel.`, gated by `nxpanel.auth`. Sections: `/login /logout`, `/` (dashboard), `/tools/*`, `/table/update`, `/search`, `/analytics`, `/push/*`, `/prefs`, `/users/*`, `/verify/*`, `/receipts/*`, `/uc/*`, `/ads/*`, `/finance/*`, `/dedicated`, `/partner-gateway/*`, `/bnpl/*`, `/codes`, `/regprice/*`, `/custom-requests`, `/comments`, `/moaref/*`, `/tournament/*`, `/courses/*`, `/madeline/*`, `/ai/*`, `/bot-oversight/*`, `/system/*`.
- `routes/api.php` — 1 (default `/api/user`, auth:sanctum). `routes/channels.php` — 1 default. `routes/console.php` — 1 (inspire). **~324 total active route definitions.**

## DB_TABLES
**Migrations (16 files, 25 tables):** users, password_resets, youtube_access_tokens, failed_jobs, personal_access_tokens, jobs, clashes, buys, moarefs, ipblocks, games, codes, user_codes, sbpayments, information_settings, ucs, cms (2026_06_11_000000_create_legacy_tables.php), + cachelogs, moareflogs, payers, payeerpays (2026_06_15_...), customrequests, pgw_partners, pgw_payments, pgw_settlements.

**Manual SQL (`database/manual_sql/`, 8 files):** `2026_analytics_push.sql` (nx_online, push_subscriptions, push_campaigns), `2026_bnpl_charge_links.sql` (bnpl_charge_links), `2026_bnpl_gateways.sql` (bnpl_gateways, bnpl_orders), `2026_customrequests_table.sql` (customrequests), `2026_pgw_tables.sql` (pgw_partners, pgw_payments), `2026_pgw_settlements.sql` (pgw_settlements + ALTER pgw_payments), `2026_telgroups_close_date_index.sql` (ALTER telgroups), `2026_unique_refnum_indexes.sql` (ALTER ucs/buys/clashes/courses_buys). **`database/manual/2026_07_24_ai_observed_role.sql`**: ALTER nx_ai_observed + CREATE nx_ai_role_cursor.

**Runtime "migrations" inside services** (Schema::create in code, not in migrations/): `nx_ai_observed`, `nx_ai_role_cursor` (TelegramObserver:26), `ai_drafts` (AiDrafter:23), `ai_settings` (AiSettings:38), `ai_usage` (AiUsage:21), telegram_ingest msg+cursor tables (TelegramIngest:32), `madeline_outbox` (MadelineOutbox:42), bill table (BillMessenger:48). Legacy tables referenced by models but absent from migrations (pre-Laravel schema): telgroups, courses_buy, receipts, regprice, ry_acc, tornument/tornument2, mahdi, pyerment, acc_send_tg, etc.

**Factories/seeders:** BuyFactory, ClashFactory, MoarefFactory, SBPaymentFactory, UcFactory, UserFactory; DatabaseSeeder, WcTeamsAndMatchesSeeder.

## CONFIG
- **Standard Laravel (15):** app, auth, broadcasting, cache, cors, database, filesystems, hashing, logging, mail, queue, sanctum, services, session, view (app.php customized: timezone `Asia/Tehran`, locale `fa`, fallback `en`).
- **Non-standard app-specific:** `nxpanel.php` (panel prefix/secret), `payment.php` (multi-gateway: asanpardakht, behpardakht, idpay, irankish, nextpay, parsian, pasargad, payir, paypal, zarinpal...), `payeer.php`, `paypal.php`, `secrets.php` (AI/SMS/Saman keys), `temp_toggle.php` (**commission_display=7, vat_enabled=true** — business constants), `youtube.php` (OAuth).
- **NOT present (hypothesis check):** there is no `config/listing.php`, `telegram.php`, `site.php`, or `uc.php`. `config/services.php` has social OAuth keys (google/twitter).

## INCLUDE_RECOMMENDATION (→ graph)
- `app/Services/` domain services: UCService, OrderService, ListingService, PaymentService, CourseService, TournamentService, UcStale, UcStaleCancel, VerifyAutoApprove, WalletGuard, UserService, UserNotify, BillMessenger, SmsService, TranslationService, AiDrafter/AiSettings/AiUsage, Finance/FinanceReport.
- `app/Services/Ai/*` — the bot + AI operational brain (pricing, KYC, ad policy, playbook, role resolution, order fulfillment, admin actions).
- `app/Http/Controllers/` — the business controllers: adminController (core marketplace, flag as refactor target), UCController, ListingController, OrderController, PricingController, PublicController, HomeController, PaymentController, PartnerGatewayController, BnplChargeController, LaravelPayeerCheckoutController, CourseController, TournamentController, CustomRequestController, PushController, world_cup_2026* / WcAdminController, NextPanel/* (nxpanel domain), loginsController, authuserController, walletController, moarefController, leaderboardController, payController, postformController.
- `app/Models/*` — domain entities (clash, buy, uc, cms, telgroup, pgw*, bnpl*, Wc*).
- `app/Bnpl/*` and `app/Support/*` (AdPayment, JalaliRange, TempToggle), `app/Console/Commands/*` (UcCancelStale, VerifyBackfillAutoApprove, Ai*, RegpriceAiReview, PgwCreateViewer, ExpireOldAds).
- `routes/web.php` + `routes/nxpanel.php` (URL→behavior map), `database/migrations/` + `database/manual_sql/` + `database/manual/` (schema), `config/temp_toggle.php` + `config/payment.php` driver inventory (domain constants).
- Loose: `app/createinput.php`, `app/sms.php`, `app/sendsms.php`, `app/sbpayment.php`, `app/proxy.php`, `app/old_Jobs/SendSmsJob.php` (verify before include).

## EXCLUDE_RECOMMENDATION (namespace noise)
- Vendored libs: `app/nusoap_client.php`, `app/jdf.php` (generic utility), `app/unzip.php`, `app/extractor.php`, `app/rubika/`, `app/Http/Controllers/simple_html_dom.php`.
- Dead/duplicate: `app/sms2.php`, `app/sbpayment2.php`, `app/sbpayment_sep.php`, `app/shetabit_visit.php`, `app/Number_TId.php`, `app/old_Jobs/SendSmsJob.php` (if confirmed unused), controllers with zero active routes: `apitranslatelanguageController`, `languageController`, `changeinormationController`, `AdminPanelController`, `authuser_class`, `threejsController`, `pythonController`, `hamsterkeyController`, `rubikaController` (except any reachable helper code).
- Infra/wrapper glue (low graph value): `app/MadeLine/MadeLineProto.php`, `app/Exceptions/{FLOOD_WAIT_X,MLPException,PEER_FLOOD}_Exception.php`, `app/Providers/*` (except RouteServiceProvider route mapping), `bootstrap/`, `artisan`, `server.php`, standard `config/*` (app, auth, database, logging...).
- Standard auth: `Auth/{ConfirmPassword,ForgotPassword,Register,ResetPassword,Verification}Controller.php` (framework boilerplate; LoginController hosts real logout).

## EVIDENCE (uncertain classifications)
- `proxy.php` is bare script, no class → referenced externally: PaymentService:14, PartnerGatewayController:32, SmsService:10, sbpayment2.php:460 (as URL, not PHP `use`).
- `sbpayment2`/`sbpayment_sep`/`sms2`/`Number_TId`/`shetabit_visit`/`nusoap_client`: zero `use`/instantiation hits in app/ + routes/ (grep verified).
- `threejsController`+unzip/extractor dead because web.php:125-127 are commented. rubika dead per web.php:104 comment. hamsterkey dead per web.php:80-90 comments.
- authuserController reachable only via closure web.php:188-190 (`$authuser->{$cpu}(...)` — dynamic dispatch), not a routed controller reference.
- `AdminPanelController` route_hits=0, but it may be a legacy admin panel; flagged for graph only if historical truth is wanted.
- Legacy tables (telgroups, courses_buy, receipts, regprice, tornuments...) are referenced by models/controllers but created outside migrations — see migrations 2026_06_11 (only 12 tables) vs Models list; treated as schema-by-production, worth capturing.
- `app/old_Jobs/SendSmsJob.php` — single file, superceded by SmsService; confirm no queue dispatch before including.
