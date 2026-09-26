# Subagent report `ses_f6025d3bdffeDlIjEKd8L9Y0nh`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602eff1dffeAmXFfZYxNSR5tj`
- title: Find remaining route and middleware (@general subagent)
- started: 2026-09-14T12:17:50Z
- messages: 7
- tokens in/out/reasoning: 49403/7449/0

---

Here is the complete extraction:

---

## 1. FULL ROUTE MAP

### Public Routes (no middleware beyond global)

| Method | URI | Controller@Method |
|--------|-----|-------------------|
| GET | `/` | `PublicController@index` |
| GET | `/contact` | `PublicController@connect` |
| GET | `/loginwithsocial/{noe}` | `loginsController@loginwithgoogle` |
| ANY | `backloginwithsocial/{noe}` | `loginsController@backloginwithgoogle` |
| GET | `/mf/{codemoaref}` | `moarefController@createcoockie` |
| GET | `/uploads/{noe}/{file}` | `PublicController@getMedia` |
| GET | `/courses/{course}/{noe}/{file}` | `CourseController@getMedia` |
| GET | `/setarchiveuc/18EknSq297X66St13e0n` | (closure — archive UCs) |
| GET | `/test_translate` | `translateController@test_translate` |
| GET | `/getrandomcode` | `cpuController@getrandomcode` |
| GET | `/getnumbertogatherindex` | `getnumbertogatherController@index` |
| GET | `/getnumbertogatherconvertteltophonenumber` | `getnumbertogatherController@convertteltophonenumber` |
| GET | `/getnumbertogatherdeleteziroinformation` | `getnumbertogatherController@deleteziroinformation` |
| GET | `/payment/process` | `PaymentController@process` |
| VIEW | `/view/msg` | `auth.msg` |
| POST | `/push/subscribe` | `PushController@subscribe` |
| GET | `/push/active` | `PushController@active` |
| GET | `/10uo97Rw0S9SS906Y6Yy/authuser/{cpu}/{number}/{number2?}/{number3?}` | (closure — dynamic authuser) |
| GET | `loginkey` | `cpuController@loginkey` |
| POST | `/loginuser_RTDJegs` | `cpuController@loginuser` |
| POST | `/loginuser/sep2` | `cpuController@loginusersep2` |
| POST | `/bot/webhook` | `BotController@webhook` |
| GET | `/bot/webhook` | `BotController@webhook` |
| POST | `/pma-sso` | (closure — phpMyAdmin SSO) |

### Rate-Limited Public POST (`throttle:public_post`)

| Method | URI | Controller@Method |
|--------|-----|-------------------|
| POST | `/get/code/hamster` | `hamsterkeyController@get_code` |
| POST | `/loginuser_RTDJegs` | `cpuController@loginuser` |
| POST | `/loginuser/sep2` | `cpuController@loginusersep2` |

### `newstatedomin` Group (requires `namesite == 'state'`)

| Method | URI | Controller@Method |
|--------|-----|-------------------|
| GET | `/news` | `PublicController@newsState` |

### `pubgdomin` Group (requires `namesite ∈ {pubg, pubgen, callof}`)

This is the **main group** — contains most business routes.

#### Rate-Limited POSTs (`throttle:public_post` inside `pubgdomin`)

