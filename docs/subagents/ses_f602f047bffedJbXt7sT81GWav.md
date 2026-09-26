# Subagent report `ses_f602f047bffedJbXt7sT81GWav`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602f5c56ffe3zAYMEOR0EOvXz`
- title: Explore services and business logic (@explore subagent)
- started: 2026-09-14T12:07:48Z
- messages: 7
- tokens in/out/reasoning: 76364/9831/0

---

Now I have all the files. Here is the exhaustive report.

---

# PUBG-SELL.IR Business Domain: Complete Service Documentation

---

## 1. StorefrontService (`app/Services/StorefrontService.php`)

**File path:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/StorefrontService.php`

Public storefront rendering bodies (LANE D / D2). Single source of truth for all listing-list pages that used to live in `PublicController`.

### Methods

#### `sortValue(Request $reg): array`
- Reads `config('listing.sorts')` with default:
  ```
  price: hightolow=>DESC, lowtohigh=>ASC
  lvl: hightolow=>DESC, lowtohigh=>ASC
  default: key=>id, dir=>DESC
  ```
- Checks `$reg->has('sort_by_price')` then `$reg->has('sort_by_lvl')`, validates value is `hightolow` or `lowtohigh`.
- Returns `[string $key, string $dir]`.

#### `cachedCount($category, $status, $attr): int`
- Cache key pattern: `listing_count_{category}_{status}_{attr|all}`
- Cache TTL: **600 seconds** (10 minutes)
- Query: `Listing::where(['status' => $listingStatus, 'account' => $category])`
- If `$status === 'active'` uses `ListingStatus::Active`, else `ListingStatus::Sold`
- If `$attr === 'pin'`: adds `where('is_pin', true)`
- If `$attr === 'nonpin'`: adds `where('is_pin', false)`

#### `index(Request $reg)` -- Landing Page
- Route parameter `namesite` determines game type:
  - `state` -> returns view `index` with New State title
  - `hamsterkey` -> returns view `index_hamsterkey`
  - `pubg`/`pubgen` -> `$noeaccount = 'pubg'`, `$attraccount = 'yes'` (filters non-pin separately)
  - `callof` -> `$noeaccount = 'callof'`, `$attraccount = 'no'`
  - default -> `pubg`/`yes`
- Pagination: `($page - 1) * 33` items per page
- Queries two sets: VIP (pinned, `is_pin=true`) and Active (non-pinned when attraccount='yes')
- Both use `->ordered($sortbying[0], $sortbying[1])` then `->skip($page)->take(33)`
- Eager-loads `->with('user')`
- Passes to view: `account`, `acr` (active listings), `acrvip` (pinned), `title`, `countrow`

#### `category(Game $game, Request $reg)` -- Five Game Pages (buy/clan/callof/othergames/warzone)
- Pagination: `($page - 1) * 36` items per page
- `$noeaccount` resolved via `$game->account((string) $reg->namesite)`
- VIP slice cap via `$game->vipTake()` (33 for Buy/Clan, 36 for others)
- Active slice cap via `$game->acrTake()` (always 36)
- Title via `$game->title($reg->var_infor, $reg->namesite)`
- Passes `bgn` if `$game->bgn() !== null` (Callof, Othergames, Warzone)

#### `channelpage(Request $reg)`
- Hardcoded `account => 'channelpage'`
- Same VIP/Active split, 36 items per page
- Title from `$reg->var_infor['texttitlepagechannelpage']`
- Passes `bgn => 'channelpage'`

#### `sold(Request $reg)`
- Query: `Listing::where('status', ListingStatus::Sold)` (all account types)
- 36 items per page, no VIP split
- Count via `cachedCount('all', 'sold')`

#### `showListing(Request $reg, $row)` -- Single Listing Detail
- Admin check: hardcoded token comparison `$reg->s9YABe81354M2Is1d774mK11ESz14z == 'n6f00uX2URkf0E42b9e97S5Z0461Xq'`
- Non-admin: only `ListingStatus::Active` visible
- Admin: can see everything except `Pending` and `Banned` (`whereNotIn`)
- Increments `seen_count` by **3** on every view
- Returns view `auth.dashboard.viea`

#### `finalizeListing($row, $authToken = null)`
- If `$authToken !== null`: edit mode, matches `['id' => $row, 'auth_token' => $authToken]`
- Otherwise: `['id' => $row]`
- Auth check: `Auth::user()->username == $listing->serial_number`
- Status check: `Pending` always allowed, `Active` only in edit mode
- Returns view `auth.dashboard.taed` with `key`, `id`, `eddit`

#### `getMedia($noe, $file)` -- Media Serving
- `$noe == 'map'`: serves from `/ott/uploads/map/$file`
- `$noe == 'video'`: serves from `/ott/video/$file`, increments `seenvideo` by **3**
- 404 if file doesn't exist

#### `amarVideoPlusSeen(Request $reg, $noe)` -- View/Video Counters
- `$noe == 'seen'`: increments `seen_count` by **3**
- `$noe == 'courses'`: increments `InformationSetting` key `really_view_video_all_courses`
- `$noe == 'youtube'`: increments `really_view_video_all_courses_youtube`

#### `backlinkUC(Request $reg)` -- UC Backlink Counter
- Session-based dedupe: if no `backlinkuc` session, increments `current` counter and sets session with `config('site.backlinks.tokens.uc')`
- Always increments `backlinkucall` total
- Writes to `InformationSetting` keys `backlinkuc` and `backlinkucall`
- Redirects to `/uc`

#### `backlinkCourses(Request $reg)` -- Course Backlink Counter
- Same pattern as backlinkUC, writes keys `backlinkcourses` and `backlinkcoursesall`
- Redirects to `/courses`

#### `convertAccountTypeToPersian($account)` -- Static
| Input | Output |
|---|---|
| `pubg` | پابجی |
| `callof` | کالاف |
| `warzone` | وارزون |
| `clan` | کلن |
| `channelpage` | کانال یا پیج |
| `othergames` | دیگر بازی ها |
| default | passthrough |

---

## 2. ListingService (`app/Services/ListingService.php`)

**File path:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingService.php`

