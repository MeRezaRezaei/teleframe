# Subagent report `ses_f602efd73ffeXRsOBMHnl8sQM1`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Business: bot + telegram + promo (@general subagent)
- started: 2026-09-14T12:07:50Z
- messages: 6
- tokens in/out/reasoning: 115660/6972/0

---

# Business-Domain Report: pubg-sell.ir Telegram Bot & Commercial Systems

## 1. Telegram bot purpose

The bot is the **customer-acquisition and retention funnel** for a Persian marketplace (pubg-sell.ir) that buys and sells PUBG Mobile accounts (also Call of Duty Mobile, Clan and Warzone accounts). It is built on a viral referral program, not on direct selling in the chat.

**Its jobs in the business:**
- **Acquire users** via a referral-invite lottery: users must invite a minimum number of friends ("referrals") to unlock the payouts.
- **Drive prize-pool participation**: the headline offer is a **monthly cash lottery of 100,000,000 Toman** ("100 میلیون تومن"), run on the 1st day of each Persian month. Registration in the lottery is the *reward* the bot gated behind invites.
- **Educate / convert** users with static guides (how to buy, how to sell, how deals work, how to trust) — pushing them to the main channel `@pubg_sell` and support `@CRBH2018`.
- **Reward engagement** with a score → discount-code mechanic (scores are referral points convertible into discount vouchers used on the website).
- **Admin operations**: an admin panel inside Telegram for lottery draws, user stats, ad broadcast, user lookup/block, and discount-code creation.

**User journey:** `/start` → channel-join required → invite link chain (referral is attached) → invite more friends until threshold → register (name + phone) → becomes "lottery-eligible" → monthly draw → winners announced by the bot/admin → scores accumulated via invites are spent on discount codes.

The bot is a **lead-generation front-end for the website marketplace**; actual account listing, payment, and delivery happen on the site and its Telegram channel.

## 2. User registration flow

1. **Join the channel first.** `/start` (or the `joinChannel` button) requires membership in the required Telegram channel; the bot confirms membership and only then proceeds.
2. **Referral capture (invite chain).** Two paths write the referral:
   - `/start <inviterId>` (deep link) — the inviter's ID is read from the start parameter.
   - `joinChannel` callback — the inviter ID stored earlier in the user's `last_request` is applied.
   - Guard rails: inviter must exist, can't be yourself, invitee must not already have a team leader.
3. **Threshold gate.** Before asking for identity, the bot shows the money offer. If the user's **score < 10** (`lottery_min_referrals`), they see the "100 million Toman — invite 10 people" pitch plus a personal banner button, and registration is NOT offered yet.
4. **Identity collection** (only after ≥10 valid referrals):
   - **Full Persian name** (`name`) via text.
   - **Mobile number** via Telegram's native "Share contact" button (`request_contact`).
   - Setting `mobile` flips `reg_status = 1` → user is now enrolled in the lottery and gets the main menu.

**Data collected per user:** Telegram numeric ID (primary key), first/last name and username, full Persian name, mobile, `team_leader_id` (who invited them), `subgroups` (count of people they invited), `score`, `reg_status` (enrolled or not), `date_created`, `last_query`/`last_request` (conversation state), `status` (active / blocked=-1).

**What "subgroups" actually means here:** in the bot domain it is **not** a team category (VIP/warzone/etc. — those are website *listing* types). A `BotSubgroup` row records one referred user: `user_id` = the inviter (leader), `sub_id` = the invitee. "سرگروه" (team leader) = the member who recruited you. So **subgroup = a successfully invited subordinate**, and VIP/warzone categories only appear as account *types* on the selling site (per APP-OVERVIEW §4).

**Referral system mechanics:** on a valid invite, the inviter gets `subgroups +1` **and** `score +1` (each valid invite = 1 point), and the invitee's `team_leader_id` is set to the inviter. The inviter is notified in real time ("a new user joined via your link — you've invited N").