| Method | URI | Controller@Method |
|--------|-----|-------------------|
| POST | `include/8gh74r89h49rt84h9yhYs40613c/createcode` | `AdminPanelController@manageDiscountCode` |
| POST | `include/8gh74r89h49rt84h9yhYs40613c/receiptprice` | `AdminPanelController@manageReceipt` |
| POST | `post/connecting` | `postformController@get` |
| POST | `post/tour` | `TournamentController@register` |
| POST | `post/posttaidnahaei` | `ListingController@finalizeWithImages` |
| POST | `post/buy/acc` | `OrderController@paybuy` |
| POST | `gesjhsiuehesirhjerg/klh5gw4nilk/recreate_group` | `AdminPanelController@triggerMadeline` |
| POST | `/uc/buy` | `UCController@ucbuy` |
| POST | `/change/changeadmin/56ge468gh74r89h49rt84h9849t8dy4j` | `AdminPanelController@changeAdminEdit` |
| POST | `/change/changeadmin/changeadminedituc` | `AdminPanelController@changeAdminEditUC` |
| POST | `/change/changeadmin/upuuc` | `AdminPanelController@updateUCStatus` |
| POST | `/change/changeadmin/changecoursesuc` | `AdminPanelController@changeCoursesUC` |
| POST | `/change/changeadmin/56ge468gh74r89h49rt84h9849t8dy4j/sendpmsell` | `AdminPanelController@sendPMSell` |
| POST | `/change/changeadmin/5M63JyhYs40613cr4522Pxo64jK7GX/groupcpu` | `AdminPanelController@triggerMadeline` |
| POST | `post/sell/{account}` | `ListingController@sellpost` |
| POST | `post/getpwd` | `AdminPanelController@forceResetPassword` |
| POST | `/post/agreag/getlinklogin` | `AdminPanelController@getLoginLink` |
| POST | `/forgetme` | `AdminPanelController@forgetMe` |
| POST | `/311R23l5CM9nG73TU3Zu7E8x7O64IY/...` | `cpuController@loginuser` |
| POST | `/3n5534s36z3fQQ9d3S15Jsjkit921s6g/...` | `walletController@adminchange` |
| POST | `/3n5534s36z3fQQ9d3S15Jsjkit921s6g/.../loyalty` | `walletController@adminchangeloyalty` |
| POST | `pa` | `PaymentController@payA` |
| POST | `post/sendtel` | `ListingController@promoteToTelegram` |
| POST | `post/video` | `ListingController@uploadVideo` |
| POST | `/post/buy/courses/security` | `CourseController@buySecurity` |
| POST | `/post/buy/courses/youtube` | `CourseController@buyYoutube` |
| POST | `/price/reg` | `PricingController@requestPricing` |
| POST | `/post/moaref/register` | `moarefController@moarefregister` |
| POST | `/pannel/post/information` | `HomeController@informationpost` |
| POST | `post/change` | `AdminPanelController@changeAdminEdit` |
| POST | `post/sendaccount` | `HomeController@sendaccountpost` |
| POST | `post/agreag/setssyes` | `cpuController@setssyes` |

#### Unthrottled GETs in `pubgdomin`

