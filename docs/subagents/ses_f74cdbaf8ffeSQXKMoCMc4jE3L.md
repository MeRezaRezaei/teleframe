# Subagent report `ses_f74cdbaf8ffeSQXKMoCMc4jE3L`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f74cdf059ffeCC3nmajdC5qZ74`
- title: Analyze all Service files (@explore subagent)
- started: 2026-09-10T12:02:02Z
- messages: 6
- tokens in/out/reasoning: 142194/14464/0

---

All files read. Here is the complete structured report for all 50 service files.

---

# Complete Service File Analysis Report

## 1. AdminFinancialService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/AdminFinancialService.php`
- **Namespace:** `App\Services`
- **Class:** `AdminFinancialService`
- **Models Referenced:** `cachelog`, `clash`, `User`
- **Key Database Operations:** None directly; delegates entirely to `WalletService`, `SettlementService`, and `DepositService`. Instantiates them in constructor via `new`.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Thin facade/orchestrator that composes three specialized financial services (`WalletService`, `SettlementService`, `DepositService`). All wallet credit/debit, payment processing, HMAC verification, settlement, and gateway callback handling are delegated. No business logic lives here.

---

## 2. Bot/BotAdminService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotAdminService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotAdminService`
- **Models Referenced:** `BotUser`, `BotOffer`
- **Key Database Operations:** `BotUser::where('id', $telegramId)->update(['status' => -1])` (block); `BotUser::where('id', $telegramId)->update(['status' => 0])` (unblock); `BotUser::where('status', -1)->orderBy('id')->get(['id'])` (get blocked); `BotOffer::where('status', $status)->orderBy('value', 'asc')->get(...)` (get offer codes).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Telegram bot admin operations -- checks if a user is an admin (from config list), sends admin/user keyboard panels, blocks/unblocks bot users by setting `status` to -1/0, retrieves blocked users, and formats/displays offer codes with inline keyboard builders.

---

## 3. Bot/BotAdsService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotAdsService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotAdsService`
- **Models Referenced:** `BotUser`
- **Key Database Operations:** `BotUser::where('status', '!=', -1)->get(['id'])` -- fetches all active (non-blocked) users for broadcasting.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Telegram broadcast service. Sends text, photo, video, audio, document, voice messages, and forwarded messages to all active (non-blocked) bot users. Includes 0.1s rate-limit delay between sends and logs failures per user.

---

## 4. Bot/BotContactService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotContactService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotContactService`
- **Models Referenced:** `BotUser` (imported but not directly queried -- relies on config admin list).
- **Key Database Operations:** None. Admin check is via `in_array($telegramId, $this->adminList)` from config.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Handles user-to-admin communication through the Telegram bot. If the sender is an admin, the message is forwarded to all admins. If the sender is a regular user, they receive a confirmation that their message was forwarded. Supports text, documents, photos, videos, and voice.

---

## 5. Bot/BotHelpService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotHelpService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotHelpService`
- **Models Referenced:** None.
- **Key Database Operations:** None.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Pure presentation service for the Telegram bot. Sends help text (referral requirements, lottery info, support link) and about text (platform description, links) to users along with the standard user keyboard.

---

## 6. Bot/BotInviteService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotInviteService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotInviteService`
- **Models Referenced:** `BotUser` (via `BotUserService`)
- **Key Database Operations:** Delegates to `BotUserService` for: `getUser`, `updateLastRequest`, `updateProfile`, `registerReferral`, `getReferralCount`. The referral chain writes: `BotSubgroup::create(...)`, increments `subgroups` and `score`, sets `team_leader_id`.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Implements the Telegram bot referral/invite chain. Handles `/start <id>` with numeric inviter ID parsing, callback_query `joinChannel` confirmation. Validates self-link prevention, duplicate invite prevention, and inviter existence. Sends threshold/congratulations messages when referral count reaches the configured minimum. Port of the legacy `public/telapibot/actions/start.php`.

---

## 7. Bot/BotLinkService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotLinkService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotLinkService`
- **Models Referenced:** `BotUser` (imported but not queried directly).
- **Key Database Operations:** None.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Generates and displays the user's personal Telegram bot invite link (`https://t.me/{botUsername}?start={telegramId}`). Sends the link with the standard keyboard and an explanation of the referral system.

---

## 8. Bot/BotLotteryService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotLotteryService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotLotteryService`
- **Models Referenced:** `BotUser`, `BotSubgroup`
- **Key Database Operations:** `BotUser::where('reg_status', 1)->whereHas('subgroups', ...)->inRandomOrder()->first()` (draw winner); `BotSubgroup::where('user_id', $winner->id)->count()` (count referrals); `BotUser::where('id', $winner->id)->update(['score' => 0])` (reset score); `BotSubgroup::where('user_id', $winner->id)->delete()` (cleanup for invalid winners); `BotUser::where('team_leader_id', $winner->id)->update(['team_leader_id' => '0'])` (reset team leader).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Draws a random lottery winner among registered users who have sufficient referrals. Verifies the winner is still in the Telegram channel and hasn't blocked the bot. If valid, displays winner info (name, phone, team leader, score, date) and resets their score. If invalid (left channel or blocked bot), cleans up all referral data (subgroups, score, name, mobile, reg_status, team_leader_id).

---

