# Subagent report `ses_f602f2421ffeDVdmOzP2wHtgXy`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602f5c56ffe3zAYMEOR0EOvXz`
- title: Explore routes and controllers (@explore subagent)
- started: 2026-09-14T12:07:40Z
- messages: 9
- tokens in/out/reasoning: 138328/12986/0

---

Exploration complete. Here is the exhaustive extraction of all business-domain information, with absolute file paths.

---

# 1. Routes — `/home/me/Documents/projects/pubg-sell.ir/routes/web.php` (601 lines)

## 1.1 Routes matching your domain keywords (method → URI → controller@method → middleware)

### buy
| Method | URI | Controller@method | Middleware |
|---|---|---|---|
| GET | `/buy` | `PublicController@buy` | `pubgdomin` group |
| POST | `/post/buy/acc` | `OrderController@paybuy` | `pubgdomin` + `throttle:public_post` |
| ANY | `msg/buyback` | `OrderController@paybuyback` | `pubgdomin` |
| ANY | `/uc/buy/back` | `UCController@ucbuyback` | `pubgdomin` |
| POST | `/uc/buy` | `UCController@ucbuy` | `pubgdomin` + `throttle:public_post` |
| GET | `code/takhfif/buy/emal` | `OrderController@applyDiscount` | `pubgdomin` |
| POST | `/post/buy/courses/security` | `CourseController@buySecurity` | `pubgdomin` + `throttle:public_post` |
| POST | `/post/buy/courses/youtube` | `CourseController@buyYoutube` | `pubgdomin` + `throttle:public_post` |
| ANY | `/post/buy/courses/security/payback` | `CourseController@callbackSecurity` | `pubgdomin` |
| ANY | `/post/buy/courses/youtube/payback` | `CourseController@callbackYoutube` | `pubgdomin` |
| GET | `pay` (→ redirects to `/r/{row_acc}`) | closure | `pubgdomin` |
| GET | `/price` → `PricingController@index` (name `price`) | `pubgdomin` |
| POST | `/price/reg` → `PricingController@requestPricing` | `pubgdomin` + `throttle:public_post` |
| ANY | `/post/price/reg/payback` → `PricingController@callback` | `pubgdomin` |

### sell
| Method | URI | Controller@method | Middleware |
|---|---|---|---|
| GET | `/sell` | `ListingController@sell` | `pubgdomin` |
| POST | `post/sell/{account}` | `ListingController@sellpost` | `pubgdomin` + `throttle:public_post` |
| POST | `post/posttaidnahaei` | `ListingController@finalizeWithImages` | `pubgdomin` + `throttle:public_post` |
| ANY | `msg/sell` | `ListingController@payback` (name `backsellurl`) | `pubgdomin` |
| GET | `t/{row}/{keyconvart?}` | `PublicController@finalizeListing` (name `taiiednameurl`) | `pubgdomin` |
| GET | `post/change/ajaxchange` | `ListingController@ajaxChange` | `pubgdomin` |
| POST | `post/sendtel` | `ListingController@promoteToTelegram` | `pubgdomin` + `throttle:public_post` |
| POST | `post/video` | `ListingController@uploadVideo` | `pubgdomin` + `throttle:public_post` |
| ANY | `cms/sendtel` | `ListingController@ajaxSendToTelegram` | `pubgdomin` |
| GET | `40110133tpu9uhc990wN0WX0RMPw2D/vedio/{row}` | `ListingController@triggerVideoNotification` | `pubgdomin` |
| POST | `post/sendaccount` | `HomeController@sendaccountpost` | `pubgdomin` + `throttle:public_post` |
| GET | `sendaccount` (name `sendaccount`) | `HomeController@sendaccount` | `pubgdomin` (also inside `authuserMiddleware` group) |
| GET | `/post/sell/change/panel` | `HomeController@selledit` | `pubgdomin` + `authuserMiddleware` |

### listing (public display / storefront)
| Method | URI | Controller@method | Middleware |
|---|---|---|---|
| GET | `/` | `PublicController@index` | none |
| GET | `/buy` | `PublicController@buy` | `pubgdomin` |
| GET | `/clan` | `PublicController@clan` | `pubgdomin` |
| GET | `/callof` | `PublicController@callof` | `pubgdomin` |
| GET | `/warzone` | `PublicController@warzone` | `pubgdomin` |
| GET | `/othergames` | `PublicController@othergames` | `pubgdomin` |
| GET | `/channelpage` | `PublicController@channelpage` | `pubgdomin` |
| GET | `/sold` | `PublicController@sold` | `pubgdomin` |
| GET | `r/{row}` | `PublicController@showListing` | `pubgdomin` |
| GET | `t/{row}/{keyconvart?}` | `PublicController@finalizeListing` | `pubgdomin` |
| GET | `/search/r` | `postformController@search` | `pubgdomin` |
| GET | `/uploads/{noe}/{file}` | `PublicController@getMedia` | none |
| GET | `/courses/{course}/{noe}/{file}` | `CourseController@getMedia` | none |
| GET | `amar/video/plus/{noe}` | `PublicController@amarVideoPlusSeen` | `pubgdomin` |
| GET | `/site/post` | `cpuController@postraisi` | `pubgdomin` |

