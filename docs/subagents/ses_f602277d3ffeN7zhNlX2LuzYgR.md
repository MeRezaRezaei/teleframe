# Subagent report `ses_f602277d3ffeN7zhNlX2LuzYgR`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f602f5c56ffe3zAYMEOR0EOvXz`
- title: Explore remaining business files (@explore subagent)
- started: 2026-09-14T12:21:30Z
- messages: 5
- tokens in/out/reasoning: 44856/4721/0

---

Here is the exhaustive report of all raw content found for each of the seven items requested.

---

## 1. `app/Services/Ai/AdImageHash.php` -- Image Hashing/Dedup Logic

**Full path:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Ai/AdImageHash.php` (272 lines)

### Constants
- `TABLE = 'nx_ai_ad_imghash'`
- `MAP_DIR = '/ott/uploads/map/'` (overridable via `config('ai.ads_img_map_dir')`)
- **`MAX_IMAGES = 10`** -- scans up to 10 image slots per ad
- `MAX_BYTES = 20971520` (20 MB) -- refuses to open files larger than this

### Database Table (`nx_ai_ad_imghash`)
Columns: `clash_id` (unsigned int), `idx` (unsigned tinyint), `ahash` (char 16, nullable), `dhash` (char 16, nullable), `created_at` (datetime, nullable). Primary key: `(clash_id, idx)`. Secondary index on `dhash`.

### Hashing Algorithms
- **aHash (Average Hash):** Resizes image to 8x8 grayscale, computes average of 64 pixel values, each pixel becomes 1 if >= avg, 0 otherwise. Produces a 64-bit hex string (16 hex chars).
- **dHash (Difference Hash):** Resizes image to 9x8 grayscale, compares each pixel to its horizontal neighbor (left > right = 1, else 0). Produces 64 bits = 16 hex chars.

### Key Methods
- `hashFile($path)` -- Returns `['ahash' => ..., 'dhash' => ...]` or null. Skips files < 100 bytes or > 20 MB. Uses Intervention Image.
- `forAd($clashId, $imgmap, $recompute)` -- Returns cached hashes from DB; if missing or `$recompute=true`, computes and stores them.
- `distance($h1, $h2)` -- Hamming distance between two 16-char hex hashes. Returns 64 (max) for invalid inputs.
- `minDistance($setA, $setB)` -- Finds the closest pair across two sets of hashes, checking both ahash and dhash.
- `forget($clashId)` -- Deletes all hashes for an ad (when images change).
- `files($imgmap)` -- Iterates slots 0-9, returns `[idx => path]` for existing files. Path format: `{mapDir}/{imgmap}{suffix}.jpg` (suffix is empty for idx=0, otherwise the index number).
- `ensureTable()` -- Creates table if missing, caches success for 24 hours.

### Design Rationale (from docblock)
Hashes are computed on the **original** 1600px image, not the thumbnail (450px), because the watermark occupies a larger portion of the thumbnail and would cause false-positive similarity between completely different images.

---

## 2. `app/Services/Ai/AdGuard.php` -- AI Ad Review System

**Full path:** `/home/me/Documents/projects/pubg-sell.ir/app/Services/Ai/AdGuard.php` (472 lines)

(`app/Services/AdGuard.php` does NOT exist -- only the Ai namespace version.)

### Violation Types
```php
const VIOLATIONS = ['spam', 'adult', 'political', 'contact_info', 'irrelevant'];
```

### Processing Order (cheapest to most expensive)
1. **No-image guard** -- If no image files found on server, returns `hold` immediately.
2. **Contact info regex scan** (`AdContactScan::scan`) -- If hard matches found (phone numbers, Telegram/WhatsApp IDs), returns `reject` with `contact_info` flag. High confidence, zero cost.
3. **Image hash dedup** (`AdImageHash::forAd` + `AdDedupe::candidates`) -- Computes/retrieves hashes, finds candidate duplicate ads.
4. **Model call** (Claude Sonnet via `ClaudeSubscription::askWithImages`) -- Sends up to 4 images + text to the model. Includes a one-time ack key the model must echo back. If the model does not return valid JSON or the ack key, a retry is attempted. Two failures = `hold`.

### Model Output Structure
```json
{
  "ack": "<key>",
  "spam": false, "adult": false, "political": false,
  "contact_info": false, "contact_where": "none",
  "irrelevant": false,
  "duplicate_of": [],
  "confidence": "high",
  "reasons": ["reason in Farsi"],
  "summary": "one sentence in Farsi"
}
```

### Duplicate Classification (`classifyDuplicates`)
Candidates are categorized into four buckets:
- **`same`** -- Same seller, strong match or model-confirmed, AND corroborated by non-image evidence (`AdDedupe::corroborates`). These are auto-deleted (safe replacement).
- **`same_weak`** -- Same seller, match without corroboration. Not deleted.
- **`stolen`** -- Different seller, model says duplicate, strong match, AND corroborated. Results in `reject`.
- **`weak`** -- Different seller, model or strong match but no corroboration. Only flagged, does not block approval.

### `stripDupOnlyViolations` -- Anti-bypass Guard
Prevents the model from using `spam` or `irrelevant` flags to hide duplicate-detection claims. If the model's reasons contain Persian/English duplicate-related keywords (regex `DUP_CLAIM_RE`), only those flags that are maskable (`spam`, `irrelevant`) are stripped from the violation list, forcing the claim through the proper dedup pipeline.

### Decision Tree (`decide`)
1. **Stolen duplicates** found -> `reject` (high confidence)
2. **Remaining violations** (after stripping dup-only masks) -> `reject` if high confidence, else `hold`
3. **No violations** -> `approve`, with safe self-dup deletions and weak-dup flags logged

### Safety Rule
No error path leads to `approve` or `reject`. Errors, timeouts, quota exhaustion, and invalid JSON all produce `hold` (ad stays in queue).

### System Prompt Key Points
- Default assumption: the ad is legitimate (screenshots of game inventories, weapons, skins, stats, ranks are all normal)
- `spam` = advertising other sites/channels, gibberish, not an account listing
- `adult` = real human pornography only; game character skins (bikinis, etc.) are explicitly NOT adult
- `political` = real-world political/religious symbols; in-game flags and server names are NOT political
- `contact_info` = phone/Telegram/WhatsApp/Instagram in text or on images; in-game names, UIDs, clan names are NOT contact info
- `irrelevant` = photos unrelated to the game (selfies, black images); any game screenshot is relevant
- `confidence` must be `high` only when absolutely certain, since high confidence triggers auto-reject

---

## 3. `app/Models/customrequest.php` -- Custom Request Model

**Full path:** `/home/me/Documents/projects/pubg-sell.ir/app/Models/customrequest.php` (66 lines)

### Constants
- **`PRICE = 500000`** (500,000 Toman deposit; the gateway converts to Rial via x10)
- **`DEADLINE_DAYS = 7`** (7 days to find a matching account)

### Statuses (cycle: `witaaed -> found -> credited | refunded | forfeit`)
| Constant | Value | Label |
|---|---|---|
| `SS_WAITING` | `wittaaed` | "Searching" (dar-hale jost-o-ju) |
| `SS_FOUND` | `found` | "Found -- coordinating with customer" |
| `SS_CREDITED` | `credited` | "Purchase completed -- deposit credited to wallet" |
| `SS_REFUNDED` | `refunded` | "Refunded" |
| `SS_FORFEIT` | `forfeit` | "Customer withdrew after finding -- deposit forfeited" |

`SS_OPEN = [SS_WAITING, SS_FOUND]` -- statuses requiring admin action.

### Request Types
| Code | Label |
|---|---|
| `pubg` | PUBG Mobile account |
| `callofduty` | Call of Duty Mobile account |
| `page` | Instagram page |
| `telegram` | Telegram channel/group |
| `other` | Other |

### Business Logic
- User submits request type + detailed description + pays 500K Toman deposit.
- If no matching account is found within 7 days -> full refund.
- If a matching account is found and purchase completes -> deposit goes to user's wallet.
- If customer withdraws after an account is found -> deposit stays with the site (forfeit).

### Helper Methods
- `typeLabel($code)` -- Returns Persian label for a type code.
- `ssLabel($ss)` -- Returns Persian label for a status string.

---

## 4. `app/Http/Controllers/PricingController.php` -- Pricing Request Flow

**Full path:** `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/PricingController.php` (160 lines)

(`app/Services/PricingService.php` does NOT exist.)

### Flow
1. **`index()`** -- Renders `auth.dashboard.price` view.
2. **`requestPricing(Request $reg)`** -- Main pricing request submission:
   - Requires authentication.
   - Comment field: minimum 5 characters, maximum 10,000 characters.
   - **Fee: 2,000 Toman** (`$pricepay = 2000`).
   - **Wallet logic:** If user opts to pay with wallet or their wallet balance is negative:
     - Calculates deduction from wallet. If wallet covers full amount -> pure wallet payment.
     - If wallet covers partial -> pays remainder via gateway, stores partial amount in session.
     - Calls `walletController::cpu()` to process wallet deduction.
   - Computes HMAC signature: `hash_hmac('sha256', ownerKey + price + username + comment, app.key)`.
   - Stores in session: `pgsl_commentdiscriptoinlaihfs`, `pgsl_e575e8ys` (price), `pgsl_jvhesrlh` (username), `pgsl_LinkAPriceWallet` (partial wallet amount), `pgsl_price_owner`, `pgsl_price_sig`, `pgsl_price_started_at`.
   - Payment gateway routing: `bahamta` or `saman` (Saman uses x10 Rial conversion).
   - If paid fully from wallet -> redirects directly to callback.

3. **`callback(Request $reg)`** -- Payment callback:
   - Validates session existence.
   - **HMAC signature verification** using `hash_equals` to prevent tampering.
   - Gateway-specific verification: `bahamtaController::verify()` or `PaymentService::verifySamanPayment()`.
   - If partial wallet payment -> `walletController::kasr()` to finalize.
   - Returns success/failure view.

4. **`computeOwnerKey(Request $reg)`** -- Returns `UID:{id}` for authenticated users, or `GUEST:{hmac}` for guests (based on IP + user agent + session ID).

---

## 5. Scrape-Related Code -- Is There a Game-Account Scraper?

**No game-account scraper exists.** The only scraping infrastructure is the **MahdScrapeService**, which scrapes a **kindergarten directory** (mahdroo.ir), not game accounts.

### All scrape-related files found:

| File | Role |
|---|---|
| `/home/me/Documents/projects/pubg-sell.ir/app/Services/MahdScrapeService.php` (215 lines) | The scraper: fetches pages from `mahdroo.ir/kindergarten`, extracts contact details (phone, tel, address, email, url) using SVG icon `d` attributes as field discriminators |
| `/home/me/Documents/projects/pubg-sell.ir/app/Http/Controllers/getnumbertogatherController.php` (153 lines) | Legacy controller: orchestrates scraping (page 62-2056), SMS sending to scraped numbers, phone dedup, cleanup |
| `/home/me/Documents/projects/pubg-sell.ir/app/Models/numbersmahds.php` (13 lines) | Bare model for the `numbersmahds` table (`$guarded = []`) |
| `/home/me/Documents/projects/pubg-sell.ir/app/Console/Commands/mahdnovin.php` | Artisan command `command:getnumbertogatherController` that triggers the scrape |
| `/home/me/Documents/projects/pubg-sell.ir/tests/Feature/ScrapeParityTest.php` | Parity test ensuring the new service matches legacy behavior |
| `/home/me/Documents/projects/pubg-sell.ir/tests/Fakes/HttpFakeKit.php` | HTTP fakes for mahdroo.ir test fixtures |

### What `MahdScrapeService` Does
- Target: `https://MahdNovin.ir` (a kindergarten/business directory)
- Iterates listing pages, extracts detail links from `<h3>` elements
- Parses detail pages using SVG path `d` attributes to identify phone/tel/address/email/url fields
- Deduplicates by checking `numbersmahds::where(['numberphone' => $value])->first()`
- Stores results in the `numbersmahds` table
- Legacy behavior preserved: starts at page 62, skips row 0 and rows >= 6, leading-0 normalization