## 9. Bot/BotOfferService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotOfferService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotOfferService`
- **Models Referenced:** `BotOffer`, `BotUser`
- **Key Database Operations:** `BotOffer::getAvailableByType($type)` (static scope); `$offer->update([...])` (mark used); `BotUser::where('id', $telegramId)->decrement('score', $scoreCost)` (deduct points); `BotOffer::create([...])` (create new); `BotOffer::destroy($offerId)` (delete); `BotOffer::where('status', $status)->orderBy('value', 'asc')->get()` (list); `BotOffer::count()`, `BotOffer::where('status', 0)->count()`, `BotOffer::where('status', 1)->count()`, `BotOffer::selectRaw(...)->groupBy('type')->pluck(...)` (stats).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Manages Telegram bot discount coupon codes (offers). Retrieves available offers by type, claims them (sets `user_id`, `date_used`, `status=1`), creates new offers, deletes offers, lists by status, and computes usage statistics (total, available, used, by type).

---

## 10. Bot/BotPaymentService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotPaymentService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotPaymentService`
- **Models Referenced:** `BotUser`
- **Key Database Operations:** `BotUser::find($telegramId)` (read score after claim).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Handles the bot's score-to-discount-coupon redemption flow. Maps user score to a tier (10-100 points in 10-point steps), delegates to `BotOfferService::claimOffer()` to claim a coupon, then sends the coupon code and remaining score to the user.

---

## 11. Bot/BotPubgService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotPubgService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotPubgService`
- **Models Referenced:** `BotUser`
- **Key Database Operations:** `BotUser::find($telegramId)` (get user for panel display).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Pure presentation service for the Telegram bot. Displays: sell guide, buy guide, transaction guide, trust guide, services list, and user panel (showing ID, name, mobile, score, subgroups, team leader, join date). All text is in Persian.

---

## 12. Bot/BotRegisterService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotRegisterService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotRegisterService`
- **Models Referenced:** `BotUser`
- **Key Database Operations:** `BotUser::where('id', $telegramId)->update(['last_query' => 'register'])` (start registration); `BotUser::where('id', $telegramId)->update(['name' => $name, 'last_query' => 'mobile'])` (save name); `BotUser::where('id', $telegramId)->update(['mobile' => $phoneNumber, 'reg_status' => 1, 'last_query' => null])` (save mobile, complete); `BotUser::where('id', $telegramId)->update(['last_query' => null])` (cancel).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Multi-step lottery registration flow for the Telegram bot. Checks if user is already registered or has enough referrals. If eligible, walks through: (1) set `last_query=register`, (2) ask for name, (3) ask for phone via contact button, (4) set `reg_status=1` to complete registration. Supports cancellation.

---

## 13. Bot/BotScoreService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotScoreService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotScoreService`
- **Models Referenced:** `BotUser`, `BotSubgroup`
- **Key Database Operations:** `BotSubgroup::where('user_id', $telegramId)->count()` (subgroup count); `BotSubgroup::where('user_id', $telegramId)->with('referral')->get()` (list referrals with eager load).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Displays the user's referral score, subgroup count, and a detailed list of invited users (with names and IDs loaded via the `referral` relationship).

---

## 14. Bot/BotStatsService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotStatsService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotStatsService`
- **Models Referenced:** `BotUser`, `BotOffer`, `BotSubgroup`
- **Key Database Operations:** `BotUser::count()`, `BotUser::where('status', '!=', -1)->count()`, `BotUser::where('status', -1)->count()`, `BotUser::where('reg_status', 1)->count()`, `BotOffer::count()`, `BotOffer::where('status', 0)->count()`, `BotOffer::where('status', 1)->count()`, `BotSubgroup::count()`.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Admin-only dashboard showing aggregate statistics: total users, active users, blocked users, registered lottery users, total/available/used offer codes, and total referrals.

---

## 15. Bot/BotSupportService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotSupportService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotSupportService`
- **Models Referenced:** `BotUser` (via sub-services)
- **Key Database Operations:** None directly. Delegates all operations to sub-services (`BotUserService`, `BotOfferService`, `BotAdsService`, `BotAdminService`, `BotLotteryService`, `BotContactService`, `BotRegisterService`, `BotPubgService`, `BotPaymentService`, `BotScoreService`, `BotStatsService`, `BotHelpService`, `BotLinkService`, `BotInviteService`).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Central orchestrator/router for the Telegram bot. Handles incoming updates (messages, callback queries), routes commands (`/start`, `/buy`, `/sell`, `/lottery`, `/admin`, `/help`, `/score`, `/stats`, `/link`, `/pubg`, `/contact`), manages multi-step conversation state via `last_query`/`last_request`, and dispatches callback actions to the appropriate sub-service based on action prefixes.

---

## 16. Bot/BotUserService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Bot/BotUserService.php`
- **Namespace:** `App\Services\Bot`
- **Class:** `BotUserService`
- **Models Referenced:** `BotUser`, `BotSubgroup`
- **Key Database Operations:** `BotUser::find($telegramId)` (get); `BotUser::updateOrCreate([...])` (create/upsert); `$existing->fill($patch)->save()` (update); `BotUser::where('id', ...)->update(...)` (update fields); `BotUser::where('id', ...)->increment/decrement(...)` (score/subgroups); `BotSubgroup::create([...])` (register referral); `BotSubgroup::where('user_id', ...)->count()` (count); `BotSubgroup::where('user_id', ...)->with('referral')->get()` (list referrals); `BotUser::all()`, `BotUser::count()`, `BotUser::where('status', '!=', -1)->count()`.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Core CRUD and referral management for Telegram bot users. `getOrCreate` carefully preserves invite state fields (`last_request`, `team_leader_id`, `score`, `subgroups`, `reg_status`, `status`) on re-entry. `registerReferral` creates the subgroup row, increments subgroups/score, and sets the team leader. Provides all user state mutations used by the other bot services.