| Method | URI | Controller@Method |
|--------|-----|-------------------|
| GET | `/site/post` | `cpuController@postraisi` |
| GET | `/pingpong/epay` | `payController@connect` |
| ANY | `/pingpong/backepay` | `payController@backpay` |
| ANY | `/charge/l/back` | `BnplChargeController@back` |
| POST | `/charge/l/{token}/pay` | `BnplChargeController@pay` |
| GET | `/charge/l/{token}` | `BnplChargeController@show` |
| GET | `/buy` | `PublicController@buy` |
| GET | `/clan` | `PublicController@clan` |
| GET | `/callof` | `PublicController@callof` |
| GET | `/sold` | `PublicController@sold` |
| GET | `/warzone` | `PublicController@warzone` |
| GET | `/othergames` | `PublicController@othergames` |
| GET | `/channelpage` | `PublicController@channelpage` |
| GET | `testpay` | (view `testpay`) |
| GET | `rules` | `PublicController@rules` |
| GET | `privacy-policy` | `PublicController@privacypolicy` |
| GET | `about` | `PublicController@about` |
| GET | `/search/r` | `postformController@search` |
| GET | `pay` | (closure — redirect to `/r/{row_acc}`) |
| GET | `/changestyle/{noe}` | `styleController@change` |
| GET | `/loyaltypoints` | `PublicController@loyaltyPoints` |
| GET | `/regtour` | `TournamentController@index` |
| GET | `/leaderboard/sellers` | `LeaderboardController@leaderboard_sellers` |
| GET | `/leaderboard/buyers` | `leaderboardController@leaderboard_buyers` |
| GET | `/leaderboard/ucs` | `leaderboardController@leaderboard_uc` |
| GET | `/leaderboard/wallets` | `leaderboardController@leaderboard_wallet` |
| ANY | `post/tour/baack` | `TournamentController@callback` |
| GET | `r/{row}` | `PublicController@showListing` |
| GET | `t/{row}/{keyconvart?}` | `PublicController@finalizeListing` |
| GET | `411...vedio/{row}` | `ListingController@triggerVideoNotification` |
| GET | `code/takhfif/buy/emal` | `OrderController@applyDiscount` |
| GET | `amar/video/plus/{noe}` | `PublicController@amarVideoPlusSeen` |
| ANY | `msg/sell` | `ListingController@payback` |
| ANY | `msg/buyback` | `OrderController@paybuyback` |
| GET | `/sell` | `ListingController@sell` |
| GET | `/uc` | `UCController@uc` |
| GET | `/uc2` | `UCController@uc2` |
| ANY | `/uc/buy/back` | `UCController@ucbuyback` |
| GET | Various obfuscated admin URIs | `AdminPanelController@*`, `cpuController@*`, `analizController@*`, `walletController@*` |
| ANY | `cms/sendtel` | `ListingController@ajaxSendToTelegram` |
| GET | `a/{price}` | `PaymentController@payA` |
| GET | `apaypal/{price}/{crypto?}` | `LaravelPayeerCheckoutController@paypalaport` |
| ANY | `backpaypal` | `LaravelPayeerCheckoutController@backpaypalaport` |
| POST | `pa` | `PaymentController@payA` |
| ANY | `/pay/a` | `PaymentController@callbackA` |
| GET | `sendtel` | `PublicController@sendTel` |
| GET | `video` | `PublicController@video` |
| ANY | `msg/sendtel` | `ListingController@promotionCallback` |
| GET | `/price` | `PricingController@index` |
| GET | `/courses` | `CourseController@index` |
| ANY | `/post/buy/courses/security/payback` | `CourseController@callbackSecurity` |
| GET | `/earn_money_youtube` | `CourseController@youtube` |
| ANY | `/post/buy/courses/youtube/payback` | `CourseController@callbackYoutube` |
| ANY | `/post/price/reg/payback` | `PricingController@callback` |
| GET | `/request` | `CustomRequestController@index` |
| ANY | `mahdi/api/send` | `mahdiController@send` |
| ANY | `mahdi/api/get` | `mahdiController@get` |
| GET | Various legacy utility URIs | `cpuController@*` |
| ANY | `noscrf/20563Q...verifyRowCMS` | `AdminPanelController@verifyRowCMS` |
| POST | `noscrf/20563Q...manageUserVerification` | `AdminPanelController@manageUserVerification` |
| POST | `noscrf/20563Q...heartUserEhraz` | `AdminPanelController@heartUserEhraz` |
| POST | `noscrf/20563Q...changeusernameuser` | `AdminPanelController@changeUsername` |
| POST | `post/agreag/setssyes` | `cpuController@setssyes` |
| GET | `Ge518...MadeLine/*` | `MadeLine@*` (5 routes) |
| GET | `/home` | `HomeController@index` |
| GET | `/logout` | `Auth\LoginController@logout` |

#### Auth routes inside `pubgdomin` (`Auth::routes()`)

Standard Laravel auth routes (login, register, password reset, etc.) are registered via `Auth::routes()` at line 460.

#### `authuserMiddleware` sub-group (inside `pubgdomin`)

| Method | URI | Controller@Method |
|--------|-----|-------------------|
| GET | `/courses/sceaR...regcourse` | `CourseController@regcourse` |

#### `auth` sub-group (inside `pubgdomin`)

| Method | URI | Controller@Method |
|--------|-----|-------------------|
| POST | `/request/reg` | `CustomRequestController@reg` |
| ANY | `/post/request/reg/payback` | `CustomRequestController@payback` |
| GET | `moaref` | `HomeController@moaref` |
| GET | `sendaccount` | `HomeController@sendaccount` |
| GET | `walletlogs` | `HomeController@walletlogs` |
| GET | `information` | `HomeController@information` |
| GET | `admin` | `HomeController@index` |
| GET | `/post/sell/change/panel` | `HomeController@selledit` |
| GET | `post/change/ajaxchange` | `ListingController@ajaxChange` |
| GET | `/reg/auto/panel/number/{numbersub}` | `AdminPanelController@autoRegisterUser` |

