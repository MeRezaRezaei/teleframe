# Subagent report `ses_f67035ac5ffemnflWXQYcoETnB`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Scout A: legacy code inventory (@explore subagent)
- started: 2026-09-13T04:18:09Z
- messages: 23
- tokens in/out/reasoning: 89148/30653/0

---

All investigation complete. Here is the structured inventory.

---

# Legacy DB / Model Reference Inventory — `refactor/inner-laravel-clean`

## Key architectural facts (context for all sections)

- **Legacy models** (top-level `App\Models`, incl. `App\Models\hamsterkey\*`, `App\Models\Groups`) declare **no `$connection`** → they hit `database.default` = `mysql` (env `DB_DATABASE=admin_pubg_clone`, the legacy runtime DB). Hamster-domain code switches the default to `mysqluser_hamster_key` at runtime.
- **P3 models** (45 files) all pin `protected $connection = 'pubg_sell_clean'` (env `DB_DATABASE_CLEAN`, unset everywhere → falls back to literal `pubg_sell_clean`).
- Legacy tables `buys, clashes, ucs, cms, moarefs, moareflogs, sbpayments, subgroups, offer, codes, games, user_codes, proxy_pool, login_tmps, requests, numbersmahds, groups, amars, ry_accs, pythonlogs, sbpayments...` are **intentionally retained** in the 80-table unified migration suite as "legacy carries" (confirmed by `tests/Unit/CleanSchemaNamingTest.php:24-27`).

---

## SECTION A — Controllers still on legacy DB/models

| # | Controller | Legacy tables/models touched (lines) | Also clean |
|---|---|---|---|
| 1 | `Admin/AuthController.php` | `\App\Models\cms::` L41, L71; legacy `clash::` L122, L138; legacy `buy::` L123; legacy `User::find` L107 → cms, clashes, buys, users | P3\AdminLog, P3\User |
| 2 | `Admin/CourseUcController.php` | `clash::find` L63; `uc::` L83, L87, L108; legacy `User::` L103 → clashes, ucs, users | P3\InformationSetting |
| 3 | `Admin/DiscountController.php` | `ry_acc::` L23, L28 → ry_accs | — |
| 4 | `Admin/NotificationController.php` | `clash::` L96, L100; `buy::` (import L8) → clashes, buys, users | — |
| 5 | `Admin/ReceiptController.php` | `receipt::find` L47; legacy `User::` L58 → receipts, users | — |
| 6 | `Admin/UserVerificationController.php` | `clash::` L59; legacy `User::` L31, L86, L101, L110; **dynamic `DB::table($table)`** L40, L69 → clashes, users, arbitrary table | — |
| 7 | `analizController.php` | `clash::` L18; `buy::` L35 → clashes, buys | legacy User |
| 8 | `bahamtaController.php` | `sbpayment` L31–L75 → sbpayments | — |
| 9 | `getnumbertogatherController.php` | `numbersmahds::` L87/L90/L98/L122/L129–132 → numbersmahds | — |
| 10 | `hamsterkeyController.php` | `hamsterkey\code`, `game`, `UserCode` L41–L124; `DB::table('codes')` L41, L49 → codes, games, user_codes, users | — |
| 11 | `HomeController.php` | `sbpayment` import L8; legacy `User::find` L99 → sbpayments, users | P3\Listing L199 |
| 12 | `LaravelPayeerCheckoutController.php` | `payeerpay` writes L192–L205 → payeerpays (**no clean table exists**) | — |
| 13 | `leaderboardController.php` | Raw query builder: `DB::table('clashes')` L48–59, `DB::table('buys')` L76–87, `DB::table('ucs')` L104–115, `DB::table('users')` L127; `DB::raw` — **all legacy tables** | — |
| 14 | `ListingController.php` | `pyerment` import L7 (writes via ListingService); legacy `User` import L8 → pyerments, users | P3\Listing |
| 15 | `MadeLine.php` | imports `buy, clash, robating, telgroup` → buys, clashes, robatings, telgroups | — |
| 16 | `mahdiController.php` | `mahdi::` L23, L30 → mahdis | — |
| 17 | `moarefController.php` | `moaref::` L40–L70; `clash::` L51, L57; `buy::` L63; `uc::` L70; `moareflog` → moarefs, moareflogs, clashes, buys, ucs | — |
| 18 | `OrderController.php` | `clash::find` L35; legacy `User` import L7 → clashes, users | P3\Listing L101 |
| 19 | `payController.php` | `payer` model save L67 → payers | — |
| 20 | `postformController.php` | imports `clash`, `comment` → clashes, comments | — |
| 21 | `PricingController.php` | `ry_acc` import L5; legacy `User` import L6 → ry_accs, users | — |
| 22 | `pythonController.php` | `pythonlog::` L12–L30 → pythonlogs | — |
| 23 | `SmsBulkController.php` | `clash::` L237/L292/L304; `buy::` L242 → clashes, buys | legacy User |
| 24 | `walletController.php` | `cachelog` import L6; legacy `User::` L25/L41/L71/L83/L103/L133 → cachelogs, users | P3\WalletTransaction |
| 25 | `visitorContorller.php` | legacy `User` import L5 (minor) → users | — |
| 26 | `Auth/UserLoginController.php` | legacy `User` import L7 + P3\User import L6 (**mixed**) | uses Shetabit\Visitor |
| 27 | `PushController.php` | `DB::table('push_subscriptions')` L38–44, `DB::table('push_campaigns')` L56 — clean-named tables but raw query builder on default (legacy) connection, **no P3 model** | — |