---

## 17. CourseService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/CourseService.php`
- **Namespace:** `App\Services`
- **Class:** `CourseService`
- **Models Referenced:** `User`, `courses_buy`, `information_setting`
- **Key Database Operations:** `information_setting::where('id', 1)->update([...])` (increment view counters); `$cmt->save()` (save course purchase record); `User::where('username', $username)->update([$column => 'yes'])` (grant access).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Manages security/YouTube course views and purchases. `incrementViewCounters` tracks total and unique views per course type (using session for dedup). `fulfillCourseOrder` creates a purchase record (with Jalali date, payment details, bank info) and grants course access to the user. `streamMedia` handles byte-range HTTP streaming for protected media files. `clearSession` cleans course-related session keys.

---

## 18. DepositService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/DepositService.php`
- **Namespace:** `App\Services`
- **Class:** `DepositService`
- **Models Referenced:** `User`
- **Key Database Operations:** `User::where('username', $username)->exists()` (check existence); `User::create([...])` (auto-register guest with random password, IP, random key).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Handles payment deposit initiation and gateway callbacks for account purchases. `getBuyerUsername` extracts buyer identity from session or request (supports guest vs authenticated). `ensureGuestExists` auto-registers guest users. `initiatePayment` routes to Payeer (EUR), Bahamta, or Saman gateway based on site config. `handleGatewayACallback` processes Bahamta/Saman callbacks with verification, extracts card info/price/refnum, and sends Telegram notifications on success.

---

## 19. GamePromoClient.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/GamePromoClient.php`
- **Namespace:** `App\Services`
- **Class:** `GamePromoClient`
- **Models Referenced:** None.
- **Key Database Operations:** None.
- **Casts/Transforms:** None.
- **Business Logic Summary:** HTTP client for `api.gamepromo.io` (Hamster Kombat game promo API). Provides three endpoints: `register-event`, `login-client`, and `create-code`. Supports optional Guzzle proxy for IP rotation. Returns decoded JSON array or null on failure. Collapses legacy curl variants into a single code path.

---

## 20. GoogleTranslateTokenGenerator.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/GoogleTranslateTokenGenerator.php`
- **Namespace:** `App\Services`
- **Class:** `GoogleTranslateTokenGenerator`
- **Models Referenced:** None.
- **Key Database Operations:** None.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Generates Google Translate API tokens (tkk). A byte-for-byte PHP port of Google's JavaScript `generateTk` function. Takes text input and a TKK value, performs UTF-16LE encoding, applies the same bitwise operations as Google's `element_main.js`, and returns a token string. Used for unofficial Google Translate API access.

---

## 21. HamsterResponseService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/HamsterResponseService.php`
- **Namespace:** `App\Services`
- **Class:** `HamsterResponseService`
- **Models Referenced:** None.
- **Key Database Operations:** None.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Classifies Hamster Kombat `check_code` API responses into three categories: `'promo'` (has code), `'skip'` (TooManyRegister error or hasCode=false), or `'unknown'` (unclassifiable). Handles the legacy PHP quirk where accessing a missing `hasCode` key on the right side of `||` would cause a warning/fatal in strict mode.

---

## 22. IpBlockService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/IpBlockService.php`
- **Namespace:** `App\Services`
- **Class:** `IpBlockService`
- **Models Referenced:** `ipblock`
- **Key Database Operations:** `ipblock::where(['ip' => $ip, 'ss' => 'block'])->get()` (check blocked); `ipblock::where([...])->update(['ss' => 'wait', ...])` (state transitions); `new ipblock(); ... $record->save()` (create first record); `ipblock::where(['ip' => $ip])->get()` (get all records for IP).
- **Casts/Transforms:** None.
- **Business Logic Summary:** IP-based rate limiting/blocking with a 5-state state machine: `wait -> wait2 -> wait3 -> wait4 -> block`. After 4 violations (without 24h expiry), the IP is blocked. Block expires after 86400 seconds. Supports forced unblock via "open the block" comment. Returns `true` when blocked (caller should abort), `false` when allowed. Creates Jalali timestamp on first-seen row.

---

## 23. JalaliService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/JalaliService.php`
- **Namespace:** `App\Services`
- **Class:** `JalaliService`
- **Models Referenced:** None.
- **Key Database Operations:** None.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Wrapper around `morilog/jalali` package providing Jalali (Persian/Solar Hijri) date utilities. `jdate` converts Gregorian to Jalali with format string support (compatible with legacy `jdf.php`). Also provides: `jdate_fa` (Persian digits), `gregorianToJalali`/`jalaliToGregorian` component conversion, `isValidJalaliDate`, month/day name lookup tables, and `toPersianDigits`/`toEnglishDigits` digit conversion.

---

## 24. KycGatewayService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/KycGatewayService.php`
- **Namespace:** `App\Services`
- **Class:** `KycGatewayService` implements `KycGatewayInterface`
- **Models Referenced:** None.
- **Key Database Operations:** None.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Unified HTTP transport for KYC (Know Your Customer) verification via `ehraz.io` API. Supports two modes: `send()` uses proxy-first form POST through an internal proxy endpoint (with `Host` header spoofing), `sendJson()` uses direct JSON POST. Both use `Http::withoutVerifying()` for SSL bypass. All requests include token-based Authorization and 30s timeout.