### World Cup 2026 Routes (public)

| Method | URI | Controller@Method |
|--------|-----|-------------------|
| GET | `/world_cup_2026` | `world_cup_2026Controller@index` |
| GET | `/world_cup_2026/setup` | `world_cup_2026Controller@setup` |
| POST | `/world_cup_2026/setup` | `world_cup_2026Controller@setupPost` |
| GET | `/world_cup_2026/check-nickname` | `world_cup_2026Controller@checkNickname` |
| GET | `/world_cup_2026/matches` | `world_cup_2026Controller@matches` |
| GET | `/world_cup_2026/knockout` | `world_cup_2026Controller@knockout` |
| POST | `/world_cup_2026/predict` | `world_cup_2026Controller@predict` |
| GET | `/world_cup_2026/leaderboard` | `world_cup_2026Controller@leaderboard` |
| GET | `/world_cup_2026/profile` | `world_cup_2026Controller@profile` |
| GET | `/world_cup_2026/groups` | `world_cup_2026Controller@groups` |
| GET | `/world_cup_2026/bracket` | `world_cup_2026Controller@bracket` |
| GET | `/world_cup_2026/champion` | `world_cup_2026Controller@champion` |
| POST | `/world_cup_2026/champion` | `world_cup_2026Controller@championPost` |

### WC2026 Admin Routes (`auth` middleware only — controller checks `WC_ADMIN_ID`)

| Method | URI | Controller@Method |
|--------|-----|-------------------|
| GET | `/wc2026/admin` | `WcAdminController@index` |
| GET | `/wc2026/admin/teams` | `WcAdminController@teams` |
| POST | `/wc2026/admin/teams` | `WcAdminController@storeTeam` |
| PUT | `/wc2026/admin/teams/{id}` | `WcAdminController@updateTeam` |
| GET | `/wc2026/admin/matches` | `WcAdminController@matches` |
| POST | `/wc2026/admin/matches` | `WcAdminController@storeMatch` |
| DELETE | `/wc2026/admin/matches/{id}` | `WcAdminController@deleteMatch` |
| POST | `/wc2026/admin/matches/{id}/result` | `WcAdminController@setResult` |
| POST | `/wc2026/admin/champion` | `WcAdminController@awardChampionPoints` |
| GET | `/wc2026/admin/users` | `WcAdminController@users` |
| GET | `/wc2026/admin/users/{userId}` | `WcAdminController@userDetail` |
| POST | `/wc2026/admin/generate-bots` | `WcAdminController@generateBots` |
| GET | `/wc2026/admin/suspicious` | `WcAdminController@suspiciousPredictions` |
| POST | `/wc2026/admin/suspicious/delete` | `WcAdminController@deleteSuspicious` |
| POST | `/wc2026/admin/backfill-bots` | `WcAdminController@backfillBots` |
| POST | `/wc2026/admin/generate-bot-predictions` | `WcAdminController@generateBotPredictions` |
| GET | `/wc2026/admin/generate-knockout` | `WcAdminController@generateKnockout` |
| POST | `/wc2026/admin/generate-knockout` | `WcAdminController@storeKnockout` |
| GET | `/wc2026/admin/knockout-results` | `WcAdminController@knockoutResultsPreview` |
| POST | `/wc2026/admin/knockout-results` | `WcAdminController@applyKnockoutResults` |
| GET | `/wc2026/admin/matches/{id}/bot-predictions` | `WcAdminController@botPredictions` |
| POST | `/wc2026/admin/matches/{id}/bot-predictions` | `WcAdminController@updateBotPredictions` |

### Bot Management Routes (`web` + `auth`)

| Method | URI | Controller@Method |
|--------|-----|-------------------|
| POST | `/bot/set-webhook` | `BotController@setWebhook` |
| POST | `/bot/remove-webhook` | `BotController@removeWebhook` |
| GET | `/bot/webhook-info` | `BotController@getWebhookInfo` |

---

## 2. MIDDLEWARE REGISTRATIONS (Kernel.php)

### Global Middleware (every request)