### home
| Method | URI | Controller@method | Middleware |
|---|---|---|---|
| GET | `/home` | `HomeController@index` (name `home`) | (Auth::routes + pubgdomin group; HomeController constructor applies `auth`) |
| POST | `/pannel/post/information` | `HomeController@informationpost` | `pubgdomin` + `throttle:public_post` |
| GET | `walletlogs` | `HomeController@walletlogs` | `pubgdomin` + `authuserMiddleware` |
| GET | `information` | `HomeController@information` | `pubgdomin` + `authuserMiddleware` |
| GET | `moaref` (name `moaref`) | `HomeController@moaref` | `pubgdomin` + `authuserMiddleware` |
| GET | `sendaccount` (name `sendaccount`) | `HomeController@sendaccount` | `pubgdomin` + `authuserMiddleware` |
| GET | `admin` | `HomeController@index` | `pubgdomin` + `authuserMiddleware` |
| GET | `/post/sell/change/panel` | `HomeController@selledit` | `pubgdomin` + `authuserMiddleware` |

### dashboard
There is **no literal `dashboard` URI**. The dashboard surface is served via `/admin` (`HomeController@index` → view `home4`), `/home`, and auth-dashboard blade views (`auth.dashboard.*`: `sendtel`, `video`, `loyaltypoints`, `sell`, `viea`, `taed`).

### order / checkout
| Method | URI | Controller@method | Middleware |
|---|---|---|---|
| POST | `/post/buy/acc` | `OrderController@paybuy` | `pubgdomin` + `throttle:public_post` |
| ANY | `msg/buyback` | `OrderController@paybuyback` | `pubgdomin` |
| GET | `code/takhfif/buy/emal` | `OrderController@applyDiscount` | `pubgdomin` |
| GET | `/payment/process` | `PaymentController@process` (name `payment.process`) | none |
| GET | `a/{price}` | `PaymentController@payA` | `pubgdomin` |
| POST | `pa` | `PaymentController@payA` | `pubgdomin` (also `throttle:public_post`) |
| ANY | `/pay/a` | `PaymentController@callbackA` | `pubgdomin` |
| GET | `apaypal/{price}/{crypto?}` | `LaravelPayeerCheckoutController@paypalaport` (name `paypalaport`) | `pubgdomin` |
| ANY | `backpaypal` | `LaravelPayeerCheckoutController@backpaypalaport` (name `backpaypalaport`) | `pubgdomin` |
| GET | `/pingpong/epay` | `payController@connect` | `pubgdomin` |
| ANY | `/pingpong/backepay` | `payController@backpay` | `pubgdomin` |
| GET | `testpay` | closure → `view('testpay')` | `pubgdomin` |
| POST | `/post/request/reg` | `CustomRequestController@reg` | `auth` (inside `pubgdomin` group) |
| ANY | `/post/request/reg/payback` | `CustomRequestController@payback` | `auth` (inside `pubgdomin` group) |

### wallet (including BNPL wallet-charge links — پرداخت قسطی)
| Method | URI | Controller@method | Middleware |
|---|---|---|---|
| GET | `walletlogs` | `HomeController@walletlogs` | `pubgdomin` + `authuserMiddleware` |
| ANY | `/charge/l/back` | `BnplChargeController@back` | `pubgdomin` |
| POST | `/charge/l/{token}/pay` | `BnplChargeController@pay` | `pubgdomin` |
| GET | `/charge/l/{token}` (regex `[A-Za-z0-9]+`) | `BnplChargeController@show` | `pubgdomin` |
| POST | `/3n5534s36z3fQQ9d3S15Jsjkit921s6g/o6rUR0M0tA827yF81HaJ70236ds/nG73TU3Z0uK6ZA32tA66553Q03uP0H5u7E` | `walletController@adminchange` | `pubgdomin` + `throttle:public_post` |
| POST | `.../loyalty` (same secret prefix) | `walletController@adminchangeloyalty` | `pubgdomin` + `throttle:public_post` |
| GET | `/84D0z4thP8xYCqg4u6m58j7K38177S/5TNb6UoR29R84W8J22MY73u8091dyz` | `walletController@giftchargeall` | `pubgdomin` |
| GET | `/leaderboard/wallets` | `leaderboardController@leaderboard_wallet` (name `leaderboard.wallet`) | `pubgdomin` |