---

## 25. LegacyFormService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/LegacyFormService.php`
- **Namespace:** `App\Services`
- **Class:** `LegacyFormService`
- **Models Referenced:** None.
- **Key Database Operations:** None.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Pure HTML form builder that reproduces the legacy `createinput::get()` function verbatim. Generates form elements (text, number, email, password, tel, checkbox, radio, file, video, button, textarea) with dynamic labels, required markers, min/max attributes, and wrap-around div containers. Used by Blade views for backward-compatible form rendering.

---

## 26. LegacyInputService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/LegacyInputService.php`
- **Namespace:** `App\Services`
- **Class:** `LegacyInputService`
- **Models Referenced:** None.
- **Key Database Operations:** None.
- **Casts/Transforms:** `convertToInit` converts Persian digits to English; `htmlspecialchars` wraps PHP's `htmlspecialchars` with UTF-8/ENT_QUOTES; `setinfortoen` translates Persian labels to English for the `pubgsell.com` domain.
- **Business Logic Summary:** Collection of pure helper functions ported from the legacy `createinput.php`. Includes: Persian-to-English digit conversion, HTML entity encoding, info label lookups (yes/no/global/korean), Persian-to-English label translation (for international site), system name lookup (PUBG/PUBG PC/COD Mobile/COD PC), login type lookup (Google/Facebook/Twitter/etc.), and a cryptographically-random code generator with configurable letter/number/special character counts.

---

## 27. ListingAdminService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingAdminService.php`
- **Namespace:** `App\Services`
- **Class:** `ListingAdminService`
- **Models Referenced:** `clash`
- **Key Database Operations:** `clash::where(['id' => $numrowa])->update(['ss' => 'yes'])` (mark listing as sold).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Admin action to remove an account listing from the site by setting its status to `'yes'` (sold). After updating the `clash` row, it sends a Telegram mass notification and reposts the listing to Telegram channels via `ListingTelegramService`.

---

## 28. ListingCaptionService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingCaptionService.php`
- **Namespace:** `App\Services`
- **Class:** `ListingCaptionService`
- **Models Referenced:** `clash` (accessed as model object passed in).
- **Key Database Operations:** None directly (reads properties from the `clash` model object).
- **Casts/Transforms:** Translates account names, ranks, regions, comments, and skins via injectable translator callable. Applies `LegacyInputService::setinfortoen` for English link labels. Converts encoding to UTF-8 via `mb_convert_encoding`. VIP gate check via `config('listing.vip_gate')`.
- **Business Logic Summary:** Builds Telegram channel post captions for account listings. Supports 6 account types (pubg, callof, warzone, clan, othergames, channelpage). Each type has dedicated FA/EN caption builders with type-specific fields. Includes: legacy price block with 000-normalization quirk, presoff discount/fee display, EUR pricing with darsadoff adjustments, +20% EN discount block, video availability, purchase links, support links, and channel routing (VIP at >=20M). Also builds an Eitaa caption variant.

---

## 29. ListingPostService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingPostService.php`
- **Namespace:** `App\Services`
- **Class:** `ListingPostService`
- **Models Referenced:** `clash`
- **Key Database Operations:** `clash::where(['keyconvart' => $key, 'numberical' => $num])->first()` (get row by key); `clash::where(['id' => $row])->first()` (get for video).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Low-level listing post helpers. `getRowId` retrieves a listing ID by its `keyconvart`/`numberical` pair (returns null safely instead of fatal). `sendVideo` posts a listing's video file to the Telegram channel with caption. `sendMessage2` sends an arbitrary HTML message to a Telegram chat. `imageInputFile` wraps a local image path as a Telegram `InputFile`.

---

## 30. ListingService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingService.php`
- **Namespace:** `App\Services`
- **Class:** `ListingService`
- **Models Referenced:** `clash`, `ry_acc`, `pyerment` (created, not imported at top), `User` (via Auth)
- **Key Database Operations:** `ry_acc::where([...])->orderBy('id', 'desc')->first()` (discount code validation); `ry_acc::where([...])->exists()` (taeedie check); `new \App\Models\pyerment(); ... $payer->save()` (create payment record); `new \App\Models\clash(); ... $cmt->save()` (create listing); `Cache::forget(...)` (clear listing caches in nested loops over categories/statuses/attrs).
- **Casts/Transforms:** `LegacyInputService::randcode` for key generation; `LegacyInputService::getinfor/getsystem/noelogin` for field mapping; `PresoffService::calculate` for discount tier; `JalaliService::jdate` for Jalali timestamps; `translateController::translate` for FA/EN translation of name, rank, comments, skins, regions; `Intervention\Image` for watermarking.
- **Business Logic Summary:** Core listing creation and management service. `createListing` calculates final price with commission, processes game session checkboxes (elite/max in 3 formats), prepares payment records, handles wallet-based partial/full payment, and stores session state. `validateDiscountCode` checks discount validity (type, date range, usage limits). `fulfillListing` creates the `clash` row from the payment record with full field mapping, translation, presoff calculation, and Jalali date. `processListingImages` uploads/watermarks images (4 files, 2 watermark variants each). Clears all listing caches.

---