Listing lifecycle: create, fulfill, image processing, payment staging, cache management.

### Methods

#### `createListing(Request $reg, $account, $username)` -- Full Create Flow
- Reads `$reg->input('price')` and calls `calculateFinalPrice($registerPrice, $reg->namesite, 13)` (13% commission)
- VIP flag: `$ppri >= config('listing.vip_gate', 20000000)` => `$attr = 'pin'` or `'no'`
- Processes game sessions via `processGameSessions()`
- Prepares payment via `prepareListingPayment()`
- Sell fee: `config('listing.sell_fee', 2000)` -- fixed per listing
- Wallet payment logic:
  - If `paywithwallet` OR `Auth::user()->cache < 0`:
    - If wallet balance >= fee: full wallet deduction, `$walletPaid = true`
    - If wallet balance < fee: partial deduction, remainder goes to gateway
- Session keys written: `pgsl_keyconvart`, `pgsl_keyconvart2`, `pgsl_LinkAPrice`, `pgsl_LinkAPriceWallet`, `pgsl_LinkAWallet`, `pgsl_refidWallet`
- Calls `fulfillListing()` to create the P3\Listing row
- Returns `{payment: 'wallet'|'gateway', id, auth_token, priceend}`

#### `validateDiscountCode($code, $accountType, array $varInfor)`
- Looks up `ry_acc` where `pwd = strtolower($code)` AND `agahi = 'sell'`
- If `$seeth->ss == 'ybm'` (usage-based code): checks `timeend > 0` (uses remaining count)
- If time-based code: checks timezone (`pubgsell.com` -> Europe/London, else Asia/Tehran), validates start/end dates
- Account type filtering: `account == 'all'` passes all; special `channelothergames` matches both `channelpage` and `othergames`
- Returns `[bool $isValid, string|null $error, ry_acc|null $discountModel]`