### referral (moaref)
| Method | URI | Controller@method | Middleware |
|---|---|---|---|
| GET | `/mf/{codemoaref}` | `moarefController@createcoockie` | none |
| POST | `/post/moaref/register` | `moarefController@moarefregister` | `pubgdomin` + `throttle:public_post` |
| GET | `moaref` (name `moaref`) | `HomeController@moaref` | `pubgdomin` + `authuserMiddleware` |
| GET | `/loyaltypoints` | `PublicController@loyaltyPoints` | `pubgdomin` |
| GET | `/leaderboard/sellers` | `LeaderboardController@leaderboard_sellers` (name `leaderboard.sellers`) | `pubgdomin` |

### clash
The word "clash" appears in web.php **only inside commented-out blocks** (lines 78–112, 229–235 — legacy `Clash::chunk` HTML-strip jobs). Active `use` at line 13 (`use App\Models\clash;`) and no live route. The **legacy `clash` model is used at runtime in `OrderController::paybuy`** (`$account = clash::find($rowacc);`), not in routes.

### scrape
**No scrape routes exist in web.php** (no route definitions matching "scrape"). Nothing was found under that keyword.

### storefront / public
- Total public surface handled by `PublicController` (all under `pubgdomin` group except `/`, `/uploads/{noe}/{file}`, `/contact`): index, buy, clan, callof, othergames, warzone, channelpage, sold, about, privacy-policy, rules, showListing, finalizeListing, getMedia, sendTel, video, amarVideoPlusSeen, loyaltyPoints, connect (contact).

## 1.2 Notable non-domain routes in web.php (context)
- **World Cup 2026** (lines 28–66): `/world_cup_2026/*` public prediction routes + `/wc2026/admin/*` (all wrapped in `auth` middleware).
- `/contact` → `PublicController@connect`; `/news` → `PublicController@newsState` (middleware `newstatedomin`).
- Login/social: `loginwithsocial/{noe}`, `backloginwithsocial/{noe}`, `/loginkey`, `/loginuser_RTDJegs` (POST, throttled), `/loginuser/sep2` (POST, throttled).
- Media: `/uploads/{noe}/{file}`, `/courses/{course}/{noe}/{file}`.
- Push notifications: POST `/push/subscribe`, GET `/push/active` (PushController, fail-soft).
- Telegram bot: POST/GET `/bot/webhook` (name `bot.webhook`); `bot/*` admin group with middleware `['web','auth']`.
- Payments/checkout legacy aliases: `/payment/process`, `a/{price}`, `apaypal/{price}/{crypto?}`, `backpaypal`, `/pingpong/epay`, `/pingpong/backepay`.
- Secret/encoded admin endpoints (obfuscated URIs): `AdminPanelController` (manageDiscountCode at `include/8gh74r89h49rt84h9yhYs40613c/createcode`, manageReceipt, changeAdminEdit, changeAdminEditUC, updateUCStatus, changeCoursesUC, sendPMSell, forceResetPassword, getLoginLink, forgetMe, logsAdmin, loginCMS, loginCMSRegister, verifyRowCMS, manageUserVerification, heartUserEhraz, changeUsername, autoRegisterUser, ifreamUserCMS), `cpuController` (getrandomcode, findnamekhoob, smsvideo, smsalluser, setnopinssyes, setssyes, postraisi, ehraz_set_all_to_reload, loginuser), `walletController` (adminchange, adminchangeloyalty, giftchargeall), `analizController@analiz`, `MadeLine` debug routes, `mahdiController` api send/get.
- Static public pages: `rules`, `privacy-policy`, `about`, `channelpage`, `loyaltypoints`, `regtour`.
- Leaderboards: sellers, buyers, ucs, wallets.
- Courses: `/courses`, `/earn_money_youtube`, `/courses/sceaR9G6763Qn9QN80DF271698yp3u/6g5BR8aL41KnA10w844a49I9no57tS` (authuserMiddleware).
- `/home` + `/logout` registered outside the pubgdomin group (lines 545–546).
- `/pma-sso` (phpMyAdmin SSO via Redis session), `/setarchiveuc/18EknSq297X66St13e0n`, `/getrandomcode`, `/test_translate`.

---

# 2. PublicController — `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/PublicController.php` (139 lines)

Thin route handlers that delegate ALL rendering to `StorefrontService` (constructor-injected, `protected StorefrontService $storefront`). Full method inventory:

| Method | Signature | Behavior |
|---|---|---|
| `__construct` | `__construct(protected StorefrontService $storefront)` | DI of storefront service |
| `getsortvalue` | `public static function getsortvalue($reg): array` | **Static**; delegates to `StorefrontService::sortValue($reg)` returning `[key, dir]`. Consumed by `postformController.php:129`. |
| `index` | `public function index(Request $reg)` | Landing page → `$this->storefront->index($reg)` |
| `buy` | `public function buy(Request $reg)` | → `category(Game::Buy, $reg)` |
| `clan` | `public function clan(Request $reg)` | → `category(Game::Clan, $reg)` |
| `callof` | `public function callof(Request $reg)` | → `category(Game::Callof, $reg)` |
| `othergames` | `public function othergames(Request $reg)` | → `category(Game::Othergames, $reg)` |
| `warzone` | `public function warzone(Request $reg)` | → `category(Game::Warzone, $reg)` |
| `channelpage` | `public function channelpage(Request $reg)` | → `storefront->channelpage($reg)` (not a Game filter) |
| `sold` | `public function sold(Request $reg)` | → `storefront->sold($reg)` |
| `about` | `public function about(Request $reg)` | `view($reg->namesite == 'pubgen' ? 'abouten' : 'about')` |
| `privacypolicy` | `public function privacypolicy()` | `view('rulesen')` |
| `rules` | `public function rules(Request $reg)` | `view($reg->namesite == 'pubgen' ? 'rulesen' : 'rules')` |
| `showListing` | `public function showListing(Request $reg, $row)` | → `storefront->showListing($reg, $row)` (single listing details) |
| `finalizeListing` | `public function finalizeListing($row, $keyconvart = null)` | → `storefront->finalizeListing($row, $keyconvart)` (finalize/verify listing; `$keyconvart` = auth token enables edit mode) |
| `getMedia` | `public function getMedia($noe, $file)` | → `storefront->getMedia($noe, $file)` (map/video files) |
| `sendTel` | `public function sendTel()` | `view('auth.dashboard.sendtel')` |
| `video` | `public function video()` | `view('auth.dashboard.video')` |
| `amarVideoPlusSeen` | `public function amarVideoPlusSeen(Request $reg, $noe)` | → `storefront->amarVideoPlusSeen($reg, $noe)` (seen/video counters) |
| `loyaltyPoints` | `public function loyaltyPoints()` | `view('auth.dashboard.loyaltypoints')` |
| `backlinkUC` | `public function backlinkUC(Request $reg)` | → `storefront->backlinkUC($reg)` (UC backlink counter) |
| `backlinkCourses` | `public function backlinkCourses(Request $reg)` | → `storefront->backlinkCourses($reg)` (course backlink counter) |
| `convertAccountTypeToPersian` | `public static function convertAccountTypeToPersian($account)` | **Static passthrough** → `StorefrontService::convertAccountTypeToPersian($account)` |

Note: methods `connect` (route `/contact`), `newsState` (route `/news`) are referenced by routes but **not defined in this file** — `connect`/`newsState` do not appear here, so they must live elsewhere (likely a trait/base or they were removed; only the 20 methods above exist in the file).

---

# 3. HomeController — `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/HomeController.php` (210 lines)

Constructor: `__construct()` → `$this->middleware('auth');` — **entire controller requires authentication**.

| Method | Signature | Behavior |
|---|---|---|
| `information` | `information(Request $reg)` | If `namesite == 'pubgen'` → redirect `/admin`; else `view('information')` |
| `moaref` | `moaref()` | `view('moaref')` (referral page) |
| `validateCardNumber` | `validateCardNumber($cardNumber): bool` | Luhn check: empty or ≠16 digits → false; Luhn sum mod 10 == 0 |
| `checkNationalCode` | `checkNationalCode($code): bool` | Iranian national code validation (10 digits, not all-same, checksum via `sum % 11` parity logic) |
| `informationpost` | `informationpost(Request $reg)` | KYC flow. If user `ss == null` OR `auth == 'false'`: validates nationalCode + birthDate1/2/3 + cardNumber. Converts via `LegacyInputService::convertToInit`; pads birthDate parts (year 4 digits, month/day 2 digits) into `birthDate = birthDate1.birthDate2.birthDate3`. Rejects duplicates (same `birthDate`, `nationalCode`, `cardNumber`). Calls `authuserController::CardToIban($cardNumber)` to fill user `bankname`, `depositNumber`, `iban`, `cardstatus`, `name`, `family`. Calls `MatchNationalWithMobile` → `statuscard` (1/0/'unknown'); `MatchCardWithNational` → `statusitem` (1/0/'unknown'). Sets `nationalCode`, `birthDate`, `ip` (request ip), `cardNumber`, increments `numauth`, sets Jalaali `datatime` (Asia/Tehran, or Europe/London for pubgsell.com), sets `ss = 'wittaaed'`, saves, redirects `/home`. Error messages (Persian): invalid card (`شماره کارت نامعتبر می باشد!`), invalid national code (`کد ملی نامعتبر می باشد!`), bad input (`اطلاعات ارسالی نادرست می باشد.!`), already verified (`شما قبلا احراز هویت شده اید!`), duplicate info (`این اطلاعات رو قبلا ثبت کردید ...`). |
| `walletlogs` | `walletlogs()` | `view('walletlogs')` |
| `selledit` | `selledit(Request $reg)` | Reads `$reg->id` + `$reg->key`; `Listing::where(['id' => $id, 'auth_token' => $key, 'status' => ListingStatus::Active])->first()`; if not found → `die('اطلاعات ارسالی اشتباه می باشد')`; else `view('auth.dashboard.sell', ['clashnoereq' => $listing])` |
| `index` | `index()` | **Home page**: `view('home4')` — **no data loaded** (no featured listings, no categories, no stats; purely the `home4` blade view). |
| `sendaccount` / `sendaccountpost` | (route-referenced) | Defined in routes but **not present in this file**. |