## 31. ListingTelegramService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/ListingTelegramService.php`
- **Namespace:** `App\Services`
- **Class:** `ListingTelegramService`
- **Models Referenced:** `clash`
- **Key Database Operations:** `clash::where(['id' => $clash->id])->update(['messageId' => ..., 'messageIden' => ..., 'messageIdvip' => ...])` (save Telegram message IDs).
- **Casts/Transforms:** Captions via `ListingCaptionService::buildCaptions`. Image sent via `InputFile`.
- **Business Logic Summary:** Handles Telegram channel posting for account listings. New post mode: sends photo+caption to FA channel, EN channel, and VIP channel (if price >= 20M). Deletes old messages if editing. Edit mode: updates captions on existing messages, appends sold notice if `ss=yes`. Handles `'noneimage'` as a no-op for legacy compatibility. Stores Telegram `messageId`/`messageIden`/`messageIdvip` on the `clash` row.

---

## 32. MahdScrapeService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/MahdScrapeService.php`
- **Namespace:** `App\Services`
- **Class:** `MahdScrapeService`
- **Models Referenced:** `numbersmahds`
- **Key Database Operations:** `numbersmahds::where(['numberphone' => $value])->first()` (dedupe phone); `numbersmahds::where(['tel' => $value])->first()` (dedupe tel); `new numbersmahds(); ... $row->save()` (save scraped record).
- **Casts/Transforms:** HTML parsing via `DOMDocument`/`DOMXPath`; SVG `d` attribute mapping for field detection; leading-zero normalization for phone numbers.
- **Business Logic Summary:** Web scraper for `mahdroo.ir` directory. Extracts kindergarten listings by: (1) fetching paginated list pages, (2) extracting detail page links via CSS class selectors and XPath, (3) parsing detail pages using SVG path `d` attributes to map icons to fields (phone, tel, address, email, URL), (4) deduplicating by phone/tel before save. Preserves legacy quirks: starts at page 62, skips detail rows 0 and >=6, handles Persian "not registered" placeholder text.

---

## 33. OfferTranslationService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/OfferTranslationService.php`
- **Namespace:** `App\Services`
- **Class:** `OfferTranslationService`
- **Models Referenced:** `clash`
- **Key Database Operations:** `clash::where(['id' => $offer->id])->update([$inputen => $textbackvalue])` or `[$inputfa => $textbackvalue]` (lazy-translate and cache missing translations).
- **Casts/Transforms:** Translation via `translateController::translate`.
- **Business Logic Summary:** Lazy translation fallback for listing caption fields. If the English field is empty and the Persian field has text, it translates Persian to English and persists the result. Vice versa for Persian site. Outputs via `echo` (legacy blade integration). Supports `?test` query param to skip translation.

---

## 34. OrderService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/OrderService.php`
- **Namespace:** `App\Services`
- **Class:** `OrderService`
- **Models Referenced:** `clash`, `buy`, `ry_acc`, `User`
- **Key Database Operations:** `ry_acc::where([...])->orderBy('id', 'desc')->first()` (discount lookup); `DB::transaction(function () { ... })` (atomic order fulfillment); `$buyRecord->save()` (create buy record); `$account->update(['ss' => 'yes'])` (mark sold); `ListingService::clearListingCache()`.
- **Casts/Transforms:** `PresoffService::applyDiscount` for price calculation; `JalaliService::jdate` for buy record timestamp; 000-normalization quirk on discount prices.
- **Business Logic Summary:** Handles account purchase calculations and fulfillment. `calculatePurchasePrice` applies discount codes (percentage-based, filtered by account type and validity), presoff tiers (with legacy 000-normalization), VAT, and optional vasateh fee. EUR site uses `price_en` with `darsadoffen` multiplier. `fulfillOrder` runs in a DB transaction: creates `buy` record, marks listing as sold, clears cache, and sends Telegram notification to admin.

---

## 35. PaymentService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/PaymentService.php`
- **Namespace:** `App\Services`
- **Class:** `PaymentService` implements `PaymentGatewayInterface`
- **Models Referenced:** `sbpayment` (aliased as `PaymentModel`)
- **Key Database Operations:** `PaymentModel::create([...])` (create payment record with res_num, amount, timestamp, IP); `PaymentModel::where('res_num', $resNum)->first()` (lookup); `PaymentModel::where('id', ...)->lockForUpdate()->first()` (row-level lock); `$locked->update([...])` (mark paid with card, TRACENO, ref_num, payment amount, username).
- **Casts/Transforms:** `JalaliService::jdate` for payment datetime; `md5(microtime())` for unique res_num generation with collision check.
- **Business Logic Summary:** Saman Bank payment gateway integration. `initiateSamanPayment` generates a unique ResNum, stores a payment record, and returns an auto-submit HTML form targeting `sep.shaparak.ir`. `verifySamanPayment` validates the callback (State=OK, ResNum/RefNum present), calls an external bank verification proxy, and atomically marks the payment as verified with row-level locking to prevent double-spend. `initiateBluePay` supports BluePay token requests through an internal proxy. Implements the `PaymentGatewayInterface` contract.

---

## 36. PresoffService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/PresoffService.php`
- **Namespace:** `App\Services`
- **Class:** `PresoffService`
- **Models Referenced:** None.
- **Key Database Operations:** None.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Single source of truth for the discount/fee tier ladder. `calculate($price)` returns a percentage tier: 7% (>=20M), 6% (>=15M), 5% (>=10M), 4% (>=5M), 3% (>=2M), 5% (>=100K, duplicate tier -- legacy quirk preserved), 2% (default). `applyDiscount` subtracts the percentage (buyer benefit). `applyFee` adds the percentage (seller commission). Both use `ceil()` for rounding.