## 3. KYC / identity verification

Within the **bot**, identity verification is light: name + real phone + a membership + referral check. There is no card or photo upload in the bot flow itself.

On the **marketplace/admin side** (APP-OVERVIEW §4, Auth & Users), KYC means financial identity confirmation for wallet operations:
- **Card-to-card receipt verification**: when a buyer deposits money into the wallet by card transfer, the admin staff verify the uploaded receipt and approve crediting the wallet (`Admin/ReceiptController` → `AdminFinancialService::creditUser`).
- **Card info lookup / IBAN conversion, national-code matching, bank name, deposit number** (`Admin/UserVerificationController` fields `statusitem/statuscard/bankname/depositNumber`).

**Escalation flow:** everything is **admin-reviewed**; there is no automated approval. A deposit is `deposit_pending` until an admin confirms the receipt, then `deposit` (wallet ledger `WalletTransaction`). Receipts, national-code match and card validation are the standard gates before real money is credited for trading.

## 4. Scoring & lottery

**Scores = referral/activity points.** `score` increments by 1 per valid invite, alongside `subgroups`. Scores are destroyed when spent on discount codes (see §6) and **reset to 0 when a user wins the lottery** (referrals are kept). In lottery messaging, the score is described as **"تعداد ردیف شانس" — number of chance rows**, i.e. more invites = more entries in the draw.

**Lottery draw (`drawWinner`):**
- Triggered by an admin via `/lottery` (or the 🎰 قرعه کشی admin button). The command is admin-gated.
- **Eligibility:** `reg_status = 1` (fully registered) **and** ≥10 subgroups (referral count).
- Selection: random user among eligible.
- **Validity checks before announcing:**
  1. Still a member of the required Telegram channel (not "left") — checked via Telegram API.
  2. Has not blocked the bot (a typing action must succeed).
- If either fails, the "winner" is **voided and their account is wiped**: referrals deleted, score & subgroups zeroed, name/mobile cleared, `reg_status` reset, and all downstream users' `team_leader_id` reset to 0 — then admin is told why.
- If valid, the **winner's details are shown to the admin** (name, phone, team leader, referral count, chance rows, join date) — no automated public announcement in the code; the check marks, and the admin relays the result. The score is reset to 0.

**Frequency:** monthly, "1st of the Persian month" (stated in the registration/banner copy). Admin panel also exposes user statistics and per-user referral counts.

## 5. Ads & broadcast

Two distinct things share "ads" in this codebase:

**A. Admin → user broadcast (Telegram bot).** Admins (whitelist in `admin_list`) open 📬 ارسال تبلیغات and push one of: text, photo, video, audio, document, voice, or a **forwarded message**. The send loops over **all non-blocked users** (`status != -1`), throttles to 1 message / 0.1 s to avoid Telegram rate limits, tolerates failures silently, and returns the count of successful deliveries. This is a fan-out to every member; blocked users and hard failures are skipped.

**B. Website ad moderation (the AI pipeline).** New *imported* advertising rows (`clashes`, seller listings) go through **AdGuard** before they are allowed live — this is the content-moderation guard on the website's classified feed, not the bot broadcast. See §10 for the full flow.

## 6. Offers system

Offers are **discount codes** (`BotOffer`: `value` + `type` + `status`), where `type` is a score-band denomination (10, 20, … 100).

- **Creation:** admins create codes in batches (`🎁 ایجاد کد تخفیف` in the admin panel; `createOffer`); unused codes have `status = 0`.
- **Claiming — the "buy" flow:** a user's `score` determines their tier:
  - 10–19 pts → type 10, costs 10 pts; 20–29 → type 20 @ 20; … 100+ → type 100 @ 100.
  - With <10 pts the user gets "not ready" messaging.