Referenced models: `App\Models\P3\Listing`, `App\Models\User`, `App\Models\sbpayment`, enum `App\Enums\ListingStatus`.

---

# 4. ListingStatus enum — `/home/me/Documents/projects/pubg-sell.ir/app/Enums/ListingStatus.php` (21 lines)

```php
namespace App\Enums;

enum ListingStatus: int
{
    case Active = 0;
    case Sold = 1;
    case Pending = 2;
    case Banned = 3;

    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعال',          // "Active"
            self::Sold => 'فروخته شده',      // "Sold"
            self::Pending => 'در انتظار',    // "Pending"
            self::Banned => 'مسدود',         // "Banned"
        };
    }
}
```

**All cases and values:**
- `Active = 0` → 'فعال'
- `Sold = 1` → 'فروخته شده'
- `Pending = 2` → 'در انتظار'
- `Banned = 3` → 'مسدود'

**Methods:** exactly one — `label(): string` (Persian label via `match`). No color/hex method exists.

---

# 5. Listing model — found at `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Listing.php` (184 lines)

**Important:** the file does NOT exist at `app/Models/Listing.php`. The canonical model is under the `App\Models\P3` namespace (database connection `pubg_sell_clean`). There is ALSO a legacy `clash` model (see §6).

## 5.1 Class definition
- `namespace App\Models\P3`
- `class Listing extends Model`
- `protected $connection = 'pubg_sell_clean';`
- `use HasFactory;`

## 5.2 `$fillable` (32 fields)
```
user_id, auth_token, name, name_en, level, map_image, serial_number,
price, price_en, register_price, discount_preset, member_count, status,
account, video_url, seen_count, comment_text, comment_en, referral_code,
is_pin, is_english, payment_type, telegram_counter, telegram_message_id,
telegram_message_en_id, telegram_message_vip_id, seenvideo, noelogin,
noelogin2, link3pubg2, link4pubg
```

## 5.3 `$casts`
| Attribute | Cast |
|---|---|
| `level` | `integer` |
| `price` | `integer` |
| `price_en` | `integer` |
| `register_price` | `integer` |
| `discount_preset` | `integer` |
| `member_count` | `integer` |
| `seen_count` | `integer` |
| `telegram_counter` | `integer` |
| `is_pin` | `boolean` |
| `is_english` | `boolean` |
| `seenvideo` | `boolean` |
| `status` | `ListingStatus::class` (**enum cast**) |

## 5.4 Accessibility accessors
- `getCreatedAtFaAttribute(): ?Jalalian` — `Jalalian::fromCarbon($this->created_at)` or null
- `getUpdatedAtFaAttribute(): ?Jalalian` — same pattern (Jalaali dates)

## 5.5 Relationships
| Name | Type | Definition |
|---|---|---|
| `user()` | `BelongsTo` | `belongsTo(User::class)` |
| `purchases()` | `HasMany` | `hasMany(Purchase::class)` |
| `comments()` | `HasMany` | `hasMany(Comment::class)` |
| `regPrices()` | `HasMany` | `hasMany(RegPrice::class)` |

## 5.6 Scopes
| Scope | Logic |
|---|---|
| `active` | `where('status', ListingStatus::Active)` |
| `pinned` | `where('is_pin', true)` |
| `english` | `where('is_english', true)` |
| `public` | `where('status', ListingStatus::Active)` (alias of active) |
| `ordered(Builder $query, ?string $sortBy = null, ?string $dir = null): Builder` | Defaults from `config('listing.sorts.default', ['key' => 'id', 'dir' => 'DESC'])`. Only `'price'` and `'level'` accepted as sort keys; only `'ASC'`/`'DESC'` accepted as direction; `orderBy($key, $direction)` |