---

## 37. PromoService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/PromoService.php`
- **Namespace:** `App\Services`
- **Class:** `PromoService`
- **Models Referenced:** `hamsterkey\code`, `hamsterkey\game`, `hamsterkey\log`, `hamsterkey\login_tmp`
- **Key Database Operations:** `login_tmp::whereDate('created_at', today)->where('status', 'active')` (get active logins); `game::where(['name' => ...])->first()` (get game config); `$loginTmp->status = 'used'; $loginTmp->save()` (mark login used); `code::where('code', ...)->first()` (check dedupe); `new code(); ... $codes->save()` (save promo code); `new login_tmp(); ... $loginTmp->save()` (save login session); `DB::table('login_tmps')->where(...)` (raw query for checkNotGetsCode); `login_tmp::where(['status' => 'active'])->count()` (count active); `game::leftJoin('codes', ...)->select(...)->groupBy(...)` (aggregate codes per game); `login_tmp::where(['status' => 'active'])->where('created_at', '<', ...)` (expire old); `code::where(['status' => 'active', 'game' => ...])->count()` (count codes per game); `new log(); ... $logs->save()` (save log).
- **Casts/Transforms:** `HamsterResponseService::classifyCheckCode` for response classification; `JalaliService::jdate` for log timestamps; `Str::uuid` for UUIDv4 generation.
- **Business Logic Summary:** Hamster Kombat promo code farming service. Orchestrates: (1) `loginForCode` creates login sessions for each game via the GamePromoClient API, (2) `checkCode` registers events and checks for promo code availability, (3) `createPromoCode` extracts and stores promo codes, (4) `checkNotGetsCode` retries code creation for previously-used logins, (5) `expireOldLogins` marks sessions older than 10 minutes as expired, (6) `howMuch` reports code inventory per game. Supports proxy rotation modes (webshare, free proxy pool).

---

## 38. ProxyPool.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/ProxyPool.php`
- **Namespace:** `App\Services`
- **Class:** `ProxyPool`
- **Models Referenced:** `hamsterkey\proxylist` (aliased as `Proxylist`)
- **Key Database Operations:** `Proxylist::truncate()` (clear pool); `new Proxylist(); ... $row->save()` (save proxy); `Proxylist::pluck('url')->all()` (get rotation order); `Proxylist::exists()` (check if pool is populated); `Proxylist::inRandomOrder()->first()` (random selection).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Manages a pool of HTTP proxies for the Hamster promo farming system. `refresh` fetches proxies from the Webshare API using multiple API keys and truncates/repopulates the database. `refreshLegacy` uses a single key. Provides `proxyFor()` which returns a Guzzle proxy URL based on mode: `true` for webshare rotating proxy, `'free'` for random pool entry, `null` for direct. Builds proxy URLs with username:password authentication.

---

## 39. SettlementService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/SettlementService.php`
- **Namespace:** `App\Services`
- **Class:** `SettlementService`
- **Models Referenced:** `cachelog`, `clash`, `User`
- **Key Database Operations:** `DB::beginTransaction/commit/rollBack` (transaction); `cachelog::where(['refid' => $refid])->lockForUpdate()->first()` (lock row); `cachelog::where(['refid' => $refid])->update(['status' => 1])` (mark processed); `$user->cache = $payevent; $user->save()` (update balance); `clash::find($rowbuy)` (get account).
- **Casts/Transforms:** `hash_hmac('sha256', ...)` for HMAC signature computation and verification; `hash_equals` for timing-safe comparison.
- **Business Logic Summary:** Handles financial settlement and payment verification. `processSettlement` processes kasr (reversal) with DB transaction and row-level locking -- validates refid, status, and ownership, then adjusts wallet balance. `processOrderPayment` computes HMAC signatures for order payment integrity. `verifyPaymentCallback` validates callback state (State=OK, RefNum present). `verifyPaymentCallbackFull` performs a complete callback verification with session-stored HMAC signature check using `hash_equals` for timing safety. `computeOwnerKey` generates either `UID:{id}` for authenticated users or `GUEST:{hmac}` for guests.

---

## 40. SitemapService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/SitemapService.php`
- **Namespace:** `App\Services`
- **Class:** `SitemapService`
- **Models Referenced:** `clash`
- **Key Database Operations:** `clash::where('ss', '!=', 'del')->get()` (get all non-deleted listings).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Generates a static XML sitemap for SEO. Builds a fixed set of site pages (home, login, uc, video, sell, buy, callof, clan, search, price, rules, privacy, about, contact) with hardcoded priorities and timestamps. Then appends paginated URLs for homepage (18 pages), buy (50 pages), callof (7 pages), sold (1133 pages), and individual listing pages (`/r/{id}`) for all non-deleted clashes. Output is byte-exact to the legacy format.

---