1. `TrustProxies::class`
2. `HandleCors::class` (Fruitcake)
3. `PreventRequestsDuringMaintenance::class`
4. `ValidatePostSize::class`
5. `TrimStrings::class`
6. `ConvertEmptyStringsToNull::class`
7. **`checkdomainMiddleware::class`** — resolves `namesite` from Host header (pubg/pubgen/hamsterkey/state/callof)

### `web` Middleware Group

1. `EncryptCookies::class`
2. `AddQueuedCookiesToResponse::class`
3. `StartSession::class`
4. `ShareErrorsFromSession::class`
5. `VerifyCsrfToken::class`
6. `SubstituteBindings::class`
7. **`varibaleInformationMiddleware::class`** — loads site-wide i18n config (`var_infor`) into every request; switches DB connection for hamsterkey domains
8. **`RestorePayContext::class`** — restores payment session context from Cache when gateway callbacks arrive with empty sessions (Saman/Behtamta/BNPL)
9. **`TrackVisitor::class`** — live visitor tracking to `nx_online` table (page views, UA, trail, bot detection; fail-open)

### `api` Middleware Group

1. `throttle:api`
2. `SubstituteBindings::class`

### Named Route Middleware

| Key | Class |
|-----|-------|
| `auth` | `Authenticate::class` |
| `auth.basic` | `AuthenticateWithBasicAuth::class` |
| `cache.headers` | `SetCacheHeaders::class` |
| `can` | `Authorize::class` |
| `guest` | `RedirectIfAuthenticated::class` |
| `password.confirm` | `RequirePassword::class` |
| `signed` | `ValidateSignature::class` |
| `throttle` | `ThrottleRequests::class` |
| `verified` | `EnsureEmailIsVerified::class` |
| `pubgdomin` | `pubgcheckdomainMiddleware` — blocks unless `namesite ∈ {pubg, pubgen, callof}` |
| `newstatedomin` | `newstatedomincheckdomainMiddleware` — blocks unless `namesite == 'state'` |

---

## 3. CUSTOM MIDDLEWARE BUSINESS RULES

### `checkdomainMiddleware` (GLOBAL)
Maps host → `namesite`: `pubg-sell.ir`/`pubgsell.com`→`pubg`/`pubgen`, `callof-sell.ir`→`callof`, `hamsterkey.shop`→`hamsterkey`, `new-state.ir`→`state`. Injects into every request.

### `pubgcheckdomainMiddleware` (`pubgdomin`)
**Domain gate**: Only allows `namesite ∈ {pubg, pubgen, callof}`. All other domains redirect to `/`. This protects ~80% of business routes.

### `newstatedomincheckdomainMiddleware` (`newstatedomin`)
**Domain gate**: Only allows `namesite == 'state'`. Protects the `/news` route for the New-State domain.

### `varibaleInformationMiddleware` (web group)
Loads i18n/site config via `languageController::getinformationallsite()` → injects `var_infor` array into every request. Switches DB connection to `mysqluser_hamster_key` on hamsterkey domains.

### `RestorePayContext` (web group)
Payment session recovery: when gateway callbacks (Saman `ResNum`, Behtamta `reference`, BNPL `bkey`/`providerId`) arrive, restores `pgsl_*` session keys from Cache. Prevents "invalid transaction" errors from lost sessions in in-app browsers (Telegram, Instagram, Safari). Never overwrites existing session values.

### `TrackVisitor` (web group)
Live visitor analytics to `nx_online` table: session ID, user ID, UA parsing (browser/OS/device/bot), page trail (last 40 pages), referrer. Probabilistic cleanup of rows older than 3 days (1/80 chance per request). Skips admin panel, AJAX, non-HTML, and static assets. **Fail-open**: all errors silently ignored.

### `amarMiddleware`
Legacy visitor counter: increments `visit` and `personvisit` in `amar` table. Sets cookie `c5r4gra` to deduplicate unique visitors. Sets default `stylechange` cookie.

---

## 4. AUTHORIZATION & ANTI-FRAUD PATTERNS

### `AdminPanelPolicy`
```php
public function authorize(Request $request): bool { return true; }
```
**Always returns true** — legacy admin routes are "protected" only by obfuscated URLs + `pubgdomin` middleware. No real auth gate.