## 5.7 Static query helpers (all return `Collection` unless noted)
| Signature | Logic |
|---|---|
| `latestActive(int $limit = 20): Collection` | `active()->latest()->limit($limit)` |
| `pinned(int $limit = 20): Collection` | `pinned()->active()->latest()->limit($limit)` |
| `pinPrecedence(int $limit = 20): Collection` | `active()->orderByDesc('is_pin')->latest()->limit($limit)` |
| `forGame(Game $game): Collection` | `active()->where('account', $game->account('pubg'))->latest()` |
| `english(int $limit = 20): Collection` | `active()->english()->latest()->limit($limit)` |
| `byUser(int $userId): Collection` | `where('user_id', $userId)->latest()` |
| `byReferralCode(string $code): Collection` | `active()->where('referral_code', $code)->latest()` |
| `popular(int $limit = 20): Collection` | `active()->orderByDesc('seen_count')->limit($limit)` |
| `findPublic(int $id): ?self` | `active()->where('id', $id)->first()` |

## 5.8 Constants
The Listing model itself declares **no PHP class constants** (no min-price/max-images consts on the model). The business constants instead live in:

**`/home/me/Documents/projects/pubg-sell.ir/config/listing.php`:**
- `vip_gate` = `env('LISTING_VIP_GATE', 20000000)` (VIP posting gate, toman)
- `exchange_dollar_toman` = `env('LISTING_EXCHANGE_DOLLAR_TOMAN', 60000)` (EN caption USD→toman)
- `presoff_tiers` ladder: `[20000000→7%], [15000000→6%], [10000000→5%], [5000000→4%], [2000000→3%], [100000→5%], [0→2%]` (duplicate 5% tier at ≥100000 preserved as legacy quirk)
- `games` list: `['pubg', 'callof', 'clan', 'othergames', 'channelpage', 'warzone', 'all']`
- `sorts`: `price` {hightolow: DESC, lowtohigh: ASC}, `lvl` {hightolow: DESC, lowtohigh: ASC}, `default` {key: id, dir: DESC}

**Image limit constants elsewhere:**
- `App\Services\Ai\AdImageHash::MAX_IMAGES = 10` (in `/home/me/Documents/projects/pubg-sell.ir/app/Services/Ai/AdImageHash.php` line 29)
- Image upload validation in `ListingController::finalizeWithImages`: `image1` required, `mimes:jpeg,jpg,png`, `max:4000` (KB ⇒ ~4 MB)

---

# 6. Supporting business-domain files discovered during exploration

## 6.1 Legacy `clash` model — `/home/me/Documents/projects/pubg-sell.ir/app/Models/clash.php` (127 lines)
- Lowercase model, `namespace App\Models`, connection default.
- `$fillable`: `username, name, nameen, lvl, imgmap, numberical, price, price_en, pricereg, rowmember, ss, attr, status, user, account, keyconvart, video, seen, seenacc, comment, comment_en, RefNum, moarefisode, datatime, presoff, payment`
- `$casts`: `price, price_en, pricereg, seen, seenacc, presoff` → integer.
- `user()`: `belongsTo(User::class, 'numberical', 'username')` — legacy owner spot (username == numberical phone).
- `scopeActive`: `where('ss', 'no')` (legacy semantics: `ss 'no'` = active, `'yes'` = sold).
- `scopePinned`: `where('attr', 'pin')`.
- `scopeVip`: `where('price', '>=', config('listing.vip_gate', 20000000))`.
- `scopeOrdered($query, $sortBy = null, $dir = null)`: same sorts map as P3 Listing (accepts 'price'|'lvl', 'ASC'|'DESC').
- `newFactory()` resolves `\Database\Factories\ClashFactory::new()`.

## 6.2 Game enum (companion to ListingStatus) — `/home/me/Documents/projects/pubg-sell.ir/app/Enums/Game.php` (101 lines)
Pure enum (no backing values):
- Cases: `Buy`, `Clan`, `Callof`, `Othergames`, `Warzone`.
- `slug(): string` — 'buy', 'clan', 'callof', 'othergames', 'warzone'.
- `account(string $namesite): string` — Buy is namesite-aware (`pubg`/`pubgen` → 'pubg'; `callof` → 'callof'; default → ''); Clan → 'clan', Callof → 'callof', Othergames → 'othergames', Warzone → 'warzone'.
- `bgn(): ?string` — slug only for Callof/Othergames/Warzone, else null.
- `vipTake(): int` — 33 for Buy/Clan, 36 otherwise.
- `acrTake(): int` — 36 everywhere.
- `title(array $varInfor, string $namesite): string` — Buy: var_infor `texttitlepagebuy` (pubg/pubgen), hardcoded Call of Duty title for callof, '' otherwise; others read `texttitlepage{slug}`.