- **Mechanic:** `claimOffer` marks the code **used** (assigns `user_id`, `date_used`, `status = 1`) and **decrements the user's score** by the tier cost. The user is shown the voucher code and remaining balance. If no free code exists, they're told to contact support.
- **"Sell" is not selling:** `/sell` just shows a static guide (how to list an account, use an official mediator, keep credentials until delivery). Actual listing happens on the website. Admin can view stats on total/available/used codes per type.

So the loop is: **invite → earn score → convert score into discount codes → discount codes reduce prices paid on the website.**

## 7. Promo / Hamster Key system

The **hamster key** feature (`hamsterkey.shop / hihamster.*`, dormant per APP-OVERVIEW §4) is a separate promotional-code harvesting store. It automates the generation of free in-game promo codes from external game promo APIs:

- **Pipeline (PromoService):**
  1. `loginForCode` — for each active game, create up to N (default 50) anonymous login sessions (`/promo/login-client`) producing `clientToken`s, capped at 300 live sessions and 3,000 records per game/code.
  2. `checkCode` — for each active login, poll the external `/promo/register-event` endpoint (with a fresh UUIDv4 `eventId`); if the API reports `hasCode`, generate the code.
  3. `createPromoCode` — call `/promo/create-code` and store every returned code (deduped, unique) with game + login reference.
  4. `checkNotGetsCode` — backfill pass: re-generate codes for older `used` logins that never produced one.
  5. `expireOldLogins` — sessions older than 10 minutes are expired so the pool is always fresh.
- **Access control on the site:** users earn **coins** (admin increments +10 via `/increment/coins/hamster`), then `get_code` validates the user has enough coins, hands them up to `quantity` active codes, marks them `used`, logs them in `UserCode`, and deducts coins (`coins_spent` tracks spend). Duplicate live codes are deactivated by a maintenance job.
- **Proxy support:** requests run through a proxy pool (`ProxyPool`, Webshare refresh) — cheap/free-tier proxying is optional (`iswithproxy`). Requests use the official-looking app tokens and client-origin device IDs configured per game.

The games themselves are **row-driven** (`games` table: `name`, `appToken`, `clientOrigin`, `promoId`, `eventOrigin`, `status`) — the generic Hamster-family promo protocol; active games get codes harvested automatically and are shown to visitors with live code-count badges.

## 8. SMS

Within the bot scope, **SMS is effectively dead code** (`app/old_Jobs/SendSmsJob`) — the entire body of the job is commented out. Its documented intention:
- Send a message to a user containing a **code** (`sendcode($user->name, $username, 83184, 'Name')` — template/code 83184) — i.e. one-time user-facing SMS.
- Track delivery state on the user: `smsblackfri03 = 1`, `sms_sent_at`, `sms_status`, `sms_attempts`, `sms_status = failed` on exception.

On the wider platform (APP-OVERVIEW §4 Push/Promo), bulk SMS exists server-side: `cpuController` obfuscated routes `smsalluser` / `smsvideo`, `SmsBulkController`, plus an external number-ingestion controller (`getnumbertogatherController` → `numbersmahds`) that feeds scraped numbers into the campaign pool. So SMS = bulk campaign infrastructure on the website side; the bot's per-user SMS job is disabled.

## 9. Notifications

**To admins:**
- **Support contact forwarding** — any message/photo/video/document/voice the user sends via the "انتقادات پیشنهادات / ارتباط با ادمین" menu is fanned out to **every admin ID** in `admin_list`, prefixed with the sender's numeric ID; the user gets a "received" confirmation. Admin→user replies are also routed through the same handler.
- **Purchase/order notifications** (site side, APP-OVERVIEW): when an order is fulfilled (`OrderService::fulfillOrder` flips the listing to Sold), admins are notified via Telegram; `NotificationController::sendPMSell` is a 9-branch dispatcher covering Telegram, SMS templates, wallet credit, etc.
- **Lottery results & user lookups** are delivered straight to the admin chat.