### WC2026 Admin
Routes use `auth` middleware, but **authorization is inside the controller** (`WC_ADMIN_ID` check in `WcAdminController`), not in middleware or policies.

### `UserVerificationController` (KYC)
Three operations:
1. **`verifyRowCMS`**: Bulk or single row status change on any table (`ss` column). Can bulk-reject users with `auth='false'` + `ss='wittaaed'`.
2. **`changeAdminEdit`**: Generic admin column edit with Telegram message refresh. On `del` status, deletes Telegram message.
3. **`manageUserVerification`**: KYC verification — matches national ID card with bank card info and phone number via external API (`authuserController::MatchCardWithNational`, `GetCardInfo`, `CardToIban`, `MatchNationalWithMobile`). Updates `statusitem`, `statuscard`, `bankname`, `depositNumber`, `name`, `iban`, `cardstatus`, `family`.

### Obfuscated Admin URLs
Admin operations (wallet changes, user verification, listing edits, password resets) are gated behind long random URL paths (e.g., `/3n5534s36z3fQQ9d3S15...`). **No auth middleware** — security by obscurity only.

### Payment Anti-Fraud (from `RestorePayContext`)
- Payment context (`pgsl_*`) snapshot stored in Cache keyed by `ResNum`/`bkey`/`providerId`
- Per-user fallback snapshot (`payctx:user:{id}`) for cross-domain session loss
- ResNum mismatch guard prevents applying wrong transaction context

### Listing Rules (from sell.blade.php view)
- **Seller fee**: 7% commission deducted from seller's price (configurable via `feeselleroff` — when `yes`, 0%)
- **Buyer fee**: Percentage added on top of seller price
- **Listing fees**: Normal = 2,000 IRR / $1, Special = 10,000 IRR / $3, Clan = 1,000 IRR / $1, VIP = $10
- **VIP threshold**: Must be >$1,000 after fee deduction
- **Seller phone hidden**: Never displayed to buyers — only admins see it
- **Contact prohibition**: No phone/ID in listings; violation → all ads deleted + negative points + fine
- **7-day post-sale support** mandatory
- **Refund policy**: Delete listing → 1,000 IRR wallet refund
- **Telegram promotion**: Normal = 1 free, Special = 2 free

---

## 5. `Game` Enum — Game Category Rules

```
Enum cases: Buy, Clan, Callof, Othergames, Warzone
```

| Property | Buy | Clan | Callof | Othergames | Warzone |
|----------|-----|------|--------|------------|---------|
| `slug()` | `buy` | `clan` | `callof` | `othergames` | `warzone` |
| `account()` | namesite-dependent (pubg→`pubg`, callof→`callof`, else→`''`) | `clan` | `callof` | `othergames` | `warzone` |
| `bgn()` | `null` | `null` | `callof` | `othergames` | `warzone` |
| `vipTake()` | 33 | 33 | 36 | 36 | 36 |
| `acrTake()` | 36 | 36 | 36 | 36 | 36 |
| `title()` | namesite-dependent (pubg→`var_infor['texttitlepagebuy']`, callof→hardcoded Persian string) | `var_infor['texttitlepageclan']` | `var_infor['texttitlepagecallof']` | `var_infor['texttitlepageothergames']` | `var_infor['texttitlepagewarzone']` |

Key rules:
- **Buy** page is namesite-aware: same route serves PUBG, Call of Duty, or other content based on domain
- **VIP slice cap** is 33 for Buy/Clan, 36 for all others
- **bgn** view param only rendered for Callof/Othergames/Warzone (controls UI variant)
- Callof has a **hardcoded title quirk** (legacy behavior preserved)

---

## 6. THROTTLING SUMMARY

| Throttle | Where | Behavior |
|----------|-------|----------|
| `throttle:public_post` | 3 standalone POST routes (hamster login, user login) | Per-IP POST rate limit |
| `throttle:public_post` | ~30 POST routes inside `pubgdomin` group | Same rate limit on all business POSTs (sell, buy, UC, admin edits, payment, etc.) |
| `throttle:api` | `api` middleware group | Standard API throttle |
| `throttle:3,1` | Commented-out legacy route | 3 requests per minute (disabled) |
