# Subagent report `ses_f6029d18fffeWY8tUlh3v5F9ws`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602eff1dffeAmXFfZYxNSR5tj`
- title: Read truncated services (@general subagent)
- started: 2026-09-14T12:13:29Z
- messages: 7
- tokens in/out/reasoning: 116639/13166/0

---

All files read in full, plus the two critical dependencies they delegate to (`PresoffService.php`, `app/Enums/Game.php`, `app/Enums/ListingStatus.php`). Full summary follows.

---

# 1. `app/Services/StorefrontService.php` — listing display / storefront pages

## Business logic flow
The storefront rendering layer (LANE D, D2). All listing-list pages that historically lived in `PublicController` now delegate here. Six rendering bodies plus helpers:

- **`index(Request)`** — landing page. Three modes keyed off `$reg->namesite`:
  - `'state'` → renders `index` with a static hardcoded New State title, no listings.
  - `'hamsterkey'` → renders `index_hamsterkey`, no listings.
  - Otherwise → account-type resolution via a `switch`: `pubg`/`pubgen` → account `'pubg'`, `attraccount='yes'` (non-pins shown); `callof` → account `'callof'`, `attraccount='no'` (pin and non-pin listings merged because no `is_pin=false` filter); **default → `'pubg'` + `'yes'`**.
  - Query 1: pinned listings (`status=Active`, `is_pin=true`, account match), eager-loads `user`, sorted via `sortValue()`, paginated **33 per page** (`page` param `1`-based, `offset=(page-1)*33`).
  - Query 2: active listings for the account; when `attraccount==='yes'` additionally filters `is_pin=false`. Same sort and pagination.
  - Counts come from `cachedCount()`; `countrow = pinCount + nonpinCount`.

- **`category(Game $game, Request $reg)`** — unified handler for the five game pages (`buy`/`clan`/`callof`/`othergames`/`warzone`). Account resolved via `$game->account($namesite)` (see Game enum below). Pagination **36 per page** for both slices; VIP slice uses `$game->vipTake()` (**33 for buy/clan, 36 elsewhere**); active slice uses `acrTake()` = 36. Important quirk: **the `buy` page query for `callof` namesite does NOT exclude pins from the active list** (no `is_pin=false`), while the pinned query still runs — so on the Call of Duty storefront pinned ads appear both in the VIP box and in the main list.
  - `bgn` view param only set for callof/othergames/warzone.
  - Title: Buy resolves per gamesite (`var_infor['texttitlepagebuy']`, hardcoded callof title, else `''`); other pages read `var_infor['texttitlepage{slug}']`.

- **`channelpage(Request $reg)`** — channel/store authenticator page. Single account `'channelpage'`, **36 per page**, pin + non-pin slices both run, no merge filter. Title `var_infor['texttitlepagechannelpage']`, `bgn='channelpage'`.

- **`sold(Request $reg)`** — sold listings. Queries `status=Sold` across all accounts, **36 per page**, `account='sold'`, `p='sold'`. Count uses the `'all'`/`'sold'` cache key. No pin concept here.

- **`showListing(Request $reg, $row)`** — single listing detail view. **Admin gate via hardcoded secret**: `$reg->s9YABe81354M2Is1d774mK11ESz14z == 'n6f00uX2URkf0E42b9e97S5Z0461Xq'`. Query excludes `Pending` and `Banned` statuses; if not admin, further narrows to `Active` only (admins can view Sold too). Missing/exception → `auth.msg` "این اگهی وجود ندارد" with `noe='e'`. On success: `seen_count += 3` (increments by 3 per view).

- **`finalizeListing($row, $authToken=null)`** — final-approval/verify screen gate:
  - With `$authToken`: ownershipless row lookup by `id + auth_token`, `isEdit=true`. Without token: lookup by `id` only, `isEdit=false`.
  - Authorization requires **authenticated user whose `username === listing->serial_number`**. Only then:
    - `status === Pending` → show admin dashboard view (always allowed, whether or not editing).
    - `status === Active && isEdit` → allowed (edit path).
    - `status === Active` without edit → error "This account number is active".
  - Not owner → "This account number is not for you". Not found → "not available for final approval".

- **`getMedia($noe, $file)`** — media delivery. `account`/`map` → `/ott/uploads/map/$file`; `video` → `/ott/video/$file` **and** increments `seenvideo` by 3 on the listing matched by `video_url`. `file_exists` guard else `abort(404)`. Other `$noe` values get `$path=""` → always 404.

- **`amarVideoPlusSeen($reg, $noe)`** — counter endpoint: `'seen'` → `seen_count += 3` (requires `$reg->valrow`); `'courses'`/`'youtube'` → increments `really_view_video_all_courses` / `really_view_video_all_courses_youtube` in `InformationSetting` (section `counters`) via `updateOrCreate` + `DB::raw('value+1')`.

- **`backlinkUC` / `backlinkCourses`** — backlink session counters. Each call increments a global total (`backlinkucall`/`backlinkcoursesall`). The per-session counter (`backlinkuc`/`backlinkcourses`) only increments **once per session** (guarded by `session()->has(...)`), and the session token is seeded from `config('site.backlinks.tokens.uc'|'courses')` on first hit. Redirects to `/uc` and `/courses`.

- **`convertAccountTypeToPersian()`** — static Persian label map: pubg→پابجی, callof→کالاف, warzone→وارزون, clan→کلن, channelpage→کانال یا پیج, othergames→دیگر بازی ها, default→passthrough.

