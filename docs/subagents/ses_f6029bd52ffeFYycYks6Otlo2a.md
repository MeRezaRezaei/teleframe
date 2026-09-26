# Subagent report `ses_f6029bd52ffeFYycYks6Otlo2a`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602eff1dffeAmXFfZYxNSR5tj`
- title: Find missing models and BNPL (@general subagent)
- started: 2026-09-14T12:13:34Z
- messages: 16
- tokens in/out/reasoning: 117751/13394/0

---

# Codebase Exploration Summary — pubg-sell.ir (Laravel game-account marketplace)

Two parallel model stacks exist:
- **Legacy** (`App\Models`, default connection, snake_case/adhoc names, many bare `$guarded=[]` stubs)
- **Clean** (`App\Models\P3`, explicit `pubg_sell_clean` connection, proper fillable/casts/scopes, enum-backed statuses)

---

## 1. Requested focus models

### `app/Models/customrequest.php` (legacy)
Custom in-demand order ("قسمت درخواستی") with deposit.
- **Table:** `customrequests` (migration `...000085_create_customrequests_table`) — columns: `id, username, type, comment, ss (default 'wittaaed'), price (default 500000), RefNum, key1, adminnote, datefa, ip, created_at, updated_at`.
- **Fillables:** none defined (no `$fillable`/`$guarded` on model).
- **Constants (business rules):**
  - `PRICE = 500000` — deposit in **Toman** (gateway trades ×10 Rial).
  - `DEADLINE_DAYS = 7` — account search deadline.
  - Statuses: `SS_WAITING='wittaaed'`, `SS_FOUND='found'`, `SS_CREDITED='credited'`, `SS_REFUNDED='refunded'`, `SS_FORFEIT='forfeit'`; `SS_OPEN=[wittaaed, found]`.
  - Contract: deposit returned in full if no matching account in 7 days; credited to wallet on full purchase; kept by site only if customer cancels *after* a match was found. Cycle: `wittaaed → found → credited | refunded | forfeit`.
- **`TYPES` map** (code→label): pubg, callofduty, page (Instagram), telegram (channel/group), other. Helpers `typeLabel()`, `ssLabel()`.

### `app/Models/P3/UcProduct.php` (clean UC product)
- **Table:** `uc_products` on `pubg_sell_clean`.
- **Fillable:** `name, slug, uc_amount, price, price_en, in_stock, status, sort_order`.
- **Casts:** `uc_amount` int, `status` → `UcProductStatus` enum (Active=0/Disabled=1), `in_stock` bool.
- **Scopes/helpers:** `active()`, `inStock()`, `ordered()` (by sort_order), `bySlug()`. No relationships.

### `app/Models/P3/SBPayment.php` (clean Saman Bank payment)
- **Table:** `sb_payments` on `pubg_sell_clean`.
- **Fillable:** `reservation_number, reference_number, amount, status, callback_url, user_id, ip, bank, payload`.
- **Casts:** `amount` int, `status` → `PaymentStatus` enum (Pending=0/Verified=1/Failed=2/Refunded=3/Expired=4), `payload` array.
- **Relations:** `belongsTo(User)`. Accessor `getJalaliCreatedAtAttribute()`.
- **Scopes:** `pending()`, `verified()`, `failed()`. Statics: `byReservationNumber()`, `pending()`, `verified()`, `forUser()`, `latest()`.
- **Legacy twin** `App\Models\sbpayment` → **table `sbpayments`**, `$timestamps=false`, fillable `res_num, ref_num, bank, total_amont, payment, date_start, ippay, numbercard, TRACENO, username, datetimefa`; casts `total_amont/payment/date_start` int; factory `SBPaymentFactory`. (Note legacy quirk preserved.)

### `app/Models/P3/InformationSetting.php` (clean site settings)
- **Table:** `information_settings` on `pubg_sell_clean`.
- **Fillable:** `setting_key, value, section`.
- **Business logic:** static `$typeMap` casts numeric keys for type parity with legacy: `backlinkuc, backlinkucall, backlinkcourses, backlinkcoursesall, priceofdollor` → integer; `darsadoffen` → decimal:2.
- **Statics:** `valueOf($key)`, `bySection($section)` (array), `bySectionCasted($section)` (applies typeMap), `groupBySection()`.
- **Legacy twin** `App\Models\information_setting` — flat single-row table with fillables `backlinkuc…instagram` incl. `feeselleroff, lang, dir, titlesite, namesite, subjectsite, site, logo, priceofdollor, darsadoffen, chooseoffer, portaway, Aportaway, ucportaway, courseportaway, textnoamountwillbedeductedfrom, instagram`; casts match the typeMap (priceofdollor int, darsadoffen decimal:2).