## 41. SiteSettingsService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/SiteSettingsService.php`
- **Namespace:** `App\Services`
- **Class:** `SiteSettingsService`
- **Models Referenced:** `information_setting`
- **Key Database Operations:** `information_setting::where(['id' => 1])->first()` or `where(['id' => 2])->first()` (get site config row); `information_setting::select('feeselleroff', 'chooseoffer')->find(1)` (pubgen extras).
- **Casts/Transforms:** `Cache::remember(...)` for 1-hour caching; `trans('site', [], 'fa'/'en')` for language dictionary merging; `number_format` for course price embedding in dictionary.
- **Business Logic Summary:** Central site configuration service. Resolves the current site name based on the request hostname (supports pubg-sell.ir, pubgsell.com, callof-sell.ir, hamsterkey.shop, new-state.ir). Loads defaults (303 keys), merges DB overrides from `information_setting`, applies host-specific channel IDs, loads pubgen-specific fee settings from record 1, applies seasonal discount themes (summer/eid/black-friday/none), and merges the language dictionary (FA or EN). Result is cached per-host for 1 hour.

---

## 42. SmsService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/SmsService.php`
- **Namespace:** `App\Services`
- **Class:** `SmsService`
- **Models Referenced:** `clash` (via `\App\Models\clash::find()`), `buy` (via `\App\Models\buy::where()`), `User` (via `\App\Models\User::where()`)
- **Key Database Operations:** `clash::find($id)`, `buy::where('row_sell', $id)->first()`, `User::where('username', $username)->first()` (all in `sendFinancialNotification`).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Multi-channel SMS and notification service. Primary: sms.ir SDK (`SmsIrService`) for verification codes, multi-parameter SMS, bulk/like-to-like SMS, and credit checking. Fallback: internal proxy at `100.100.7.100:10449`. Telegram fallback via MadelineProto API for sending messages by phone number. `sendFinancialNotification` handles financial payout notifications -- retrieves user card info, formats the message, sends via Telegram to the user and to an admin channel. Includes credit balance checking.

---

## 43. StorefrontService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/StorefrontService.php`
- **Namespace:** `App\Services`
- **Class:** `StorefrontService`
- **Models Referenced:** `clash`, `information_setting`
- **Key Database Operations:** `clash::where(['ss' => ..., 'account' => ...])->with('user:username,auth')->ordered(...)->skip(...)->take(...)->get()` (paginated listing queries); `clash::where(['id' => $row])->first()` (single listing); `$clash->increment('seenacc', 3)` (view counter); `$clash->increment('seenvideo', 3)` (video view counter); `clash::where(['video' => $file])->first()` (video lookup); `information_setting::where('id', 1)->increment(...)` (backlink/view counters); `information_setting::where('id', 1)->update([...])` (backlink counters).
- **Casts/Transforms:** `Cache::remember(...)` for count caching (600s TTL); `Game` enum for category resolution; `clash::scopeOrdered()` for sort application.
- **Business Logic Summary:** Renders all public storefront pages. `index` handles the landing page with VIP (pinned) and regular listings, supporting 33 per page. `category` renders five game-specific pages (pubg/callof/clan/othergames/warzone) using the `Game` enum. `channelpage` and `sold` render their respective listing types. `showListing` displays a single listing detail with view counter increment. `finalizeListing` handles post-payment verification rendering. `getMedia` serves map/video files. `amarVideoPlusSeen` tracks video view counters. `backlinkUC`/`backlinkCourses` track referral backlink clicks. Sort resolution is config-driven via `listing.sorts`.

---

## 44. TelegramNotifyService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/TelegramNotifyService.php`
- **Namespace:** `App\Services`
- **Class:** `TelegramNotifyService`
- **Models Referenced:** `robating`
- **Key Database Operations:** `$telegram->sendMessage(...)` (send/edit messages); `new robating(); ... $robating->save()` (log sent messages with messageId, accountid, Jalali datetime, text).
- **Casts/Transforms:** `JalaliService::jdate` for message log timestamps.
- **Business Logic Summary:** Core Telegram notification sender for the web application. `channelFor` maps channel selectors to hardcoded Telegram channel IDs. `api()`/`groupApi()` create fresh Telegram Bot API instances from config. `sendMass` sends or edits HTML messages to a channel, optionally logging the sent message to the `robating` table (for later edit/deletion). `sendChange` sends messages to a change notification channel.

---

## 45. TournamentService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/TournamentService.php`
- **Namespace:** `App\Services`
- **Class:** `TournamentService`
- **Models Referenced:** `tornument`, `tornument2` (imported but not used), `tournomentinstagramis`
- **Key Database Operations:** `tornument::create($data)` (register standard tournament entry); `tournomentinstagramis::where('code', $code)->update(['username' => $username, 'ss' => 'yes'])` (verify Instagram entry); `tournomentinstagramis::create([...])` (create Instagram entry with random code).
- **Casts/Transforms:** `bin2hex(random_bytes(4))` for Instagram entry code generation.
- **Business Logic Summary:** Handles tournament registrations. `registerStandard` creates a tournament entry from provided data. `handleInstagramEntry` manages Instagram-based entries: if a code is provided, it verifies (sets `ss=yes`); if not, it creates a new pending entry with a random 8-hex-char code.

---

## 46. TranslationService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/TranslationService.php`
- **Namespace:** `App\Services`
- **Class:** `TranslationService`
- **Models Referenced:** None.
- **Key Database Operations:** None.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Translation utility with two backends. `openAiTranslate` uses OpenAI GPT-3.5-turbo for Persian-to-English translation or SEO optimization (configurable prompt). `rapidApiTranslateTest` tests the RapidAPI Google Translate endpoint. Both are static methods with exception handling and fallback to original text.

---