#### `calculateFinalPrice($basePrice, $siteName, $markupPercent = 13)`
- If `$siteName === 'pubgen'`: returns `(int)($basePrice * 60000)` (EUR to IRR)
- Otherwise: `$priceWithCommission = $basePrice + ceil(($basePrice * $markupPercent) / 100)`
- Normalizes to end in `000`: `substr($strPrice, 0, -3) . '000'`

#### `calculatePresoff($price)`
- Delegates to `PresoffService::calculate($price)` (single source of truth for discount/fee tier)

#### `processGameSessions(array $input, $maxSessionsConfig): [string, string]`
Three session formats supported:
1. **Legacy format 1** (1-19): `sessione{N}` -> elites, `sessionm{N}` -> max
2. **Legacy format 2** (M1-M22): `msessionem{N}` -> elites, `mmsessionem{N}` -> max
3. **Dynamic format** (A1-An, up to `$maxSessionsConfig`): `msessionema{N}` -> elites, `mmsessionema{N}` -> max

Returns: `[eliteSessionsString, maxSessionsString]` -- slash-delimited with trailing slash

#### `processListingImages($request, $oldImgMap, $uploadPath)` -- Image Upload + Watermark
- Up to 4 images (`image1` through `image4`)
- Random prefix: 15-char random code via `LegacyInputService::randcode(15,15)`
- For each image:
  - **Watermark 3** (thumbnail): resize to width=450, proportional height, insert `image/watermark3.png` at top-left (20,20), save as `{prefix}{suffix}n.jpg`
  - **Watermark 2** (full size): original size, insert `image/watermark2.png` at top-left (20,20), save as `{prefix}{suffix}.jpg`
- If editing: deletes old images (both `.jpg` and `n.jpg` variants)
- Returns the random prefix string

#### `prepareListingPayment(array $data, $ppri, $accountType, ...)`
- Creates a `pyerment` staging row (legacy table, not P3)
- Generates two random 15-char keys: `keyconvart` and `keyconvart2`
- Maps form fields to legacy `infor*` columns:
  - `infor1` = computed price
  - `infor2` = level, `infor3` = comment, `infor4` = system, `infor5` = attr (no/pin)
  - `infor6` = username, `infor8` = name, `infor9` = noelogin, `infor10` = UC
  - `infor11` = rank, `infor12` = royalpass, `infor13` = original price
  - `infor15` = skinvizhes, `infor16` = commentclan, `infor17` = noelogin2
  - `infor18` = accountType, `infor19` = eliteSessions, `infor20` = maxSessions
  - `infor21` = regionpubg, `infor22` = link3pubg
  - `infor23` = regioncallof, `infor24` = rowmember
  - `infor25` = regionclan, `infor26` = noeclan, `infor27` = link4pubg
- Non-game types (channelpage/othergames) skip game-specific fields

#### `initiateListingPayment($price, $username, $siteName, array $varInfor)`
- `pubgen` -> PayPal via `LaravelPayeerCheckoutController::paypalsell($price)`
- `bahamta` -> `bahamtaController::pay($price, $username, '/msg/sell')`
- Default -> `PaymentService::initiateSamanPayment($price * 10, url('/msg/sell'))` (price x10 for Toman->Rial)

#### `clearListingSession()`
- Forgets 12 session keys: `pgsl_keyconvart`, `pgsl_keyconvart2`, `pgsl_LinkAPrice`, `pgsl_LinkAPriceWallet`, `pgsl_LinkAWallet`, `pgsl_LinkAWalletsingle`, `pgsl_refidWallet`, `pgsl_ryt`, `pgsl_ryc`, `pgsl_sell_user_id`, `pgsl_sell_started_at`, `pgsl_sell_sig`

#### `fulfillListing(payer, refNum, siteName, ...)` -- Post-Payment Listing Creation
- Creates `P3\Listing` with:
  - `auth_token` = 6-char random
  - `serial_number` = payer `infor6` (username)
  - `price` = payer `infor1` (computed price)
  - `level` = `infor2`
  - `register_price` = `infor13` (original price)
  - `account` = `infor18`
  - `member_count` = `infor24`
  - `payment_type` = passed `$paymentNoe`
  - `discount_preset` = `PresoffService::calculate($ppri)`
  - `is_pin` = true when `infor5 === 'pin'`