## 6.3 StorefrontService — `/home/me/Documents/projects/pubg-sell.ir/app/Services/StorefrontService.php` (396 lines)
Single source of truth for all listing-list pages (LANE D). Key methods:
- `sortValue(Request $reg): array` — reads `config('listing.sorts')`; honors `sort_by_price` and `sort_by_lvl` query params (hightolow/lowtohigh); default `['id','DESC']`.
- `cachedCount($category, $status = 'active', $attr = null): int` — 600s cache key `listing_count_{category}_{status}_{attr}`; counts Active (or Sold) listings by `account`; `attr` 'pin'/'nonpin' filter on `is_pin`.
- `index(Request $reg)` — landing: special views for `namesite == 'state'` (title "پابجی نیو استیت | خبر گذاری...") and `'hamsterkey'` (`index_hamsterkey`). Otherwise switch on namesite: pubg/pubgen → account 'pubg', attraccount 'yes'; callof → 'callof' attraccount 'no'; default → 'pubg'/'yes'. Pagination: 33 per page (`($page - 1) * 33`). Loads:
  - `$acrvip` = Active + is_pin + account, `with('user')`, ordered, skip/take 33
  - `$acrvipcount` = cachedCount(account, 'active', 'pin')
  - `$acr` = Active + account, when attraccount=='yes' exclude pinned (`where('is_pin', false)`), `with('user')`, ordered, skip/take 33
  - `$acrcount` = cachedCount(account, 'active', 'nonpin'|null)
  - view `index` with `account, acr, acrvip, title (var_infor['titlesite']), countrow (= acrvipcount+acrcount)`.
- `category(Game $game, Request $reg)` — the 5 game pages: pagination 36/page; `noeaccount = $game->account(namesite)`; same VIP/pin query with `take($game->vipTake())` and active query with `take($game->acrTake())`; passes `p = slug()`, optional `bgn`, `title` via `$game->title()`, `countrow`.
- `channelpage(Request $reg)` — dedicated handler, account `'channelpage'`, 36/page, title `texttitlepagechannelpage`, `bgn => 'channelpage'`.
- `sold(Request $reg)` — `where('status', ListingStatus::Sold)`, 36/page, title `texttitlepagesold`, `account => 'sold'`, `p => 'sold'`.
- `showListing(Request $reg, $row)` — admin bypass via secret `$reg->s9YABe81354M2Is1d774mK11ESz14z == 'n6f00uX2URkf0E42b9e97S5Z0461Xq'`; public `whereNotIn('status', [Pending, Banned])` + `where('status', Active)` unless admin; increments `seen_count` by **3**; view `auth.dashboard.viea` with `clash`.
- `finalizeListing($row, $authToken = null)` — `$authToken` sets edit mode (`isEdit = true`); requires `Auth::check()` and `Auth::user()->username == $listing->serial_number`; allows if status Pending, or Active+isEdit; returns view `auth.dashboard.taed` with key/id/eddit.
- `getMedia($noe, $file)` — map → `/ott/uploads/map/{file}`; video → `/ott/video/{file}` and increments `seenvideo` by 3 on matching `video_url`. `abort(404)` if missing; `response()->file()`.
- `amarVideoPlusSeen(Request $reg, $noe)` — 'seen' → increment `seen_count` by 3 (by `valrow`); 'courses'/'youtube' → upsert `InformationSetting` counters `really_view_video_all_courses(_youtube)`.
- `backlinkUC` / `backlinkCourses` — session-guarded one-time increments of `var_infor` counters `backlinkuc`/`backlinkucall` and `backlinkcourses`/`backlinkcoursesall`, then redirect `/uc` / `/courses`. Tokens come from `config('site.backlinks.tokens.uc'|'courses')`.
- `convertAccountTypeToPersian($account)` (static) — pubg→پابجی, callof→کالاف, warzone→وارزون, clan→کلن, channelpage→کانال یا پیج, othergames→دیگر بازی ها, default passthrough.

## 6.4 OrderController — `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/OrderController.php` (120 lines)
- Deps: `OrderService`, `PaymentService`, `AdminFinancialService` (constructor-injected).
- `paybuy(Request $reg)` — starts purchase. `$rowacc = $reg->input('row')`; `$account = clash::find($rowacc)` (**legacy clash model**); buyer username via `AdminFinancialService::getBuyerUsername`; guests auto-registered (`ensureGuestExists`) when not authed and namesite != 'pubgen'; price via `OrderService::calculatePurchasePrice($account, $varInfor, takhfifform, paywithvaseteh, namesite)`; computes HMAC (`processOrderPayment`); writes session keys `pgsl_e575e8ys` (price), `pgsl_rowbuy` (account id), `pgsl_jvhesrlh` (username), `pgsl_LinkAPriceWallet` (paykasr=0), `pgsl_buy_owner`, `pgsl_buy_sig`, `pgsl_buy_started_at`; then `initiatePayment`.
- `paybuyback(Request $reg)` — payment callback. `AdminFinancialService::verifyPaymentCallbackFull($reg->all())`; on success `OrderService::fulfillOrder($account, $buyerUsername, $pricePaid, $refNum)`; success message "خرید شما با موفقیت انجام شد. شماره سفارش: {id}"; always `clearOrderSession()`.