Non-DB / clean controllers (for completeness, NOT targets): `translateController`, `apitranslatelanguageController`, `authuserController`, `authuser_class`, `rubikaController`, `threejsController`, `styleController`, `changeinormationController` (empty shell), `Controller`, `Auth\*` (Login/Verification/Confirm/Forgot/Reset), `SitemapController` (P3), `PaymentController` (services), `PublicController` (StorefrontService/P3), `languageController` (P3), `loginsController` (P3\User), `Auth\RegisterController` (P3\User), `CourseController`/`TournamentController`/`UCController`/`MediaController` (pure P3). `BotController` is clean itself but transitively uses `BotSupportService` (legacy BotUser).

**Extra legacy model consumer (middleware):** `app/Http/Middleware/amarMiddleware.php` — `use App\Models\amar` → amars table.

---

## SECTION B — Services still on legacy DB/models

| # | Service | Legacy usage | Tables |
|---|---|---|---|
| 1 | `AdminFinancialService.php` | legacy `User::` L65, `clash` import L5 (mixed w/ P3\User, P3\WalletTransaction) | users, clashes |
| 2 | `ListingService.php` | legacy `ry_acc::` L98; **legacy `pyerment` writes L280–314**; calls legacy `moarefController::moareflog()` L412 (mixed w/ P3\Listing) | ry_accs, pyerments, (moarefs/clashes via controller) |
| 3 | `ListingPostService.php` | `clash::` L23, L29 | clashes |
| 4 | `MahdScrapeService.php` | `numbersmahds::` L125, L141, L177 (**creates rows**) | numbersmahds |
| 5 | `PromoService.php` | `hamsterkey\login_tmp::` L26/L71/L78/L89/L90/L98, `game::` L29/L45/L82/L107, `code::` L55/L90/L108, `log` import + **`DB::table('login_tmps')` L43** | login_tmps, games, codes, logs |
| 6 | `ProxyPool.php` | `hamsterkey\proxylist` import L5 | proxylists |
| 7 | `SettlementService.php` | `clash` import L8, legacy `User` import L9 (mixed w/ P3\Listing, P3\User, P3\WalletTransaction) | clashes, users |
| 8 | `SmsService.php` | `\App\Models\clash::find` L192, `\App\Models\buy::` L197, `\App\Models\User::` L209 | clashes, buys, users |
| 9 | `TelegramNotifyService.php` | legacy `robating` writes L64–L69 | robatings |
| 10 | `UserService.php` | legacy `User::` L14 | users |
| 11 | `UserCardReloadService.php` | legacy `User::` L14, L28 | users |
| 12 | `Bot/BotAdminService.php` | legacy `BotUser::` L48/59/70 (+`\App\Models\BotOffer` L75) | users (legacy BotUser table!), offer |
| 13 | `Bot/BotAdsService.php` | legacy `BotUser::` L20/42/65/88/111/134/156 | users |
| 14 | `Bot/BotContactService.php` | legacy `BotUser` import | users |
| 15 | `Bot/BotInviteService.php` | legacy `BotUser` import | users |
| 16 | `Bot/BotLinkService.php` | legacy `BotUser` import | users |
| 17 | `Bot/BotLotteryService.php` | legacy `BotUser::` L31/87/93/100/113/120, `BotSubgroup` import | users, subgroups |
| 18 | `Bot/BotOfferService.php` | legacy `BotOffer`, `BotUser::` L30 | offer, users |
| 19 | `Bot/BotPaymentService.php` | legacy `BotUser::find` L39 | users |
| 20 | `Bot/BotPubgService.php` | legacy `BotUser::find` L65 | users |
| 21 | `Bot/BotRegisterService.php` | legacy `BotUser::` L47/60/74/91 | users |
| 22 | `Bot/BotScoreService.php` | legacy `BotUser`, `BotSubgroup` | users, subgroups |
| 23 | `Bot/BotStatsService.php` | legacy `BotUser::` L33–36, `BotOffer`, `BotSubgroup` | users, offer, subgroups |
| 24 | `Bot/BotSupportService.php` | `\App\Models\BotUser` instanceof L129, L159 | users |
| 25 | `Bot/BotUserService.php` | legacy `BotUser::` L16–L87 (**all reads/writes**) | users, subgroups |