### What it is NOT
- It does not scrape PUBG accounts, game data, or any game-related content
- It does not interact with any game API
- It is a lead-generation tool for a side business (kindergarten management software marketing via SMS)

---

## 6. `docs/APP-OVERVIEW.md` -- Full Content

**Full path:** `/home/me/Documents/projects/pubg-sell.ir/docs/APP-OVERVIEW.md` (195 lines)

The complete document was read and returned above. Key sections:

1. **What the product is** -- Multi-tenant Persian marketplace for PUBG Mobile accounts, UC top-up, courses, tournaments. Monetized via wallet, referral program, Telegram bot, admin CMS.
2. **Runtime stack** -- Laravel 8, PHP 8.3.33 runtime, dual-database architecture (legacy `admin_pubg_clone` + clean `pubg_sell_clean`), Docker-only execution, 546-line route file with ~216 registrations.
3. **Layered architecture** -- Request flow, middleware chain, dual model layer (45 P3 clean models + ~40 legacy models).
4. **Domain tour** -- Storefront/Marketplace, Order flow, Payment/Wallet, Auth/KYC, Referral, Content/CMS, Bot/Telegram, Tournament, UC/Courses, Admin/Finance, Push/Promo, Hamster (dormant).
5. **Mermaid diagrams** -- Layering flowchart, request lifecycle, C4-ish context.
6. **Glossary** -- Legacy-to-clean model naming (User, clash->Listing, buy->Purchase, ry_acc->DiscountCode, etc.).