- Translation handling (`handleFulfillmentTranslations`):
  - `pubgen` site: translates name/comment from EN to FA
  - Other sites: translates from FA to EN
- Status starts as `ListingStatus::Pending` (only becomes Active after image upload)
- Logs referral via `moarefController::moareflog()` if `moarefisode` cookie exists

#### `clearListingCache($category = null)`
- Iterates all combinations: categories x statuses x attrs
- Categories: `pubg, callof, clan, othergames, channelpage, warzone, all`
- Statuses: `active, sold`
- Attrs: `all, pin, nonpin`
- Calls `Cache::forget("listing_count_{cat}_{status}_{attr}")`

---

## 3. ListingCaptionService (`app/Services/ListingCaptionService.php`)

**File path:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingCaptionService.php`

Generates bilingual (Farsi + English) Telegram captions for listings.

### Methods

#### `buildCaptions($clash, array $varInfor, callable $translator): array`
Returns: `['tozih' => FA caption, 'tozihen' => EN caption, 'idchannel', 'idchannelen', 'idchannelvip', 'idchannelvipen', 'vip' => bool, 'video_fa', 'video_en']`

**Channel routing by account type:**
| Account | FA Channel Config | EN Channel Config |
|---|---|---|
| `pubg` | `telegram.channels.pubg` | `telegram.channels.en` |
| `callof` | `telegram.channels.callof` | `telegram.channels.en` |
| `warzone` | `telegram.channels.warzone` | `telegram.channels.en` |
| `clan` | `telegram.channels.pubg` | `telegram.channels.en` |
| `othergames`/`channelpage` | `telegram.channels.pubg` | `telegram.channels.en` |

**VIP channel logic:** `$listing->price >= config('listing.vip_gate')` (20,000,000 toman)

**Caption structure (per game type):**
- **PUBG FA**: `#پابجی`, code, name, level, 4 login links, UC, region
- **PUBG EN**: `#Pubg`, code, name (translated), level, 4 links (translated), UC, region (from `Region::fromLegacy()`)
- **Callof FA**: `#کال_اف_دیوتی`, code, name, level, multiplayer rank, battle royal rank, region, C currency, CP
- **Callof EN**: `#CallOfDuty`, same fields translated
- **Warzone FA**: `#وارزون_موبایل`, code, name, level, CP
- **Warzone EN**: `#warzone_mobile`, same
- **Clan FA**: `#کلن`, code, name, level, rank, region, member count
- **Clan EN**: `#Clan`, same translated
- **Othergames/Channelpage**: just code, subject, trimmed comment (100 chars)

**Price block (legacy math with 000-quirk):**
- If `feebuyereroff == 'yes'`:
  - If `feeselleroff == 'yes'`: uses `PresoffService::applyFee()` (+ fee)
  - Otherwise: `PresoffService::applyDiscount()` (- discount)
  - **000-quirk**: `(int)(substr($calc, 0, -3) + 1) . '000'`
  - Swaps original/discounted when fee mode
  - Shows: strikethrough original + discounted with `$discount_preset%` label
- If no buyer discount: shows plain `قیمت: {price} تومان`
- EN price: converts to EUR (`$clash->price / $priceofdollor`), applies `darsadoffen` multiplier
- EN discount: `discount_preset + 20%` OFF (extra 20% for EN)

**Footer links:**
- FA: purchase link `{$wvr}/r/{$clash->id}`, admin support `@{support_fa}`, store channel
- EN: purchase link `{$wvren}/r/{$clash->id}`, admin `@{support_en}`, store channel
- Video availability: `موجود`/`ناموجود` (FA), `available`/`Unavailable` (EN)
- Security course link: `https://pubg-sell.ir/courses`

#### `buildEitaaCaption($clash): string`
- Eitaa (Iranian Telegram alternative) caption format
- Simpler format: emoji-based with `#پابجی`, `#کال_اف_دیوتی`, `#کلن` hashtags
- Fields: code, name, level, rank, UC, seasons, skins, price, video availability
- Links: buy link, admin @handle, store channel