**Critical nuance:** legacy `BotUser`/`BotSubgroup`/`BotOffer` map to tables `users`, `subgroups`, `offer` on the **legacy** DB — the same three tables the legacy top-level models use. P3 counterparts (`P3\BotUser`→`bot_users`, `P3\BotSubgroup`→`bot_subgroups`, `P3\BotOffer`→`bot_offers`) exist but are **not** used by Bot services.

Clean services (NOT targets): `CourseService`, `DepositService`, `OrderService`, `PaymentService`, `SitemapService`, `ListingAdminService`, `ListingTelegramService`, `OfferTranslationService`, `SiteSettingsService`, `StorefrontService`, `TournamentService`, `UCService`, `WalletService`, `JalaliService`, `ListingCaptionService`, `KycGatewayService` (HTTP), `GamePromoClient` (HTTP), `GoogleTranslateTokenGenerator`, `TranslationService`, `HamsterResponseService`, `LegacyFormService` (no DB), `LegacyInputService` (no DB), `PresoffService` (verify separately if given to an agent).

**Other legacy-model consumers outside controllers/services:** `app/Console/Kernel.php:57` legacy `User::query()->update(['coins' => 80])`; `app/old_Jobs/SendSmsJob.php:43,53` legacy `User`.

---

## SECTION C — Legacy models without P3 counterparts

| Legacy model | Implied table | Used by | P3 counterpart |
|---|---|---|---|
| `acc_send_tg.php` | acc_send_tgs | unused in app code | **none** |
| `amar.php` | amars | `amarMiddleware` (registered? not in Kernel — verify) | **none** (P3\VisitorMetric is different) |
| `Groups.php` | groups | unused | **none** (P3\BotGroupChat is different) |
| `cachelog.php` | cachelogs | walletController import | **none** |
| `mahdi.php` | mahdis | mahdiController | **none** |
| `maneg.php` | manegs (no migration) | unused | **none** |
| `numbersmahds.php` | numbersmahds | getnumbertogatherController, MahdScrapeService | **none** |
| `payeerpay.php` | payeerpays (**no migration**) | LaravelPayeerCheckoutController | **none** |
| `payer.php` | payers | payController | **none** |
| `pyerment.php` | pyerments | ListingService (writes) | **none** |
| `pythonlog.php` | pythonlogs | pythonController | **none** |
| `robating.php` | robatings | TelegramNotifyService, MadeLine | **none** |
| `ry_acc.php` | ry_accs | PricingController, DiscountController, ListingService | **none** |
| `telgroup.php` | telgroups | MadeLine (import) | **none** |
| `testi.php` | testis (no migration) | unused | **none** |
| `tourmanga.php` | tourmangas (no migration) | unused | **none** |
| `tournomentinstagramis.php` | tournomentinstagramis (no migration) | unused | **none** |
| `hamsterkey\code.php` | codes | PromoService, hamsterkeyController | **none** (hamster domain stays legacy) |
| `hamsterkey\game.php` | games | PromoService, hamsterkeyController | **none** |
| `hamsterkey\log.php` | logs (**no migration**) | PromoService (import) | **none** |
| `hamsterkey\login_tmp.php` | login_tmps | PromoService | **none** |
| `hamsterkey\proxylist.php` | proxylists (**no migration**; clean = proxy_pool) | ProxyPool | **none** |
| `hamsterkey\UserCode.php` | user_codes | hamsterkeyController, legacy User relation | **none** |