**To channels / the marketplace feed (TelegramNotifyService):**
- Listing posts are published (or edited in place for updates) to one of several **sales channels** (`channelFor` maps an `ss` state to a channel handle — e.g. the test channel and live sale channels).
- Every sent bot message is **logged to `robating`** (message ID ↔ account ID ↔ Jalali timestamp ↔ text) so posts can be edited/deleted later and audited.

## 10. AdGuard content moderation (AI review pipeline)

`AdGuard` is the auto-approval brain for **website classified ads** (`clashes` rows). The review runs **cheapest-to-expensive** and its governing rule is: **any error → `hold`, never auto-approve or auto-reject on failure.**

1. **Image presence gate.** If the ad has no image files on disk → `hold` (`no_image`).
2. **Hard rule: contact-info regex** (`AdContactScan`). Persian/Arabic digits are normalized to Latin, invisible separators stripped, digits collapsed so spaced/obfuscated phones are caught. A **hard hit** (Iranian mobile `09…`/`+98…`, `t.me/…`, `wa.me`, `tg://`, `telegram.org`) → **immediate `reject`** with the offending sample. **Soft signals** (`@handle`, words like "تلگرام/اینستا/پیوی/direct") don't reject — they're passed to the model as context.
3. **Image-hash dedup.** Image fingerprints (64-bit aHash/dHash per `AdImageHash`) find similar older ads; candidates are grouped by `same_seller` vs. another seller.
4. **Model judgement (Claude Sonnet).** Text (fields `name/comment/skinvizhes/rank/commentclan/regioncallof`, ≤4000 chars) + up to **4 images** are sent with a strict system prompt. The response must echo a random **single-use `ack` key** — if the acknowledgment is missing, the output is discarded (the prompt didn't fully reach the model) → second attempt → still bad → `hold`.
5. **Verdict decisions (`decide`):**
   - **`reject` "stolen"** — model flags `duplicate_of` AND strong hash match AND non-visual corroboration (`AdDedupe::corroborates`). A 64-bit hash on game screenshots is provably ambiguous (two unrelated PUBG screenshots had identical hashes), so a cross-seller "theft" rejection **requires non-visible corroboration** (same UID/name/level/items) — hash alone is never enough.
   - **Violation flags** (`spam / adult / political / contact_info / irrelevant`): if **any** survive, verdict is `reject` when model confidence is **high**, otherwise `hold` for admin review. Rejection reasons are written to be readable by the seller.
   - **DUP_MASKABLE**: `spam` and `irrelevant` are the flags a "duplicate" claim can dress up in. If the model's *own stated reason* for flagging `spam`/`irrelevant` is that the ad is a duplicate (`DUP_CLAIM_RE` matches "تکرار/کپی/سرقت/duplicate/stolen…"), those flags are **stripped** and cannot be the basis of rejection — because that would bypass the strict cross-seller duplicate standard. Other flags (`adult`, `political`, `contact_info`) are never masked and stay valid.
   - **Approve with housekeeping.** Clean ads are approved (`ss='no'`); same-seller duplicates that can be safely superseded are queued for **deletion** (`dup_delete`, prior state stored so the delete is undoable). Weak-similarity matches only attach advisory flags (`stolen_suspect`, `dup_suspect`, `dup_claim_masked`) and the ad is still approved.
   - **`hold` keeps it in the queue.** Held ads are re-polled by `AdApply::pending` only after 180 min, at most 3 tries, and only once image upload has settled (≥60 s old) — so a hold doesn't burn AI quota. A live ad that was edited after approval gets re-scanned by `pendingLive` (≤3 tries/day, 14-day window). `approve` = `ss='no'`, `reject` = `ss='del'`; email/phone/card text is pre-scrubbed by `Scrubber` before anything is stored or shown to the model.

**Bottom line for the business:** AdGuard keeps the marketplace feed clean (no contact-info leakage off-platform, no spam/pornography/political content, no reposted stolen listings) while avoiding the false-positive trap of matching identical game screenshots — contentious cases always land in an admin's hands, never silently deleted.