**Private helpers:**
- `pubgFa($clash)`, `pubgEn($clash, $name, $region)` -- PUBG-specific blocks
- `callofFa($clash)`, `callofEn($clash, $name, $rank, $region, $royalpass)` -- CoD blocks
- `warzoneFa($clash)`, `warzoneEn($clash, $name)` -- Warzone blocks
- `clanFa($clash)`, `clanEn($clash, $name, $rank, $region)` -- Clan blocks
- `trimmedComments($clash)` -- Truncates `comment_text`/`comment_en` to 100 chars

---

## 4. ListingTelegramService (`app/Services/ListingTelegramService.php`)

**File path:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingTelegramService.php`

Handles posting listings to Telegram channels.

### Methods

#### `post($rowOrModel, $edit, $api, array $varInfor, callable $translator)`
- Accepts either a Listing model or an ID
- Builds captions via `ListingCaptionService::buildCaptions()`
- Gets image path: `/ott/uploads/map/{map_image}.jpg`

**New post (`$edit === false`):**
1. Sends photo to FA channel (`@{idchannel}`) with FA caption (HTML parse mode)
2. Sends photo to EN channel (`@{idchannelen}`) with EN caption
3. If price >= 20,000,000 (VIP gate): also sends to VIP channel (`@{idchannelvip}`)
4. Stores `telegram_message_id`, `telegram_message_en_id`, `telegram_message_vip_id` on the Listing
5. Deletes old messages if they existed

**Edit (`$edit !== false`):**
- `'noneimage'` = no-op (legacy placeholder for edit-with-images)
- If `telegram_message_id` or `telegram_message_vip_id` exists:
  - If status is `Sold`: appends sold notice (FA: "این اکانت به فروش رفته", EN: "This account been sold")
  - Calls `editMessageCaption` on FA and VIP channels
- If `telegram_message_en_id` exists:
  - Appends sold notice if Sold
  - Calls `editMessageCaption` on EN channel

**Telegram channels used (from `config/telegram.php`):**
| Key | Env Var | Default |
|---|---|---|
| `pubg` | `TELEGRAM_CHANNEL_PUBG` | (obfuscated) |
| `en` | `TELEGRAM_CHANNEL_EN` | `INFiNiTY_PUBGSELL_EU` |
| `vip` | `TELEGRAM_CHANNEL_VIP` | `IRANIPUBGMOBILE` |
| `vip_en` | `TELEGRAM_CHANNEL_VIP_EN` | `IRANIPUBGMOBILE_EN` |
| `callof` | `TELEGRAM_CHANNEL_CALLOF` | `callof_sell` |
| `warzone` | `TELEGRAM_CHANNEL_WARZONE` | `warzonepubgsell` |

---

## 5. MahdScrapeService (`app/Services/MahdScrapeService.php`)

**File path:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/MahdScrapeService.php`

**This is NOT a game-account scraper.** It scrapes contact data (phone numbers, emails, addresses) from `mahdroo.ir` (a kindergarten directory). Stores results in the `numbersmahds` table.

### Constants
```
DOMAIN = 'https://mahdroo.ir'
LIST_SELECTOR_CLASS = 'mt-1 text-xl font-semibold leading-tight line-clamp-1'
NAME_CLASS = 'md:text-x1 w-full font-black text-black sm:text-lg lg:text-2xl'
CARD_CLASS = 'rounded-lg bg-white p-4'
ROW_CLASS = 'mt-4 flex'
```

### Methods

#### `listUrl(int $page): string`
- Page 1: `https://mahdroo.ir/kindergarten`
- Page N: `https://mahdroo.ir/kindergarten/page/{N}`

#### `fetch(string $url): string`
- `Http::get($url)->body()`

#### `extractLinks(string $html): array`
- DOMDocument + DOMXPath, finds `<h3>` nodes with the list selector class containing `<a href>` links