---

## 7. `docs/FLOWS.md` -- Full Content

**Full path:** `/home/me/Documents/projects/pubg-sell.ir/docs/FLOWS.md` (271 lines)

The complete document was read and returned above. Key flows documented:

1. **Buyer Purchase Flow** -- `POST /post/buy/acc` -> `OrderController::paybuy` -> `OrderService::calculatePurchasePrice` (discount + VAT) -> HMAC-signed session -> Saman gateway -> callback `GET /msg/buyback` -> `OrderService::fulfillOrder` (creates P3 Purchase in Paid status, flips listing to Sold). Amount converted price*10 (Toman->Rial). Seller wallet credit is NOT automatic (admin payout step required).

2. **Payment Callback & Gateway Split** -- Clean `PaymentService` writes only P3 tables on `pubg_sell_clean`. Callback endpoints: `/pay/a`, `/msg/buyback`, `/msg/sell`, `/pingpong/backepay`. Duplicate-callback guard via `lockForUpdate`. Bank amount proxy at `shaparak.pubg-sell.ir/proxy.php`.

3. **Referral Flow** -- `GET /mf/{code}` sets `moarefisode` cookie (7 days). Three event types: sell/buy/uc each credit a percentage to the referrer via `moarefController::moareflog`. Self-referral guard deletes cookie. P3 Referral models exist but live writes target legacy tables.

4. **Telegram Bot Webhook** -- `POST /bot/webhook` -> `BotController::webhook` (always 200) -> `BotSupportService::handleUpdate`. State in `users.last_query`/`last_request`. Dispatch by prefix: admin_, buy_, sell_, lottery_, ads_, register_, etc. Runs on legacy `users` table via `BotUser`.

5. **Listing Lifecycle** -- States: Active(0), Sold(1), Pending(2), Banned(3). Pending->Active via first image upload. Active->Sold via fulfilled purchase or admin. Banned exists as enum but has no in-code transition. Delete is hard delete with 1,000 Toman wallet fee (except warzone).