Legacy models WITH P3 counterparts (conversion is a straight swap): `buy`→`P3\Purchase`, `clash`→`P3\Listing`, `cms`→`P3\CmsAdmin`, `comment`→`P3\Comment`, `course`→`P3\Course`, `courses_buy`→`P3\CoursePurchase`, `gateway_transaction`→`P3\GatewayTransaction`, `gateway_transactions_log`→`P3\GatewayTransactionLog`, `information_setting`→`P3\InformationSetting`, `ipblock`→`P3\IpBlock`, `moaref`→`P3\Referral` (name differs), `moareflog`→`P3\ReferralLog` (name differs), `receipt`→`P3\Receipt`, `regprice`→`P3\RegPrice`, `sbpayment`→`P3\SBPayment` (table differs: sb_payments), `tornument`/`tornument2`→`P3\Tournament`/`P3\TournamentMatch`, `uc`→`P3\UcOrder`+`P3\UcProduct`, `User`→`P3\User`, `adminlog`→`P3\AdminLog`, `BotOffer`/`BotSubgroup`/`BotUser`→`P3\BotOffer`/`P3\BotSubgroup`/`P3\BotUser`.

---

## SECTION D — Legacy table names still referenced in code (table → files:lines)

- **login_tmps** → `app/Models/hamsterkey/login_tmp.php:12` ($table); `app/Services/PromoService.php:43` (`DB::table('login_tmps')`)
- **numbersmahds** → `app/Models/numbersmahds.php:8`; `app/Services/MahdScrapeService.php:125,141,177`; `app/Http/Controllers/getnumbertogatherController.php:87,90,97,98,122,129–132`
- **clashes** → `app/Http/Controllers/leaderboardController.php:48–59` (`DB::table('clashes')`); `app/Http/Controllers/Admin/NotificationController.php:96,100`; `app/Http/Controllers/Admin/AuthController.php:122,138`; `app/Http/Controllers/Admin/CourseUcController.php:63`; `app/Http/Controllers/Admin/UserVerificationController.php:59`; (comments only: `app/Enums/Game.php:11,38`, `app/Models/buy.php:48`)
- **buys** → `app/Http/Controllers/leaderboardController.php:76–87` (`DB::table('buys')`); `app/Http/Controllers/Admin/AuthController.php:123`; `app/Services/SmsService.php:197`; (comment: `app/Models/buy.php:48`)
- **ucs** → `app/Http/Controllers/leaderboardController.php:104–115` (`DB::table('ucs')`); `app/Http/Controllers/Admin/CourseUcController.php:83,87,108`; `app/Http/Controllers/moarefController.php` (uc import)
- **cms** → `app/Models/cms.php:8`; `app/Http/Controllers/Admin/AuthController.php:41,71` (`\App\Models\cms::`); `database/seeders/DatabaseSeeder.php:28–29` (`DB::table('cms')`)
- **sbpayments** → `app/Models/sbpayment.php:13` ($table); `app/Http/Controllers/bahamtaController.php:31–75`; `app/Http/Controllers/HomeController.php:8` (import)
- **ry_accs / amars / ipblocks / adminlogs / pythonlogs / moarefs / requests / groups / payeerpays / zirnavs / bnpl / sitemap_cache** → **no literal string hits in `app/` code** (accessed only via model convention, e.g. `ry_acc::`, `pythonlog::`, `amar` middleware; `adminlogs` appears only in a comment `Admin/AuthController.php:31`; `sitemap_cache`, `zirnavs`, `bnpl`, `payeerpays` have **zero** hits anywhere — `sitemap_cache` is fully gone, SitemapService now reads `P3\Listing`)
- **codes / games / user_codes / logs / proxylists (hamster)** → `app/Http/Controllers/hamsterkeyController.php:41–124`, `app/Services/PromoService.php` (passim), `app/Services/ProxyPool.php`, `app/Models/hamsterkey/*`