#### `parseDetail(string $html, array $svg): array`
- Parses detail page into: `name`, `numberphone`, `tel`, `address`, `email`, `url`
- SVG path `d` attribute mapping: `phone`, `tel`, `address`, `email`, `url`
- **Skip rules**: Row 0 and row >=6 are skipped (`$inumber` rule)
- **Dedup**: checks `numbersmahds::where(['numberphone' => $value])->first()` before save
- Leading-0 normalization: prepends `'0'` if first char != `'0'`
- Special values: `'شماره موبایل ثبت نشده است!'` and `'ثبت نشده است!'` -> `0`
- Email containing `'ایمیل ثبت نشده است!'` -> `''`

#### `scrapeRange(int $from, int $to, array $svg, callable $fetchDetail): int`
- Iterates pages `$from` to `$to`
- For each page: extracts links, fetches detail, parses, saves `numbersmahds` row
- Returns count of saved records

---

## 6. UCService (`app/Services/UCService.php`)

**File path:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/UCService.php`

UC (Unknown Cash) in-game currency top-up pricing and order logic.

### Methods

#### `getUcPrice($uc, array $varInfor): int`
- First tries P3 `UcProduct::where('uc_amount', (int)$uc)->active()->first()`
- Falls back to CSV config: `config('site.uc.maneguc_csv')` or `$varInfor['maneguc']`
- CSV format: `"60:15000,300:65000,600:120000"` -> parses `ucAmount:price` pairs

#### `calculateUcOrder(string $formucdata, array $varInfor): array`
- Input format: `"60:2,300:1,600:1"` (ucAmount:quantity pairs, comma-separated)
- Returns: `{totalPrice, howmany60uc, formattedData}`
- `formattedData`: e.g., `"60+60+300+600"` -- used for order display
- Tracks quantity of 60-UC packs for daily limit

#### `validateAndRoundQuantity($quantity): int` (private)
- Must be numeric and whole number; otherwise returns 0

#### `checkDailyLimit($howmany60uc): bool`
- **Authenticated users**: queries `UcOrder::recentForUser(Auth::id())`, counts orders where `uc_description === '60'`
- **Guests**: reads `uc60_guest` cookie with `{start, count}` JSON, valid for 86400 seconds (24h)
- **Limit**: total 60-UC packs (current + existing) must be <= **2**

#### `updateDailyLimit($howmany60uc): void`
- Authenticated: no-op (UcOrder records track this)
- Guests: updates `uc60_guest` cookie with incremented count and start timestamp
- Cookie TTL: 1440 minutes, SameSite=Lax

#### `clearSession()`
- Forgets 15 session keys related to UC purchase flow

---

## 7. AI PriceBook (`app/Services/Ai/PriceBook.php`)

**File path:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Ai/PriceBook.php`

AI-powered account price estimation based on real transaction data. Persian name: "کتابِ قیمت" (Price Book).

### Constants
```
OUT_PATH = 'docs/ai-pricebook.md'
WINDOWS = ['تا ۹۰ روز' => 90, 'تا ۲۷۰ روز' => 270, 'تا ۴۵۰ روز' => 450, 'تا ۷۲۰ روز' => 720]
UC_BRACKETS = [0, 1-99, 100-599, 600-1499, 1500-4999, 5000+]
RANK_FAMILIES = [Conqueror, Ace, Diamond, Crown, Gold, Platinum, Bronze/Silver]
MAX_SALE_EXAMPLES = 140
MAX_EXPERT_EXAMPLES = 60
DESC_LEN = 220
HOT_ITEMS = ["کارتِ ماشین بوگاتی (Boogati) — ~20M toman standalone value"]
```

### Methods

#### `build($outPath = null): array`
- Generates `docs/ai-pricebook.md` from DB data
- Returns: `{ok, sales, experts, path, error}`
- Calls `successfulSales()` + `expertAnswers()` then `render()`

#### `successfulSales($limit = 40000): array`
- JOINs: `buys b` -> `clashes c` -> `telgroups t`
- Filters: `b.status='completed'`, `b.ss='yes'`, `c.ss='yes'`, `t.ended='yes'`, price is numeric > 0, created >= 2021-01-01
- Returns: `game, uc, rank, lvl, name, comment, skins, rp, linked, region, price, sold_at`
- Deduplication by `game|sold_at|price` key