### `app/Models/comment.php` (legacy)
Bare stub: `use HasFactory`, `$guarded=[]`, no table/fillable/casts. (Clean counterpart `P3\Comment` below — that one is the real comment/contact model.)

---

## 2. BNPL module (`app/Bnpl/`) — credit/installment gateways

### `BnplGateway.php` (orchestrator, 500 lines)
Pure static facade over `DB::table('bnpl_gateways')` and `DB::table('bnpl_orders')` (no Eloquent models for these tables).
- **SECTIONS:** `pubg, callof, uc, other`. **GATEWAY_KEYS:** `digipay, snapppay, tara, torobpay`.
- **Config rows** cached in-request; gracefully `[]` if table missing.
- **Filtering:** `sectionForAccount($account)` (clashes.account→section), `hasSection()`, `inRange()` (min/max price in Toman; 0=no limit), `enabledFor($section, $amountToman?)`, `eligibleRow($gkey,$section)` (server-side validation: must be enabled + include section).
- **Pricing rule — `applyPercent($baseToman,$row,$vatPercent=0)`:** total = base×(1+percent/100); if `add_vat` then ×(1+vat/100); `ceil()`; returns `['total','surcharge','label']`. Percent is described as a *replacement* for tax by default.
- **`driver($row)`:** dispatch by gkey; throws on unknown.
- **`initiate($row,$order,$callbackPath)`:** builds `order_key` (`bp`+ymdHis+10-hex of md5(uniqid)), appends `?bnpl=<gkey>&bkey=<orderKey>` to callback URL, inserts into `bnpl_orders` (purchase_type, section, row_ref, username, base_amount, surcharge, amount, status=pending, ip), snapshots all `pgsl_*` session keys into Cache `payctx:<orderKey>` (+`payctx:user:<id>`) for 180 min, then calls driver `pay()`. On failure marks order `failed`; stores `tracking_code`/`extra` from driver response.
- **`resolveCallback($reg)`:** finds order by `bkey`→order_key, else `providerId`/`transactionId`, else session `pgsl_bnpl_key`, else falls back to `token`→`tracking_code` (Tara case).
- **`sessionBound($order,$expectedType,$sessAmount,$sessRowRef)`:** anti-fraud guard — order's `purchase_type`, `amount`, `row_ref` must exactly match the session; if session `pgsl_bnpl_key` present it must equal `order_key`. Prevents cheap-order/expensive-delivery swap.
- **`verifyCallback($reg,$order)`:** duplicate-callback → returns prior `ref_num` ("tekrari"); non-pending → rejected; on driver success sets `status=paid`, `ref_num`, `pay_type`, `tracking_code`; transient exceptions keep `pending` (retryable); explicit decline → `failed`.
- **`afterFulfill($order)`:** best-effort settle/deliver → `settled`; on settle failure stays `paid` (admin follows up).
- **`abortRefund($reg,$order)`:** only if status still `pending` (won't touch paid/settled = completed deal); verify-then-`cancel()`; success → `reverted`, failure → `refund_needed` (admin manual refund).
- **`appendExtra()`:** JSON log list on `extra`, capped at 20 entries with `_t` timestamp.
- **`credFields($gkey)`:** panel form definitions per gateway (client_id/secret, username/password, base_url, category, optional proxy).

**`bnpl_gateways` migration seeds:** digipay (client_id pre-filled `damet5525-client-id`), snapppay, tara, torobpay — all `enabled=false`, percent 0. Columns: `gkey(unique), title, enabled, percent(decimal 5,2), add_vat, sections, min_price, max_price, credentials(JSON), note, sort`.

**`bnpl_orders` migration columns:** `gateway, order_key(unique), purchase_type, section, row_ref, username, base_amount, surcharge, amount, status(default pending), tracking_code, ref_num, pay_type, extra(mediumText JSON), ip, timestamps`. Statuses used: `pending → paid|failed|settled|reverted|refund_needed`.

**`bnpl_charge_links`** (third table, no gateway code read here): token-linked admin-created charge links `token, gateway, amount, target_username, note, status, admin, order_key, paid_user_id, paid_username, ref_num, paid_at`.

### `BaseDriver.php` (abstract)
- Contract outputs: `pay()` → `[ok,url,token,message,extra]`; `verify()` → `[ok,refnum,card,trace,paytype,token,message,extra]`; `afterFulfill()`/`cancel()` → null or `[ok,extra]`; `testConnection()` → `[ok,message]`.
- **Amount units: Toman in, ×10 Rial inside drivers** (`rial()`).
- Credentials JSON from `row->credentials`; helpers `cfg()`, `base()`, `http()` (30s timeout, 10s connect, optional proxy), `mobile09()` (normalize to 09xxxxxxxxx), `mobile98()` (+98 for SnappPay), `cachedToken()`/`forgetToken()` (per-gateway Cache key `bnpl_tok_<gkey>`), `respLog()` (safe 2000-char HTTP body for `extra`).
- Defaults: `afterFulfill` no-op, `cancel` → `['ok'=>false,'extra'=>'cancel not supported']`.

### `DigipayDriver.php`
- OAuth token (Basic client_id:client_secret, multipart username/password, grant_type=password, ~1h, cached 3000s) at `{base}/digipay/api/oauth/token`.
- Headers `Agent: WEB`, `Digipay-Version: 2022-02-02`.
- **pay:** `POST /tickets/business?type=11` (integrated UPG) with amount(rial), cellNumber(09), providerId=order_key, callbackUrl, basketDetailsDto. 401-triggered token refresh.
- **verify:** checks callback `result=SUCCESS`; `trackingCode`+`type`; callback `providerId` must equal order_key; verify endpoint `POST /purchases/verify/{trackingCode}?type=` w/ 404 fallback to new variant; server/network 5xx → `transient` (stays pending); binds response `providerId` to order and **amount must equal order.amount×10** (mismatch rejects).
- **afterFulfill:** only types `5`/`13` (credit/installment) need `POST /purchases/deliver`; else no-op.
- **cancel:** `POST /reverse?type=` within ~25 min window.
- `testConnection()` validates client_id/secret/username/password.

### `SnappPayDriver.php`
- OAuth Basic + form `grant_type=password&scope=online-merchant` at `{base}/api/online/v1/oauth/token`.
- **`base_url` required** (staging default intentionally blocked for production pay).
- **pay:** eligibility probe `GET /api/online/offer/v1/eligible?amount=` (stop if explicit false); then `POST /api/online/payment/v1/token` — `paymentMethodTypeDto=INSTALLMENT`, returnURL, transactionId=order_key, **mobile +98 format**, cartList with category from config. → paymentPageUrl + paymentToken.
- **verify:** state `FAILED` → best-effort `revert` + decline; else `POST /verify`; 5xx/timeout → `transient`. `paytype='INSTALLMENT'`.
- **afterFulfill:** `POST /settle` (**must happen before end of day** or SnappPay auto-reverses).
- **cancel:** `POST /revert`.
- Note: server IP must be whitelisted by SnappPay; returnURL must match contract domain.

### `TorobPayDriver.php` (extends SnappPayDriver)
- Same API shape with deltas: OAuth **multipart (no scope)**; `paymentMethodTypeDto=ONLINE_CREDIT`; snake_case basket fields (`tax_amount, is_tax_included, comission_type`); redirect via `paymentPageUrl + ?payment_token=`; **mobile 09 (not +98)**; default base `https://cpg.torobpay.com`, category default `digital-goods`.
- verify: `state=FAILED` → best-effort revert; else `POST /api/online/payment/v1/verify`. afterFulfill → `/settle`; cancel → `/revert`.

### `TaraDriver.php`
- Auth: `POST {base}/api/v2/authenticate {username,password}` → accessToken (cached 600s; expiry undocumented).
- **service_id required** (fail-fast so sample codes never submit).
- **pay:** `POST /api/getToken` (Bearer, 401-retry): amount(rial), mobile 09, orderId, callBackUrl, ip, vat=0, additionalData=name, `serviceAmountList[{serviceId,amount}]`, mandatory `taraInvoiceItemList[{name,code:1,count:1,unit:5,fee:rial,group:'26',groupTitle:'سایر',data:section}]`. Redirect: `{base}/api/ipgPurchase?token=...&username=...`.
- **verify:** callback `result=0`; else `POST /api/purchaseVerify {token,ip}`; on error/timeout falls back to `POST /api/purchaseInquiry` (uses `trackPurchaseList.result=0` + `rrn`); `refnum`=rrn, `paytype='CREDIT'`.
- **No documented IPG refund endpoint** — cancel stays `refund_needed` for manual handling.

---

## 3. All other models (legacy `App\Models`)

### Commerce / payments (legacy)
- **`buy.php`** — Table `buys` (fillable: `row_sell, idrow, username_buyer, name, price, pricepay, numberical, status, user, RefNum, datatime, payment, kindof`; ints `row_sell, idrow, price, pricepay`). Relation `clash()` → `belongsTo(clash, 'row_sell')` (legacy: buys.row_sell → clashes.id).
- **`clash.php`** — the main **listing** model (table `clashes`): full fillable set (`username, name, nameen, lvl, imgmap, numberical, price, price_en, pricereg, rowmember, ss, attr, status, user, account, keyconvart, video, seen, seenacc, comment, comment_en, RefNum, moarefisode, datatime, presoff, payment`). Casts ints: price, price_en, pricereg, seen, seenacc, presoff.
  - **Business rules:** `user()` is `belongsTo(User, 'numberical', 'username')` (owner matched by phone). `scopeActive` = `ss='no'` (**ss 'no'=active, 'yes'=sold**). `scopePinned` = `attr='pin'`. `scopeVip` = `price >= config('listing.vip_gate', 20000000)`. `scopeOrdered($sortBy,$dir)` allows `price|lvl` keys, ASC/DESC, defaults from `config('listing.sorts.default')` (id DESC).
- **`regprice.php`** — bare `$guarded=[]`; the customrequest contract comment references regprices status cycle `witaaed→found→credited|refunded|forfeit`.
- **`payer.php`, `pyerment.php`, `payeerpay.php`, `gateway_transaction.php`, `gateway_transactions_log.php`, `receipt.php`** — legacy payment/ledger stubs. `receipt.php` fillable: `key1, datetimefa, price(int), ss, username, admin` (schema from legacy AdminPanel usage).
- **Referral:** `moaref.php` (fillable `username, moaref, codemoaref, ss, clickall, ip, datetime, datetimefa, rowsell, pricesell, rowbuy, pricebuy, rowuc, priceuc`; ints prices/counts) + `moareflog.php` stub.
- **`information_setting.php`** — see above.

### Legacy users & CMS
- **`User.php`** — fillable `username, password, status, coins, coins_spent`; hidden password/remember_token; `hasMany(UserCode)`. (`App\Models\User` is on default connection.)
- **`cms.php`** — fillable `username, password, key1, key2, key3`.
- **`adminlog.php`** — fillable `ip, user, username, rowprocess, rowagahi, cpuprocess, cputext, datetime, key1, key2, key3`.

### Games/codes (hamsterkey)
- **`hamsterkey/game.php`** → `games` (name, game_id, status, image, promoId, appToken, clientOrigin, eventOrigin, price[int]).
- **`hamsterkey/code.php`** → `codes` (game_id, game, code, status, datetime, idlogin) — Hamster Kombat key code model.
- **`hamsterkey/UserCode.php`** → `user_codes` (user_id, game_id, game, code); `belongsTo(User)`.
- **`hamsterkey/log.php`**, **`login_tmp.php`**, **`proxylist.php`** — small fillable sets (`datetime,text` / `datetime,clientToken,game,status` / `url,username,password`).
- **`uc.php`** — fillable `ss, charge, new, noecharge, archive`.

### Telegram bot (legacy, default connection)
- **`BotUser.php`** — **table `users`**, string PK `id`, non-incrementing; fillable incl. `username, first_name, last_name, name, mobile, date_created, score, subgroups, team_leader_id, reg_status, last_query, last_request, status`; relations `hasMany(BotSubgroup,'user_id')`, `hasMany(BotSubgroup,'sub_id')` (referrals), `hasMany(BotOffer,'user_id')`.
- **`BotOffer.php`** — table `offer`, PK `o_id`; fillable `value, type, status, user_id, date_used, date_created`; `getAvailableByType($type)` (`status=0`).
- **`BotSubgroup.php`** — table `subgroups`; `user_id`/`sub_id`;
- **`Groups.php`**, **`acc_send_tg.php`**, **`numbersmahds.php`**, **`telgroup.php`** — stubs. `acc_send_tg` / `numbersmahds` relate to account delivery via Telegram.

### Site / misc stubs (`$guarded=[]` or small)
- **`course.php`, `courses_buy.php`, `tornument.php`, `tornument2.php`, `tournomentinstagramis.php`, `tourmanga.php`, `ipblock.php` (real: fillable `ip, timestamp, description, phonenumber, datatime, ss`, cast timestamp int), `maneg.php`, `robating.php`, `amar.php`, `mahdi.php`, `pythonlog.php`, `cachelog.php`, `testi.php`, `ry_acc.php`.**

### World Cup sweepstakes (legacy)
- **`WcMatch.php`** — table `wc_match`; fillable `home_team_id, away_team_id, match_datetime, venue, stage, home_score, away_score, result_set`. Stages enum map (`group…final`), `isLocked()` (time ≥ match_datetime), Jalali date helpers, `isKnockout()`.
- **`WcTeam.php`**, **`WcPrediction.php`** (scoring: 10 exact / 7 correct-draw-or-goal-diff / 5 winner / 2 wrong), **`WcUserProfile.php`** (champion pick, points, is_bot).

---

## 4. Clean models (`App\Models\P3`) — remaining

- **`User.php`** (clean) — big fillable incl. `username, password, name, family, email, wallet_balance, barcode, gift_status, user_type, referral_code, referral_sell/buy/uc_count, national_code, card_number, iban, birth_date, social_token…, sms_attempts, status(UserStatus), discount_percent, heart, hidden, auth_comment, num_auth, bank_name, deposit_number, card_status, status_card, status_item, ip, datatime, coins, coins_spent`. Relations: listings, purchases, comments, referrals. Statics: `findByUsername`, `findBySocialId`, `topSellers` (by referral_sell_count), `members` (user_type='member').
- **`Listing.php`** — clean listing; fillable incl. `auth_token, name, name_en, level, map_image, serial_number, price, price_en, register_price, discount_preset, member_count, status(ListingStatus), account, video_url, seen_count, comment_text, comment_en, referral_code, is_pin, is_english, payment_type, telegram_counter, telegram_message_id, telegram_message_en_id, telegram_message_vip_id, seenvideo, noelogin, noelogin2, link3pubg2, link4pubg`. Relations: user, purchases, comments, regPrices. Statics: `latestActive`, `pinned`, `pinPrecedence`, `forGame(Game)`, `english`, `byUser`, `byReferralCode`, `popular` (by seen_count), `findPublic`.
- **`Purchase.php`** — fillable `listing_id, user_id, status(PurchaseStatus), ip, serial_number, card_number, reference_number, price, wallet_amount, wallet_reference, discount_code, type, payment_channel, seller_key, account, details(array), charged_amount, referral_code, name, debug_array, debug_response`. Scopes pending/paid/refunded/failed.
- **`UcOrder.php`** — fillable `user_id, account_id, account_name, uc_description, amount_paid, amount_total, card_number, tracking_code, reference_number, charge_status, is_new, charge_type, ip, jalali_date, status, referral_code`. Statics incl. `recentForUser($userId, 86400s window)` (daily-limit), `byReferenceNumber`, `byTrackingCode`.
- **`Course.php`** + **`CoursePurchase.php`** — published courses; `CoursePurchaseStatus` Active/Refunded; `purchased_at`.
- **`GatewayTransaction.php`** + **`GatewayTransactionLog.php`** — payment gateway tx log (gateway, merchant, amount, currency, status PaymentStatus, payload array, reference_number) + request/response audit log (request_method, url, request, response, referer, ip).
- **`SBPayment.php`, `Receipt.php`** — see section 1. `Receipt` clean: user_id, tracking_code, status, amount, reference_number, card_number, bank, ip, note, admin.
- **`PgwPayment.php`, `PgwSettlement.php`, `PgwPartner.php`** — PGW API sub-system: partner (name, api_key, **commission** int, status 0=active), payment (partner_id, amount, currency, status int 0=pending, reference_number, payload), settlement (payment_id, amount, status int, reference_number, settled_at). Payment-status codes are raw ints (0=pending).
- **`WalletTransaction.php`** — user_id, amount(int), type, reference_id/type (polymorphic), balance_after, reference_number, note, ip, is_repeat; `deposits` (type='deposit'), `withdrawals` (amount<0), `latestBalance()` (last balance_after).
- **`Referral.php` + `ReferralLog.php`** — referral code ledger (user_id, code, username, sell/buy/uc_count, click_count, status ReferralStatus, price_sell/price_buy/price_uc, ip) + activity log (type, target, buyer, reference, jalali_date).
- **`DiscountCode.php`** — business rules: `valid()`/`isUsable()` require **status 0, not expired, uses < max_uses**.
- **`Comment.php`** (clean) — real listing comment/contact model: `listing_id, user_id, body, status(int), parent_id, ip, datatime, name, numberical, email_acc, subject`; threaded `parent()`/`replies()`; `public` = status 0.
- **`RegPrice.php`** — buy-offer pricing on listing: listing_id, user_id, price, comment, status, hidden; `visible()` = hidden=false.
- **`IpBlock.php`**, **`N- RT ...`** — IP ban (ip, cidr, status, description).
- **CMS content:** ContentStatus-enum models — **`Nav`/`EnNav`/`EnZirNav`** (nested menus, parent/children), **`Page`/`EnPage`**, **`Slider`/`EnSlider`**, **`Tag`/`EnTag`**, **`CmsAdmin.php`** (name, username, password hidden, role AdminRole, last_login_at, key1-3; `markLoggedIn()`).
- **Bot (clean):** `BotUser` (chat_id, user_id, username, first/last_name, status BotUserStatus, joined_at), `BotMessage` (chat_id, user_id, direction in/out, body, status, error, sent_at), `BotGroupChat`, `BotSubgroup` (categories, parent/children, status int), `BotOffer` (category_id, game, price, price_en, name, status BotOfferStatus, posted_at; `getAvailableByType` by game+Active), `BotDmState` (user_id, chat_id, state, context array), `BotSetting` (setting_key/value/section; `setValue` upsert).
- **Tournaments (clean):** `Tournament` (name, tracking_code, reference, reward, status TournamentStatus Reg/Live/Finished/Cancelled, starts_at, ends_at, media array), `TournamentMatch` (tournament_id, round_number, title, status, details array), `TournamentParticipant` (instagram_handle, phone, verification_code, score, status Pending/Success/Claimed, verified_at).
- **`Visitor.php`** (morphTo visitable; full request/tracking fields) + **`VisitorMetric.php`** (`visit_count`, `user_visit_count`; `current()` firstOrCreate, `incrementVisit(bool)`, `counts()`).
- **`AdminLog.php`** (clean) — user_id, ip, rowprocess, cpuprocess, note.

---

## Enums (business constants) — key values
- `PaymentStatus`: Pending 0 / Verified 1 / Failed 2 / Refunded 3 / Expired 4.
- `PurchaseStatus`: Pending 0 / Paid 1 / Refunded 2 / Failed 3.
- `ListingStatus`: Active 0 / Sold 1 / Pending 2 / Banned 3.
- `UcProductStatus`: Active 0 / Disabled 1.
- `UserStatus`: Active 0 / Banned 1 / Pending 2.
- `PaymentMethod` (string): `saman, wallet, payeer, gateway`.
- `Game` (Pure) encodes per-storefront-page rules: slug, `account($namesite)` map, `bgn()` (callof/othergames/warzone), **VIP slice caps** (`vipTake()`: 33 for buy/clan, 36 elsewhere; `acrTake()`: 36), title resolution incl. the callof hardcoded-title quirk.

**Key pricing/payment rules captured:** custom-request deposit 500,000 Toman with 7-day deadline & forfeit semantics; BNPL percent-on-base (+optional VAT) surcharge in Toman, Rial×10 at gateway, strict session-bound anti-fraud matching (type/amount/row_ref), settle-vs-revert flows per gateway, Digipay deliver required for credit types 5/13, SnappPay same-day settle, WalletTransaction balance-after ledger, DiscountCode use limits/expiry, commission field on PgwPartner, VIP gate 20,000,000 Toman on listings.

Note: no Eloquent models exist for the BNPL tables (`bnpl_gateways`, `bnpl_orders`, `bnpl_charge_links`) — they are accessed via `DB::table()` in `BnplGateway`.