## 47. UCService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/UCService.php`
- **Namespace:** `App\Services`
- **Class:** `UCService`
- **Models Referenced:** `User`, `uc` (imported but not directly queried in visible code).
- **Key Database Operations:** `User::where('id', Auth::id())->increment('rowuctimestamp', $howmany60uc)` (update daily limit counter); `User::where('id', Auth::id())->update([...])` (set new limit window).
- **Casts/Transforms:** Cookie-based tracking for guest users (`uc60_guest` JSON cookie with start/count).
- **Business Logic Summary:** UC (Unknown Cash -- in-game currency) purchase service. `getUcPrice` maps UC amounts to prices via a CSV config string (`uc:price` pairs). `calculateUcOrder` parses form data (`uc:quantity,uc:quantity,...`), computes total price, counts 60-UC purchases, and formats a display string. `checkDailyLimit` enforces a 2 UC-packs-per-24h limit for 60-UC purchases, tracked via `uctimestamp`/`rowuctimestamp` for authenticated users or cookies for guests. `updateDailyLimit` increments the counter after purchase.

---

## 48. UserCardReloadService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/UserCardReloadService.php`
- **Namespace:** `App\Services`
- **Class:** `UserCardReloadService`
- **Models Referenced:** `User`
- **Key Database Operations:** `User::where(['bankname' => ''])->get()` (get users without bank info); `User::where(['id' => $user->id])->update([...])` (update bankname, depositNumber, name).
- **Casts/Transforms:** None.
- **Business Logic Summary:** Batch-refreshes bank card information for all users who have empty `bankname`. Uses `authuserController::GetCardInfo()` to look up card details (bank name, deposit number, owner name) and updates the `User` record. Returns a count of successful and failed updates.

---

## 49. UserService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/UserService.php`
- **Namespace:** `App\Services`
- **Class:** `UserService`
- **Models Referenced:** `User`
- **Key Database Operations:** `User::select('auth')->where(['username' => $username])->first()`.
- **Casts/Transforms:** None.
- **Business Logic Summary:** Simple user verification status checker. `checkUserStatus` returns the user's `auth` field value as a string. If no user is found, returns `'false'`. If the username contains `+` (international format), returns `'true'` (auto-verified in legacy logic).

---

## 50. WalletService.php

- **File:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/WalletService.php`
- **Namespace:** `App\Services`
- **Class:** `WalletService`
- **Models Referenced:** `User`, `cachelog`
- **Key Database Operations:** `User::where(['username' => ...])->update([...])` (update balance); `new cachelog(); ... $cachelog->save()` (create transaction log); `cachelog::where('refid', $refid)->first()` (lookup transaction); `cachelog::where('refid', $refid)->update(['row' => $row])` (record sale row); `cachelog::where('username', ...)->orderBy('id', 'desc')->limit(...)->get()->toArray()` (transaction log).
- **Casts/Transforms:** `LegacyInputService::randcode` for refid generation (50+50 or 25+25 chars); `JalaliService::jdate` for transaction timestamps; timezone switching for pubgsell.com (Europe/London) vs default (Asia/Tehran).
- **Business Logic Summary:** Core wallet management service. `creditUser`/`debitUser` adjust user balances and create detailed `cachelog` entries (amount, description, +/- indicator, remaining balance, refid, IP, Jalali datetime). `processWalletDeposit` handles authenticated user deposits with optional immediate balance application. `verifyTransaction` looks up transactions by refid. `recordSaleRow` links a transaction to a sale. `getTransactionLog` retrieves paginated transaction history for a user. All operations log the client IP and use Jalali timestamps.

---

# Summary of Model References Across All Services

| Model | Referenced In (Service Count) |
|---|---|
| `clash` | 13 (AdminFinancial, ListingAdmin, ListingCaption, ListingPost, ListingService, ListingTelegram, OfferTranslation, OrderService, SettlementService, SitemapService, StorefrontService, SmsService, PresoffService via delegate) |
| `User` | 9 (AdminFinancial, CourseService, DepositService, OrderService, SmsService, UCService, UserCardReloadService, UserService, WalletService) |
| `cachelog` | 3 (AdminFinancial, SettlementService, WalletService) |
| `BotUser` | 12 (all Bot/ services) |
| `BotSubgroup` | 4 (BotAdmin, BotLottery, BotScore, BotStats, BotUserService) |
| `BotOffer` | 3 (BotAdmin, BotOffer, BotStats) |
| `buy` | 2 (OrderService, SmsService) |
| `ry_acc` | 2 (ListingService, OrderService) |
| `information_setting` | 4 (CourseService, SiteSettingsService, StorefrontService) |
| `ipblock` | 1 (IpBlockService) |
| `numbersmahds` | 1 (MahdScrapeService) |
| `robating` | 1 (TelegramNotifyService) |
| `sbpayment` (PaymentModel) | 1 (PaymentService) |
| `courses_buy` | 1 (CourseService) |
| `pyerment` | 1 (ListingService) |
| `uc` | 1 (UCService -- imported) |
| `hamsterkey\code` | 1 (PromoService) |
| `hamsterkey\game` | 1 (PromoService) |
| `hamsterkey\log` | 1 (PromoService) |
| `hamsterkey\login_tmp` | 1 (PromoService) |
| `hamsterkey\proxylist` | 1 (ProxyPool) |
| `tornument` | 1 (TournamentService) |
| `tornument2` | 1 (TournamentService -- imported, unused) |
| `tournomentinstagramis` | 1 (TournamentService) |