## Key constants / config refs
- `config('listing.sorts')` — sort ladder: `price`/`lvl` → `hightolow`→DESC, `lowtohigh`→ASC; `default` → `key='id'`, `dir='DESC'`. Fallback inline defaults if config missing.
- Pagination caps: 33 (landing + buy/clan VIP) and 36 (all game pages, channelpage, sold, and buy/clan active).
- Cache keys: `listing_count_{category}_{status}_{attr}` cached **600 s** (10 min).
- Hardcoded admin key seconds in showListing (see above) — a real security-relevant literal.
- Landing static titles for `state`/`hamsterkey`.

## State machine / status behavior
- Only `ListingStatus::Active` and `Sold` are ever displayed; Pending/Banned never rendered on lists; `showListing` filters them out too; sold page is the only Sold consumer other than admin detail view.

## Edge cases
- Default namesite → silently falls back to pubg/yes.
- `page=0`/negative → `skip()` negative → Laravel treats as `limit`-style; effectively first page.
- Buy page on unknown namesite (e.g. `warzone` hitting `namesite='buy'`) → account `''` → empty listing sets (no listing ever has empty account) → empty storefront.
- `cachedCount` with `attr=null` produces cache key `..._all` shared regardless of whether filter applies — callof page active count shares the `all` key with pinned-count path only when `'nonpin'` is not passed.

---

# 2. `app/Services/ListingCaptionService.php` — Telegram caption builders with price math

## Business logic flow
Pure caption builder (behavior-preserving extraction of legacy `ex-createinput::telgram()/telgrameitta()`). Entry: `buildCaptions($clash, array $varInfor, callable $translator = null)` returning a `tozih` (Persian), `tozihen` (English), channel-ids, and VIP flag. Second entry `buildEitaaCaption($clash)` for the Eitaa channel.

FA/EN header blocks:
- Persian `tozih` gets `$altimage` ("تخفیف دوره" promo) prepended **only if `varInfor['feebuyereroff']=='yes'`**.
- English `tozihen` gets the "PubgSell Loyalty" line **only if `varInfor['feebuyereroffen']=='yes'`**.
- Name/rank prefer `name_en`/`rank_en` when set, else translate Persian via the injected translator (default `translateController::translate`; tests inject stubs to avoid RapidAPI).

Account-type branching:
- **pubg** → `pubgFa` (name, level, 4 login links `noelogin/noelogin2/link3pubg2/link4pubg`, UC, raw region) + `pubgEn` (links passed through `LegacyInputService::setinfortoen`); region label via `Region::fromLegacy($clash->regionpubg)->label()`. Product channel = `telegram.channels.pubg`.
- **callof** → channel switched to `telegram.channels.callof`; EN region/royalpass prefer `_en` fields. Caller passes callof title/rank.
- **warzone** → channel `telegram.channels.warzone`; only name/level/CP shown (no rank, no region).
- **clan** → region always translated; member_count included.
- **othergames / channelpage** → generic block with `#tag`, id, subject (name), comment truncated to **100 chars** (`trimmedComments`), English comment separately truncated to 100 with default "No comment...". Legacy quirk preserved: the fallback writes Persian `نظری ثبت نشده...` when comment_text empty. Note both branches are effectively identical — the first `if` clause is dead.

Skins line appended for all accounts **except** othergames/channelpage: `skinvizhes` / translated `skinvizhes_en`.