#### `expertAnswers($limit = 3000): array`
- From `regprices` table: `ss='yes'`, numeric `pricecomment`, excludes template/disruption answers
- Minimum price: 100,000 toman (below = invalid/template)
- Parses toman amount from text via `parseToman()`

#### `parseToman($text): int`
- Handles: `۴ میلیون` -> 4,000,000; `۲.۵ میلیون`; `۷۰۰ هزار` -> 700,000; raw numbers
- Converts Persian/Arabic digits to Latin
- Thresholds: >= 100,000 = full amount; 500-90,000 = x1000 (thousands)

#### `price($description, array $images, $askToman): array`
- Full AI pricing evaluation
- Loads price book from file (or builds on-the-fly)
- Finds comparable sales via keyword matching
- Calls `ZaiClient::ask()` or `ZaiClient::askWithImages()` (glm-5.3-flash model)
- System prompt: experienced Iranian game account pricer with market rules
- Output format: price range (M toman), what built/broke price, comparison, missing info
- Buy advice mode: adds buy/negotiate/don't-buy recommendation

#### `smsAnswer($description): array`
- Compact version for SMS/website display
- Max 3 lines / 450 characters
- Validates response contains extractable toman amount
- Max 950 chars (fits `varchar(1000)` column)

#### `comparables($description, $limit = 12): array`
- Keyword extraction from description
- Searches recent sales (540 days) with score >= 2 keyword matches
- Returns max 12 most similar transactions

#### `keywords($text): array`
- Extracts meaningful Arabic/Latin/numeric tokens (length 3-20)
- Stop words filtered: اکانت, فروش, دارد, های, etc.
- Max 14 keywords

#### `looksPricable($text): bool`
- Guard for the pricing queue
- Minimum 15 chars
- Matches account-specific terms (لول, یوسی, سیزن, الایت, گان, اسکین, رنک, etc.)
- Or: contains digits + length >= 40

**Private render helpers:**
- `render()` -- builds full markdown book with sections
- `trendSection()` -- quarterly median price trend table
- `segmentSection()` -- UC bracket x time window matrix for PUBG; level bracket for CoD
- `matrixTable()` -- median price in (segment x time window) cells
- `genericGamesSection()` -- summary stats for othergames/clan/channelpage/warzone
- `examplesSection()` -- raw sale examples (max 140)
- `expertSection()` -- expert answer examples (max 60)

---

## 8. Supporting Services

### PresoffService (`app/Services/PresoffService.php`)
**Single source of truth for discount/fee tier ladder:**

| Price (toman) | Presoff % |
|---|---|
| >= 20,000,000 | 7% |
| >= 15,000,000 | 6% |
| >= 10,000,000 | 5% |
| >= 5,000,000 | 4% |
| >= 2,000,000 | 3% |
| >= 100,000 | 5% (legacy duplicate) |
| < 100,000 | 2% |

- `applyDiscount($price, $presoff)`: `ceil($price - ($price * $presoff / 100))`
- `applyFee($price, $presoff)`: `ceil($price + ($price * $presoff / 100))`

### OrderService (`app/Services/OrderService.php`)
- `calculatePurchasePrice()`: discount code percent, presoff discount (with 000-quirk normalization), VAT (`vatpricepay` config), mediator fee (`priceofvaseteh`)
- `fulfillOrder()`: DB transaction creating `P3\Purchase` (status Paid) + flipping listing to Sold, clears cache, notifies admin via Telegram
- Throws if listing already Sold

### ListingAdminService (`app/Services/ListingAdminService.php`)
- `setSsy($numrowsetssyes, $var_infor)`: Sets listing to `ListingStatus::Sold`, sends Telegram notification, updates Telegram channel post

### ListingPostService (`app/Services/ListingPostService.php`)
- `getRowId()`: Legacy clash lookup by keyconvart+numberical
- `sendVideo()`: Posts video to Telegram channel as document
- `sendMessage2()`: Generic Telegram message sender