---

## SECTION E — Seeders status

- **Only one seeder exists:** `database/seeders/DatabaseSeeder.php` (42 lines).
- It writes **directly to the legacy `cms` table** (`Schema::hasTable('cms')` guard → `DB::table('cms')->updateOrInsert`) on the default (legacy) connection to create the sudo admin row.
- No other seeder classes exist (`database/seeders/` contains a single file). `tests/bootstrap_fadmin.php:13` registers the `Database\Seeders\` PSR-4 namespace dynamically; `tests/Feature/LaneMockFactoryTest.php:66` invokes it. Factory-based seeding is done inside tests (e.g. `SiteSettingsParityTest` seeds P3\InformationSetting).

---

## SECTION F — Legacy DB connection config references

- **`config/database.php`** connections:
  - `mysql` (default, `DB_CONNECTION=mysql`) → `DB_DATABASE=admin_pubg_clone` (`.env:69`) — **the legacy runtime DB**, used by every legacy model + every `DB::table()` (leaderboard, PushController, PromoService, Admin\UserVerification).
  - `mysqluser_hamster_key` → `DB_DATABASE_HAMSTER` (`.env:68` empty; `.env.testing:61` `:memory:`) — legacy hamster DB, selected at runtime.
  - `pubg_sell_clean` → `DB_DATABASE_CLEAN` — **not set in `.env`/`.env.example`/`.env.testing`** → falls back to hardcoded `pubg_sell_clean`; used by all 45 P3 models.
  - `mysql_test` → `DB_DATABASE_MYSQL_TEST` (`admin_pubg_fresh_test`) — fresh-migration gate only.
- **`app/Providers/AppServiceProvider.php:36`** — remaps `database.connections.mysqluser_hamster_key` → sqlite during unit tests.
- **`app/Http/Middleware/varibaleInformationMiddleware.php:24`** — `Config::set('database.default', "mysqluser_hamster_key")` for hamsterkey domains (this is what routes hamster models to the hamster DB at runtime).
- **`app/MadeLine/MadeLineProto.php:54–63`** — inline standalone `mysql` DB settings array (`env('DB_DATABASE', 'pubgsell')`) — legacy Bot/Madeline layer, separate from Laravel conns.
- **`.env:132–135`** — `LEGACY_DB_HOST/DATABASE/USERNAME/PASSWORD` (`admin_botapi`) defined but **consumed nowhere** in `app/`, `config/`, `database/`, `bootstrap/` (dead env config, test-only parallel in `.env.testing:124–127`).

---

## Notes for conversion agents

1. **Biggest single wins:** `leaderboardController` (3 raw legacy queries + view), `PromoService` (hamster batch), `Bot/*` services (15 files on legacy `users/subgroups/offer`), `moarefController`, `SmsService`, `ListingService` pyerment staging, `Admin/*` controllers (6 files mixing legacy `clash`/`buy`/`User` with P3).
2. **`DB::table($table)` dynamic** in `Admin/UserVerificationController` is a wildcard — input-driven table + column names.
3. **`payeerpay` (payeerpays)** has **no clean migration** — conversion needs a schema decision, not just a model swap.
4. Legacy `BotUser`/`BotSubgroup`/`BotOffer` (tables `users`/`subgroups`/`offer`) vs P3 (`bot_users`/`bot_subgroups`/`bot_offers`) is a **semantic split**, not 1:1.
5. P3 models with explicit `$table` overrides: `P3\SBPayment`→`sb_payments`, `P3\GatewayTransaction`→`gateway_transactions`, `P3\GatewayTransactionLog`→`gateway_transaction_logs`, `P3\PgwPartner`→`pgw_partners`, `P3\PgwPayment`→`pgw_payments`, `P3\PgwSettlement`→`pgw_settlements`, `P3\Receipt`→`receipts` (all on `pubg_sell_clean`).