## 6.5 ListingController — `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/ListingController.php` (325 lines)
- Deps: `ListingService`, `SmsService`.
- `sell(Request $reg)` — `view('auth.dashboard.sell')`.
- `sellpost(Request $reg, $account)` — requires auth (error via `toregisteranaccountyoumustlogin`); username = email (pubgen) or username; `ListingService::createListing($reg, $account, $username)`; if `payment == 'wallet'` → redirect `/t/{id}/{auth_token}`; else HMAC (`sha256` over ownerKey|priceend|id|username with `config('app.key')`), session keys `pgsl_sell_price/row/user_id/owner/sig/started_at`; payment routing: pubgen → Payeer `handlePayment($priceend, 'EUR', 'sell')`; `portaway == 'bahamta'` → bahamta pay → `/msg/sell`; default Saman Bank `initiateSamanPayment($priceend * 10, '/msg/sell')`.
- `finalizeWithImages(Request $reg)` — validates `image1: required|image|mimes:jpeg,jpg,png|max:4000`, `row`, `key`. Finds listing by `[id, auth_token]`; `processListingImages`; updates `map_image` + `status = ListingStatus::Active` (any pre-finalize state activates); posts to Telegram (`ListingTelegramService::post`); sends SMS verification code (shortcode `26610`); links wallet via `walletController::addrowforsell` if `session('pgsl_refidWallet')`; `TelegramNotifyService::sendMass("آگهی #{id} نهایی شد.")`; edit mode → `/admin`; new → success message "ثبت آگهی با موفقیت انجام شد. شماره آگهی: {id}".
- `ajaxChange(Request $reg)` — delete / promotion / update via `auth_token` check; delete: wallet fee `walletController::cpuadmin(1000, 'حذف آگهی', ...)` (not for warzone), `deleteTelegramMessage`, delete + `clearListingCache`; promotion: telegram repost limit `is_pin ? 2 : 1`, over-limit fee `cpu(1000, 'ارسال مجدد آگهی به تلگرام')`, increments `telegram_counter`; update: blacklisted fields (`id,row,auth_token,key1,key2,remember_token,image1,created_at,updated_at`); `register_price` special-cased (recalculates `price` via `calculateFinalPrice($value, $namesite, 17)` and `discount_preset` via `calculatePresoff`).
- `payback(Request $reg)` — sell-fee callback: HMAC verification vs session, then bahamta verify or `verifySamanPayment`, redirect `/t/{id}/{auth_token}`.
- `uploadVideo(Request $reg)` — `video` file, owner check via `serial_number == username`, random filename `randcode(15,15)`, move to `/ott/video/`, sets `video_url`.
- `promoteToTelegram` → redirect `/msg/sendtel`.
- `deleteTelegramMessage($idOrModel)` — deletes from chats `@jkehnchiugweicuybewoihcniur3526` and `@INFiNiTY_PUBGSELL_EU` using stored `telegram_message_id` / `telegram_message_en_id`.
- `computeOwnerKey(Request $reg): string` — `'UID:'.Auth::id()` when authed; else `'GUEST:'.sha256(ip|userAgent|sessionId)`.

## 6.6 Other route files (checked for completeness)
- `routes/api.php`, `routes/console.php`, `routes/channels.php` exist; no domain-relevant storefront/order routes were found in web.php besides what is above.

---

# Key findings summary
1. **Listing model lives at `app/Models/P3/Listing.php`** (connection `pubg_sell_clean`), NOT `app/Models/Listing.php`. A legacy lowercase `clash` model still powers the buy flow (`OrderController::paybuy`).
2. **Storefront logic is centralized in `StorefrontService`**; `PublicController` and `HomeController` are thin wrappers.
3. **`HomeController::index` (the `/home` route) loads no data** — it returns view `home4`. There is no featured/category/stats loading on the home page.
4. **ListingStatus enum**: `Active=0, Sold=1, Pending=2, Banned=3`, single `label()` method, no color method.
5. **No scrape routes exist.** No literal "dashboard"/"checkout" URIs (dashboard via `/admin`+`/home`; checkout via `/post/buy/acc`, `/payment/process`, `pa`, `a/{price}`, Payeer/Bnpl routes).
6. **Constants are config-driven**, not model constants: `listing.vip_gate = 20,000,000 toman`, `presoff_tiers` discount ladder, `listing.sorts` maps, `AdImageHash::MAX_IMAGES = 10`, and image upload limit `max:4000` KB/jpeg-jpg-png.