### ZaiClient (`app/Services/ZaiClient.php`)
- AI engine client for z.ai (GLM models, Anthropic-compatible Messages API)
- Model: `glm-5.3-flash` (both text and vision)
- Max tokens: 8192
- Endpoints: `https://api.z.ai/api/anthropic/v1/messages`
- Image encoding: resize to max 1024x1024, JPEG quality 80, base64
- Fail-open contract: never throws to callers

---

## 9. Key Enums

### ListingStatus
| Value | Label (FA) |
|---|---|
| Active = 0 | فعال |
| Sold = 1 | فروخته شده |
| Pending = 2 | در انتظار |
| Banned = 3 | مسدود |

### Game Enum
- `Buy`, `Clan`, `Callof`, `Othergames`, `Warzone`
- `account()`: Buy resolves by `namesite` (pubg/pubgen -> 'pubg', callof -> 'callof')
- `vipTake()`: 33 for Buy/Clan, 36 for others
- `acrTake()`: always 36

### Region Enum
- `Global = 'گلوبال'` -> label `'Global'`
- `Korea = 'کره ای'` -> label `'koreie'`
- `Unknown` -> label `'Unknown'`

---

## 10. Configuration Files

### `config/listing.php`
- `vip_gate`: 20,000,000 toman (VIP posting threshold)
- `exchange_dollar_toman`: 60,000 (EUR/USD exchange rate for EN captions)
- `presoff_tiers`: full ladder array
- `games`: `['pubg', 'callof', 'clan', 'othergames', 'channelpage', 'warzone', 'all']`
- `sorts`: price/lvl ASC/DESC + default id DESC

### `config/telegram.php`
- Channels: pubg, en, vip, vip_en, callof, warzone, eitaa_pubg, eitaa_callof
- Admin handles: support_fa (`wintothegod`), support_en (`pubgselleu`)
- All env-overridable

---

## 11. P3\Listing Model

**File path:** `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Listing.php`

**Connection:** `pubg_sell_clean`

**Fillable fields:** user_id, auth_token, name, name_en, level, map_image, serial_number, price, price_en, register_price, discount_preset, member_count, status, account, video_url, seen_count, comment_text, comment_en, referral_code, is_pin, is_english, payment_type, telegram_counter, telegram_message_id, telegram_message_en_id, telegram_message_vip_id, seenvideo, noelogin, noelogin2, link3pubg2, link4pubg

**Scopes:** `active`, `pinned`, `english`, `public`, `ordered(sortBy, dir)`

**Static finders:** `latestActive()`, `pinned()`, `pinPrecedence()`, `forGame()`, `english()`, `byUser()`, `byReferralCode()`, `popular()`, `findPublic()`

**Relations:** `user()` (BelongsTo), `purchases()` (HasMany), `comments()` (HasMany), `regPrices()` (HasMany)

---

## 12. Documentation

### `docs/APP-OVERVIEW.md`
Complete product overview: marketplace for game accounts (PUBG, CoD, Clan, Warzone), UC top-up, courses, tournaments, referral program, wallet, Telegram bot ecosystem, admin CMS. Dual-schema runtime (legacy `admin_pubg_clone` + clean `pubg_sell_clean`). Docker-only execution. ~216 route registrations.

### `docs/FLOWS.md`
Money-critical flows documented with Mermaid sequence diagrams:
1. **Buyer purchase**: POST /post/buy/acc -> OrderController -> OrderService -> PaymentService -> Saman gateway -> callback -> fulfillOrder
2. **Payment callback**: Saman verify -> SBPayment row lock -> WalletTransaction -> legacy table coexistence
3. **Referral**: /mf/{code} cookie -> moareflog on sell/buy/uc -> wallet credit
4. **Telegram bot webhook**: BotController -> BotSupportService -> 14 Bot services, state on legacy users table
5. **Listing lifecycle**: Pending -> Active (finalizeWithImages) -> Sold (fulfillOrder or admin setSsy); Banned exists but no code transition in