## Price math (the core "000-quirk" block)
When `varInfor['feebuyereroff']=='yes'` (buyer-fee discount promo active):
1. `pricereging = number_format($clash->price)` (the sticker price).
2. Sign inversion: `feeselleroff=='yes'` → `'+'` (buyer pays a *fee*, i.e. +%), else `'-'` (buyer gets a *discount*, −%).
3. If `'+'`: `calc = PresoffService::applyFee(price, discount_preset)` (= `ceil(price + price*presoff/100)`). If `'-'`: `calc = PresoffService::applyDiscount(...)` (= `ceil(price − price*presoff/100)`).
4. **The 000-quirk**: `pricenew = number_format( (int)(substr((string)$calc, 0, -3) + 1) . '000' )` — i.e. truncate all but the thousands, add 1, then append `000`. Examples: 19,540,000 → substr → 19540 → +1 = 19541 → "19541000". 999,900 → "9999"+1="10000" → "10000000" (million rollover handled). Below 1000, `substr(...,-3)` on a string shorter than 3 gives '' → `(int)''+1 = 1` → "1000" (every small price becomes 1,000). This normalization lives *here*, deliberately not in PresoffService.
5. If `'+'`, the strike price and new price **swap**: displayed as `📛 قیمت اکانت: <strike>{$pricenew}</strike>` and `💰 قیمت با {discount_preset}% تخفیف: {$pricereging}` (i.e. when it's a seller-fee flow, the higher +% number becomes the struck "original" and the raw price is shown as the "discounted" price — semantically inverted but legacy-preserved).
6. Promo word uses `varInfor['texttakhfifeydanehtwowords']`.
When `feebuyereroff != 'yes'`: FA just shows `💵 قیمت: {price} تومان` from `number_format($clash->price)`, no math.

Dollar block (English side):
- Exchange rate: `priceofdollor = varInfor['priceofdollor'] ?? config('listing.exchange_dollar_toman')`.
- `pricedoller` = `price_en` if `price_en != 0`, else **`price / max(1, priceofdollor)`** (division-by-zero guard via `max(1,…)`).
- Two multiplier adjustments: FA-block uses `darsadoff` (default `1`), EN-block uses `darsadoffen` (default `1`). Both `ceil`'d then `number_format`.
- If `feebuyereroffen=='yes'`: EN shows `📛 Price: <strike>€{pricedollerEn} EUR</strike>` plus `💵🌼 {discount_preset}% + 20% OFF: €{pricenewEn} EUR` where **`pricenewEn = ceil(pricedoller2En − pricedoller2En×(discount_preset+20)/100)`** — i.e. a hardcoded **+20%** extra discount stacked on top of the stored tier. (This offset applies regardless of the FA sign switch — the EN block always discounts.)
- Else EN just shows `€{pricedollerEn} EUR`.

Footer (persian/en): video availability label (`موجود`/`ناموجود` from `video_url`, EN `available`/`Unavailable`), purchase link `{site_fa}/r/{clash->id}` / `{site_en}/r/{clash->id}`, admin support handle from `telegram.admins.support_fa|en`, store link, and a hardcoded `https://pubg-sell.ir/courses` security-education CTA on the FA side.

Return shape:
- `vip` = **`$clash->price >= (int) config('listing.vip_gate')`** — this is the VIP-eligibility test used across the codebase (default `20000000`).
- Channels from config; `video_fa`/`video_en` presence strings.

## `buildEitaaCaption` (Eitaa variant)
Plain-text (no HTML), always raw price `number_format($clash->price)`. Lounge branch per account (pubg/callof/clan with their specific fields, gameplay fields like `uc`, `sessenelait`, `sessenmax`, `regionpubg`, `regioncallof`, `royalpass`, `mony`, `member_count`; other accounts fall back to a generic 3-line block). Skins, price, video, buy link, admin handle, store handle appended. Channel from `telegram.channels.eitaa_pubg`/`eitaa_callof`.

## Validation / guards / edge cases
- `mb_convert_encoding(..., 'UTF-8')` on both captions (UTF-8 normalization for Telegram).
- All `_en` fields guard with `?? null ? ... : translate` (null-safe fallback to translator).
- `$clash->price_en == 0` treated as "not set" → falls back to `price`.
- No validation of negative prices; negative price flows into the 000-quirk producing "000" strings.
- `strlen` truncation at 100 for comments; reasons capped nowhere here.

---

# 3. `app/Services/Ai/AdGuard.php` — AI listing review pipeline

## Overall design rules
- Verdict taxonomy: `approve | reject | hold` with `flags`, `confidence` (`high/medium/low`), `reasons`, `dup_of`, `dup_delete`, `source` (`rule`/`model`/`error`), `cost_usd`, `duration_ms`.
- **Cardinal rule: no error path ever resolves to approve or reject.** Timeout, quota exhausted, exception, invalid JSON → always `hold` (ad stays in the queue for admin). Comment header states this explicitly.
- Processing order is deliberately *cheapest-first*: (1) no-model deterministic guards → (2) image hash dedupe → (3) Sonnet model (text + up to 4 images).
- `VIOLATIONS = ['spam','adult','political','contact_info','irrelevant']`.
- `DUP_MASKABLE = ['spam','irrelevant']` (the only flags a "duplication" claim may ride on); `DUP_CLAIM_RE` regex detects duplication claims in the model's reason text.

## Flow (`review($ad, $opts)`)
1. **Image presence guard**: `AdImageHash::files()` from `imgmap`. Empty → `hold` with `no_image` flag, source `rule`, cost 0 ("no images found on server").
2. **Contact-info scan** (`AdContactScan::scan(adText)`) — `$scan['hard']` → immediate `reject` with `contact_info`, confidence `high`, source `rule`, cost 0 (no model call at all). Samples/hits quoted in the reason.
3. **Image-hash dedupe**: `AdImageHash::forAd()` computes hashes for all images; `AdDedupe::candidates()` returns candidate duplicate ads. Wrapped in try/catch that swallows exceptions → candidates just become `[]`.
4. **One-time ack key**: `ack = strtoupper(bin2hex(random_bytes(3)))` (6 hex chars). The model must echo it back in `ack`; a response lacking it means the prompt never fully reached the model and cannot be trusted.
5. **Model call** via `ClaudeSubscription::askWithImages(prompt, first-4-images, opts)`:
   - `tail`: "return only a valid JSON object, fill `ack` with the above key".
   - `context='adguard'`, `timeout = AiSettings::get('ads_timeout', 200)` (default 200 s).
   - **`force=true`** — deliberately ignores the AI-support master switch; the note explains `ads_mode` is the toggle for this feature, so disabling AI support must not disable ad review. This `force` flag is a deliberate policy decision.
   - Exception → `['ok'=>false, error…]`.
6. **Failure path**: `!$res['ok']` → `hold`, flag `model_failed`, confidence `low`, source `error`, carries `error` + `rate_limited`.
7. **Parse + ack check**: `parse(text, $ack)`. Null → one **single retry** with a fresh ack (`$ack2`). If the retry also fails to parse → `hold`, flag `bad_output`, source `error`, `error` = `'invalid/unacked output: ' + first 300 chars`, `rate_limited` propagated. Note: retry exception → also hold. Cost accumulates across both model calls.
8. If parsed → `decide()`.

## `decide()` — rule+model fusion
- Violations = any VIOLATION flag `true` in model output. `reasons` = model reasons + model `summary` appended.
- Groups duplicate candidates: `classifyDuplicates()` → `same` (own-seller, replaceable), `same_weak`, `stolen` (other seller, corroborated), `weak` (single weak signal).

**Decision ladder (strict order):**
1. **Stolen (other seller)**: any `same`... no — any `stolen` id → **reject** with `stolen` flag, confidence `high`, source `model`, `dup_of=stolen ids`. Reason: "this ad's photos are identical to another seller's ad #…". (Note the code path returns `$dupStolen` as `dup_of`.)
2. **Dup-masking strip**: if violations exist, `stripDupOnlyViolations()` removes spam/irrelevant when the model's own reasons *claim duplication*; the stripped flags become `maskedDup`, flagged `dup_claim_masked`, and a reason is appended ("duplication claims do not auto-reject through this path; non-visual evidence needed").
   - Rationale: rejection-by-duplication has a high bar (model + strong hash + non-visual corroboration via `AdDedupe::corroborates`) because **64-bit aHash/dHash on game screenshots is provably unreliable** — documented production incident (2026-08-04): two unrelated ads #92115/#91986 had *identical* aHash and a clean ad was rejected for theft; 306 ads in one week were wrongly held by the same signal. A model re-expressing the same claim as `spam`/`irrelevant` would otherwise bypass that entire standard.
3. **Remaining violations**: any left → `reject` **only if `confidence==='high'`, otherwise `hold`** (reason notes model confidence was insufficient for auto-reject). `dup_of=same ids`.
4. **Clean → auto-delete own duplicates**: for each `same` id, `AdDedupe::canDelete()` (safety check); deletable ones go to `delete` (→ `dup_delete`); non-deletable ones add a reason "was duplicate but not deleted: …". Reason "replacement of previous ad #…".
   - Rationale: deletions are effectively irreversible for the seller (legacy `ss='del'` can't be reverted by the seller — `DmAdEdit::LIVE_STATES` and adminController guard both exclude `del`), so even same-seller deletions require `corroborates()` (non-visual evidence).
5. **Weak signals — informational only**: `dupWeak` (other-seller visual similarity) → flag `stolen_suspect` + reason (ad still approved). `dupSameWeak` (own prior ad similar, insufficient evidence) → flag `dup_suspect` + reason. `maskedDup` → flag `dup_claim_masked`.
6. Otherwise → **approve**; `dup_of` = union of same/same_weak/weak; `dup_delete` = delete list; source `model`.

## `classifyDuplicates($ad, $candidates, $modelDupIds)`
- `modelSays` = model listed the candidate in `duplicate_of`; `strong` = AdDedupe flagged strong image match.
- **Same seller**: qualifies (`strong` OR `modelSays`) AND `AdDedupe::corroborates()` (non-visual evidence) → `same` (deletable); qualifies but no corroboration → `same_weak`. Never goes to `stolen`.
- **Other seller**: `modelSays && strong && corroborates` → `stolen`. `modelSays` alone OR `strong` alone → `weak`. So other-seller rejection needs all three signals.
- Everything int-cast; candidates without `ad` skipped.

## `stripDupOnlyViolations($violations, $reasons)`
- Concatenate all reasons; if empty or `DUP_CLAIM_RE` (`/تکرار|کپی|سرقت|دزد|یکسان|یکی\s*(است|اند)|همان\s*(اکانت|[آا]گهی)|duplicate|stolen|steal|copy/iu`) does NOT match → return violations untouched.
- If it matches → keep only non-`DUP_MASKABLE` violations (adult/political/contact_info survive; spam/irrelevant dropped).

## `parse($raw, $ack)` — output normalization
- Empty → null. `ack` present and not found in raw → null.
- Fenced JSON (```json … ```) or first `{...}` block extracted.
- Must decode to array AND contain at least one known key (VIOLATIONS + `confidence` + `duplicate_of`).
- `confidence` normalized to one of high/medium/low, **default `medium`** (never trusts the model's arbitrary value — beware: a `confidence` of high + a violation = auto-reject).
- `duplicate_of`: ints > 0 only, unique-ified.
- `reasons`: non-empty trimmed, truncated at 300 chars each, **max 6**.
- `summary`: truncated at 300.
- `contact_where`: string, default `'none'`.
- Violations: `!empty($d[$v])`.

## System prompt rules (encoded policy)
- Assumption of innocence: "default is healthy ad; game screenshots (inventory, weapons, skins, stats, rank, shop) are normal". Only *clearly obvious* violations flagged.
- **spam**: cross-selling/ad of another site/channel, gibberish, or not-a-listing. Typo-ridden/reall loosely written Persian is explicitly NOT spam.
- **adult**: only real pornography / nudity / explicit sexual text; in-game skins (bodysuits/bikinis/tops) are explicitly never adult.
- **political**: only real-world controversial political/religious slogans; in-game flags, server names (ME, Asia), in-game symbols are not.
- **contact_info**: phone/Telegram/WhatsApp/Instagram/link — in text or written on images; in-game names, the account's own numeric ID, clan names, and the site's own watermark (pubg-sell) excluded.
- **irrelevant**: photos unrelated to the game (personal photos, selfies, black/corrupt); any in-game screenshot is relevant.
- **duplicate_of**: only with real evidence (same UID/name/item/level), never from image-distance alone; explicitly told: **do not report duplication as spam/irrelevant — those reports are ignored** (mirrors `stripDupOnlyViolations`).
- confidence discipline warning: high = auto-delete, so only when certain; medium/low → admin review.
- reasons must be seller-comprehensible (shown in seller panel), short, respectful, actionable.
- Missing ack → `{"error":"no_prompt"}` / no judgment.
- Output schema: `{"ack","spam","adult","political","contact_info","contact_where","irrelevant","duplicate_of":[],"confidence","reasons":[],"summary"}`.

## Prompt content (`prompt()`)
- Ad facts: id, account type, level, UC, rank, final price (number_format + تومان), total photo count (with "(only first 4 attached)" note when >4).
- Ad text (user-written, labeled "just data"), truncated to **4000 chars**.
- Auto-scan hints: soft hits with samples (or "(no findings)").
- `AdDedupe::renderCandidates()` — the candidates block.
- Only **first 4 images** sent to model (quota control); hashing/dedupe still runs on all images.

## Cost / metrics
- `cost_usd` accumulated from model responses across both attempts.
- `duration_ms` from `microtime`.

---

# 4. `app/Services/ListingService.php` — listing creation flow

## Flow (`createListing(Request $reg, $account, $username)`)
1. `$registerPrice = (int)$reg->input('price', 0)`.
2. `$ppri = $this->calculateFinalPrice($registerPrice, $reg->namesite, 13)`.
3. `$viprequest = ($ppri >= (int)config('listing.vip_gate', 20000000)) ? 'yes' : 'no'`.
4. Game sessions processed via `processGameSessions` with configurable max dynamic session count (default `19` from `varInfor['pubgmobilesession']`).
5. **Payment staging row** written immediately (legacy `pyerment` table) via `prepareListingPayment`.
6. **Sell-fee handling** (`config('listing.sell_fee', 2000)` fixed per listing):
   - If `Auth::check()` AND (`paywithwallet` input OR **wallet balance `< 0`** — i.e. negative balance forces wallet path):
     - `cache >= fee` → **full wallet payment** via `walletController::cpu($fee, 'ثبت آگهی', false)`; `walletPaid=true`; gateway amount 0.
     - `cache < fee` → **partial**: reserve the whole `cache` balance, charge remainder to gateway. `reserved=$cache`, `feeForGateway=$fee-$cache`.
     - (Note: if cache is negative, `cpu()` gets a negative amount — reserves a negative sum, effectively charging the full fee to gateway plus rebalancing negative debt... actually `reserved = cache` (negative), `feeForGateway = fee - cache = fee + |cache|`.)
   - Gateway-affirmed users skip wallet entirely.
7. **Session handoff** (keys `pgsl_keyconvart`, `pgsl_keyconvart2`, `pgsl_LinkAPrice` = ppri, `pgsl_LinkAPriceWallet` = reserved, `pgsl_LinkAWallet` = `'sell'`, `pgsl_refidWallet`).
8. **`fulfillListing`** creates the P3 Listing row (status `Pending`), with optional `$translator`.
9. Return `{payment: 'wallet'|'gateway', id, auth_token, priceend: $feeForGateway}` — caller reports whether the remaining fee must go to the gateway.

## `calculateFinalPrice($basePrice, $siteName, $markupPercent=13)`
- `pubgen` sites → `(int)($basePrice * 60000)` — the EUR-to-IRR conversion logic (hardcoded 60,000 divisor, effectively an exchange rate constant).
- Otherwise: `priceWithCommission = basePrice + ceil(basePrice*13/100)` (the 13% is the default commission markup, but passed explicitly as `13` by the only caller). **000-normalization**: if more than 3 digits, truncate to remove the last 3 digits and append `000` — i.e. floor-to-thousand from the commission-inflated price. ≤1000 stays as-is.
  - Example: base 5,000,000 → 5,650,000 → "5650"+"000" = 5,650,000 (already ending in 000, unchanged by coincidence); base 3,700,000 → 4,181,000 → 4,181,000. Note: since commission add is `ceil(base*13/100)` and normalization truncates to thousand, any base price produces a multiple of 1000.
- `calculatePresoff` delegates to `PresoffService::calculate` (single source of truth).

## `processGameSessions($input, $maxSessionsConfig)`
Merges three session input naming conventions into two strings:
- Legacy 1: `sessione{1-19}` → elites, `sessionm{1-19}` → maxs.
- Legacy 2: `msessionem{M1..M22}`, `mmsessionem{M1..M22}`.
- Dynamic: `msessionema{A1..An}`, `mmsessionema{A1..An}` where n = config (`varInfor['pubgmobilesession']` default 19).
- Output: `implode('/', $elites)` with a **trailing slash** when non-empty (`'1/3/'`), same for maxs. (Deliberately preserved quirk.)

## `processListingImages($request, $oldImgMap, $uploadPath='/ott/uploads/map/')`
- Requires file `image1`; else returns `false`.
- Random 15-char prefix per batch. Up to 4 images (`image1..image4`), suffix logic: `image2` → suffix `0`, then increment → image2:`0`, image3:`1`, image4:`2`.
- Two watermarked variants per image:
  - `{prefix}{suffix}n.jpg` — resized to **width 450** (targetHeight = 450*h/w), watermark3 `image/watermark3.png` at (20,20), JPEG 100.
  - `{prefix}{suffix}.jpg` — **original size**, watermark2 at (20,20), JPEG 100.
- Editing mode: when `$oldImgMap` provided, old `n.jpg`/`.jpg` files for same suffixes are unlinked first.
- Returns the prefix.

## `validateDiscountCode($code, $accountType, $varInfor)`
- Lookup `ry_acc` where `pwd` (lowercased) matches code **and** `agahi='sell'`, ordered id-desc, first.
- Guards:
  - Not found or case-insensitive mismatch (redundant double-check) → "Discount code not found".
  - `ss=='ybm'` (one-time use): `timeend <= 0` → "usage limit reached"; note `timeend` is *decremented by usage elsewhere*.
  - else `time != 0`: time-window check in **'Ymd' format**; timezone is **host-dependent**: `pubgsell.com`/`www.pubgsell.com` → `Europe/London`, everything else (incl. pubg-sell.ir) → `Asia/Tehran`. `time` (start) `> today` → "not active yet"; `timeend < today` → "expired".
  - Account type: `account != 'all'` requires exact match, **except** `account == 'channelothergames'` is accepted for `channelpage` or `othergames` (`$ignorecodeseller`).
- Returns `[true, null, $model]` on success.

## `prepareListingPayment` (legacy staging write)
All game-specific fields only when account is NOT `channelpage`/`othergames` (`infor2` lvl, `infor4` system, `infor9` noelogin, `infor10` uc default 0, `infor11` rank, `infor12` royalpass, `infor23` regioncallof, `infor24` rowmember, `infor25` regionclan, `infor26` noeclan, `infor15` skinvizhes, `infor16` commentclan, `infor17` noelogin2, `infor21` regionpubg, `infor22` link3pubg, `infor27` link4pubg, `viprequest`). Universal: `infor1`=ppri(final), `infor13`=raw price, `infor3`=comment, `infor8`=name, `infor19/20`=elite/max sessions, `infor5`=noeno(attr), `infor6`=username, `infor18`=accountType. Two random 15-char keys `keyconvart`/`keyconvart2`.

## `initiateListingPayment($price, $username, $siteName, $varInfor)`
- `pubgen` → **Payeer** PayPal sell (`LaravelPayeerCheckoutController::paypalsell`).
- `varInfor['portfarei'] ?? 'saman'`; `'bahamta'` → bahamtaController (redirect URL, callback `/msg/sell`).
- Default → **Saman via PaymentService, amount × 10 (IRR→Rial)** with redirect to `/msg/sell`.

## `fulfillListing(pyerment $payer, $refNum, $siteName, $refidWallet, $priceWallet, $paymentNoe, $translator)`
- Creates P3 Listing: 6-char `auth_token`; `serial_number`=`infor6`; `price`=`infor1` (final); `level`=(int)infor2; `register_price`=infor13 (buyer's submitted price); `account`=infor18; `member_count`=(int)infor24; `payment_type`=paymentNoe; **`discount_preset` = `PresoffService::calculate(ppri)` recomputed at fulfillment**; `is_pin` = (**lossy**) `infor5 === 'pin'` only (legacy `attr` had other values, only `'pin'` maps true — everything else false); **status = `Pending`** always (comment: legacy `ss='mlgh'|'ntverify'` were both pre-finalize pending; becomes Active only after `finalizeWithImages` uploads the first image).
- Translations (`handleFulfillmentTranslations`): for `pubgen` sites, comment/name are translated EN→FA into `comment_text`/`name`, and the EN originals preserved (`comment_en`=urldecode(infor3), `name_en`=infor8). Otherwise FA input stored as-is and EN fields translated FA→EN.
- Cache clear + **referral logging** if `$_COOKIE['moarefisode']` present (`moarefController::moareflog(...,'sell',...)`).

## `clearListingCache($category=null)`
Forgets every `listing_count_{cat}_{status}_{attr}` key; categories set = `['pubg','callof','clan','othergames','channelpage','warzone','all']` (plus the given one if in the list); statuses active/sold; attrs all/pin/nonpin.

## `clearListingSession()`
Forgets the whole `pgsl_*` sell-state cluster including signature keys `pgsl_sell_user_id`, `pgsl_sell_started_at`, `pgsl_sell_sig`.

## Edge cases / hardcoded values
- Sell fee default `2000` Toman (config-overridable).
- VIP gate default `20000000`.
- Markup `13`.
- EUR conversion `60000`.
- Watermark images `image/watermark2.png`, `watermark3.png`.
- `i==2` suffix quirk and the trailing-slash session strings.
- Negative-balance users are *forced* through the wallet settlement path.
- No `paywithwallet` + insufficient funds → partial via gateway, gate amounts passed through session.
- Auth-required field `$username` used for serial_number only via `infor6`; the P3 Listing row is created **before** payment verification (status Pending, so harmless if abandoned).

---

# 5. `app/Services/OrderService.php` — purchase price calculation

## `calculatePurchasePrice(Listing $listing, array $varInfor, $discountCode, $useVaseteh, $siteName='pubg')`
1. **Base price**: `pubgen` sites pick `price_en` if non-zero, else `price`; other sites always `price`.
2. **Discount code**: validated via `DiscountCode::valid($code)` (P3 model, likely equivalent logic to ListingService's ry_acc path). Amount = `floor(basePrice * percent / 100)` (floor, not ceil — lossy in buyer's favor vs. the caption path which ceils).
3. `priceAfterDiscount = basePrice − discountAmount`.
4. **pubgen (EN/EUR) branch**:
   - `pricedoller = (priceAfterDiscount / varInfor['priceofdollor']) * varInfor['darsadoffen']`.
   - If `discount_preset != 0` AND `varInfor['feebuyereroffen']=='yes'` → `finalPrice = PresoffService::applyDiscount(pricedoller, discount_preset)` (ceil). **No 000-normalization** in this branch.
   - Else → `finalPrice = ceil(pricedoller)`.
5. **IRR branch** (default):
   - If `discount_preset != 0` AND `feebuyereroff=='yes'` **AND `feeselleroff != 'yes'`** → apply `PresoffService::applyDiscount(priceAfterDiscount, discount_preset)` then **000-normalize** (`substr(0,-3).'000'`, floor-to-thousand — note this truncates, unlike ListingService which adds nothing; comparison matters). Note the crucial asymmetry: **when `feeselleroff=='yes'`, no discount is applied at all** (the buy side only honors the buyer-off; the seller-fee direction exists only in listing captions/sale flow). Also note: if `feebuyereroff=='yes'` but `feeselleroff=='yes'`, the price stays at priceAfterDiscount WITHOUT the discount being applied — asymmetric with the caption builder which would have shown the swapped +/- display.
   - VAT: `vatPercent = varInfor['vatpricepay'] ?? 0`; `taxAmount = finalPrice * vatPercent/100`; `finalPrice *= (1 + vatPercent/100)` (included in price, not added on top).
   - Vaseteh (intermediary fee): `useVaseteh` → `finalPrice += varInfor['priceofvaseteh'] ?? 0` (flat add, **after VAT** — so the intermediary fee itself is not VAT-taxed).
6. Returns `['finalPrice', 'taxAmount', 'discountAmount']`.

Spelling note on `finalPrice**x**` (plural variable in the return array).

## `clearOrderSession()`
Forgets the full `pgsl_*` purchase cluster including anti-replay signature keys (`pgsl_buy_user_id`, `pgsl_buy_started_at`, `pgsl_buy_sig`, `pgsl_buy_owner`).

## `fulfillOrder(Listing $listing, $buyerUsername, $pricePaid, $refNum, $paymentDetails)` → `Purchase`
- **Pre-condition**: `listing->status === Sold` → throws "این آگهی قبلاً فروخته شده است." (the sold guard).
- Buyer must exist (`P3\User::findByUsername`) else throw "کاربر خریدار یافت نشد".
- **All in one DB transaction**:
  - Create `Purchase`: listing_id, user_id, `status = PurchaseStatus::Paid` (immediately paid — no intermediate state), reference_number, price = pricePaid, type = listing->account, details = paymentDetails.
  - `listing->update(['status' => Sold])`.
  - `clearListingCache($listing->account)`.
  - `notifyOrder()` — hardcoded Telegram message `"Account Sold!\nID…\nBuyer…\nPrice…"` sent via `SmsService::sendViaTelegram(config('secrets.admin_telegram_id'), …)`.
- Returns the Purchase.
- **Race note**: the Sold-check happens *before* the transaction; inside the transaction there's no `lockForUpdate` on the listing row — concurrent double-buy could both pass the pre-check and both create Paid purchases + Sold updates unless DB emits a unique constraint/certainty. (Contrast with `PaymentService::verifySamanPayment` which does row-lock.)

## Edge cases
- `price_en` used even when the listing was published on FA site but the EN site requests it (cross-currency shopping possible depending on routing).
- `DiscountCode::valid` usage but the model's `price` here is compared against `listing->price` — the discount percent applies to the base price *before* VAT and presoff.
- VAT applied to priceAfterDiscount-discounted amount; presoff discount (when applied) happens before VAT; vaseteh after VAT.

---

# 6. `app/Services/PaymentService.php` — gateway integration (Saman + BluePay)

## Hardcoded credentials (embedded in the class — notable because hardcoded, not config)
- `merchantID = "11584453"`
- `password = "6104320"` (declared but **never used** anywhere in the file)
- `proxyUrl = 'https://shaparak.pubg-sell.ir/proxy.php'` (server-to-server verification proxy)
- `bluePayProxyUrl = 'https://shaparak.pubg-sell.ir/bluepay_token.php'`
- Saman payment page: `https://sep.shaparak.ir/Payment.aspx`.
- Implements `App\Contracts\PaymentGatewayInterface` (`initiate`/`verify`).

## Flow: `initiateSamanPayment($amount /*Rial*/, $callbackUrl)`
1. Generate unique resnum: `substr(md5(microtime()),0,20)` retried until collision-free against `sb_payments.reservation_number`.
2. `SBPayment::create` with `reservation_number`, `amount`, `status = PaymentStatus::Pending`, `ip = request()->ip()`.
3. Auto-submitting HTML form posting `Amount`, `ResNum`, `MID` (= merchantID), `RedirectURL` to Saman.
4. Any exception → `Log::error` + returns `null` (caller falls to error UI).

## Flow: `verifySamanPayment(array $params, $username=null)`
- Validates query: `State === 'OK'` AND non-empty `ResNum` AND non-empty `RefNum`; else `[false, "Transaction failed or cancelled. State: $state", 0]`.
- Transaction lookup by `res_number` → missing → `[false,"Transaction not found.",0]`.
- **Replay guard**: `status === Verified` → `[false, "tekrari", amount]` (duplicate callback).
- **Bank-side double-verify proxy**: `callBankVerifyProxy($refNum, merchantID)` → returns either the bank's verified amount (raw body trimmed) or an error string ("Proxy Error: {status}" / "Connection Error: {msg}" on exception). The proxy call carries header `x-server-auth: config('secrets.saman_proxy')` and posts **form-encoded** `refNum`+`merchantID` with TLS verification disabled (`withoutVerifying()` — HTTP/SSL-unverified, noteworthy for security).
- Non-numeric or `<=0` verified amount → `[false,"Bank verification failed: $verifiedAmount",0]`.
- **Transactional commit with row lock**: inside `DB::transaction`, re-select the row with `lockForUpdate()`. Re-check Verified (second replay guard inside the lock). Update to `Verified`, `bank = params['SecurePan'] ?? 'saman'` (**the DB column is NOT NULL default 'saman'; a Saman callback lacking SecurePan must not violate the contract**), `reference_number = RefNum`, `payload` = filtered `{TRACENO?, username?}`.
- **Amount integrity check**: `verifiedAmount < transaction->amount` → `[false,"Paid amount ($verifiedAmount) is less than required (amount)",$verifiedAmount]` — **but note the row was already marked Verified before this check** (the update happens before the comparison), a deliberate-but-risky order: underpayment still flips status to Verified inside the DB, then the caller sees failure. (The refund/chargeback would have to be manual.)
- Success → `[true,"Payment successful",$verifiedAmount]`.

## Flow: `initiateBluePay($amount, $callbackUrl)`
- Same resnum generation; POST to BluePay proxy (TLS-unverified): `action='token'`, `TerminalId=merchantID`, `Amount`, `ResNum`, `RedirectUrl`, `CellNumber=''`.
- Success when HTTP ok AND `data['status']===1` AND non-empty `data['token']` → persists the Pending row and returns the raw proxy response. Otherwise `null`.

## `generateSamanForm` / `generateUniqueResNum`
As described above. Note: form fields `Amount`, `ResNum`, `MID`, `RedirectURL` — lowercase `MID` literal matches Saman's expected POST name.

## Edge cases / notable behavior
- `password` property is dead code (unused) — likely a leftover from a copy-pasted integration.
- Callback amounts compared in **Rials**; callers multiply IRR prices by 10 (see `ListingService::initiateListingPayment`) — a unit convention that can silently double/misprice if any caller forgets the ×10.
- Python's `withoutVerifying()` on both proxies.
- Replay protection is dual: pre-transaction status check + locked in-transaction recheck (`tekrari`).
- IP recorded at initiation from `request()->ip()`.

---

# 7. `app/Services/AdminFinancialService.php` — financial facade

## Design
Thin facade (Lane E3 split). Constructs three real services: `WalletService`, `SettlementService`, `DepositService($paymentService)`. All P3-cutover concerns handled here: legacy `App\Models\User` (auth) ↔ clean `App\Models\P3\User` bridging.

## `creditUser(User $user, int $amount, string $description, bool $gifttoall=false, $receipt=null): string`
- Resolves clean user (auto-creates if missing — mirrored from DepositService::ensureGuestExists so admin credits are never silently lost).
- `markGiftedIfNeeded` — legacy-side flag `gifttoall='yes'` required so the legacy `giftchargeall` loop still picks the user up (no equivalent on P3 schema).
- Reference = passed receipt string if non-empty, else `'wlt_' . Str::random(20) . '_' . time()`.
- Delegates to `WalletService::creditUser`. Returns the reference (legacy callers consume the string shape).

## `debitUser(...)` 
Same bridge + reference + `WalletService::debitUser`.

## `processWalletDeposit(int $amount, string $description='', bool $payto=false, bool $isCredit=true): string`
- Resolves clean user for the **authenticated** legacy user via `resolveCleanUser()`; null → `RuntimeException('کاربری یافت نشد')`.
- Delegates to `WalletService::processWalletDeposit($cleanUser, …)`.

## `resolveBridgeUser(username): CleanUser`
`findByUsername ?? create(['username'=>…, 'password'=>Hash::make(Str::random(16))])` — auto-provisioned clean users get a random unguessable hash, effectively never logged in on clean schema.

## Passthroughs
- `verifyTransaction(refid): ?WalletTransaction` → WalletService.
- `recordSaleRow(refid, $row)` → WalletService.
- `processOrderPayment(clash $account, User $buyer, int $amount, array $paymentData): array` → SettlementService (HMAC-side buy flow).
- `verifyPaymentCallback(params, username, expectedOwnerKey, expectedAmount, expectedPaykasr, expectedAccountId): array` → SettlementService — an order-replay/coherence check keyed on expected owner-key + amount + paykasr + account id.
- `computeOwnerKey(array $data): string` — private facade wrapper (kept for a reflection test) around SettlementService HMAC computation.
- `getTransactionLog(string $username, int $limit=50): array` → WalletService (default 50 rows).
- `processSettlement(string $refid, bool $noe=false)` → SettlementService (kasr/reversal with locking — signature implies two-sided settlement or settlement vs. reversal via `$noe`).
- `getBuyerUsername(Request): ?string` → DepositService (guest or authenticated).
- `ensureGuestExists(username): void` → DepositService (guest auto-register).
- `initiatePayment(int $amount, string $username, Request $reg)` → DepositService, gateway-aware.
- `verifyPaymentCallbackFull(array $params): array` → SettlementService — full HMAC verification (order path).
- `handleGatewayACallback(Request $request)` → DepositService — handles legacy gateway A (bahamta + saman) callbacks.

## Business rules surfaced
- Guest purchases are supported end-to-end (guest username resolution + auto-register on the clean schema).
- All financial writes go through clean-schema services; legacy rows only used for auth/gift-flag purposes.
- Reference numbers are caller-suppliable (idempotency/refund replay by passing the same receipt).
- HMAC owner-key verification guards payment callback integrity (expectedAmount/expectedPaykasr/expectedAccountId checks) — meaning the gateway callback carries an HMAC covering owner+order amounts.

---

## Cross-cutting summary

- **Price units**: Toman (IRR) internally; Rials at the Saman gateway (×10); EUR on `pubgen` via `price_en` + `priceofdollor` exchange; secrets: `secrets.saman_proxy`, `secrets.admin_telegram_id`.
- **The discount tier ladder (`PresoffService`)** — deliberately reproduced with its duplicated 5% tier:
  - ≥20,000,000 → 7%; ≥15,000,000 → 6%; ≥10,000,000 → 5%; ≥5,000,000 → 4%; ≥2,000,000 → 3%; ≥100,000 → 5% (legacy duplicate quirk); else 2%.
- **The 000-normalization** is applied inconsistently by design (legacy parity): ListingService floors commission+price to `…000`, OrderService floors the discounted price to `…000` on IRR, ListingCaptionService adds 1 to the truncated thousands before appending 000, Payeer/pubgen paths don't normalize.
- **VIP gate** `config('listing.vip_gate')` default 20,000,000 drives: VIP request at listing creation, pinned+VIP display slice on storefront, and caption `vip` flag.
- **State machine**: `Pending(2) → Active(0) → Sold(1)` plus `Banned(3)`; Pending→Active only after first image upload at finalization; Sold is terminal (both fulfillOrder guard and storefront Sold page); Banned excluded from all public views; buy/finalize/edit gates sit on Pending/Active+edit.
- **Anti-fraud layers**: dual Saman replay guards (status + row-lock), bank-side proxy verification, HMAC order callbacks, AI ad-review `hold`-on-any-error policy, and the empirically-grounded dedupe evidence bar.
