# Subagent report `ses_f65c3ba73ffef97jRAgoBwKaGo`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Audit docs semantic correctness (@general subagent)
- started: 2026-09-13T10:07:16Z
- messages: 36
- tokens in/out/reasoning: 239455/52733/0

---

Audit complete. All verification data is in. Here's the final report.

## Audit verdict: docs are faithful — high confidence, 2 dangling refs + 1 count error found

### 1. Citation integrity (file:line resolution)

**Legacy citations (worktree @ `72a717e9`):** all BotSupport (615/781/816/1202/1256/1815/1992/2627), ListingService 315/384, OrderService 78, walletController 34/170/219/337/398, PriceBook 503, CourseController 27/34, PricingController 104, UcStale 117, UcStaleCancel 34, AiPoll 24, AdsAiReview 61/194/244, PartnerGwController 283, AiController 222, BaseDriver 71, PaymentService merchant/password L12-13 — **all EXACT**.

**FAILS / imprecise:**
| Ref | Doc | Reality |
|---|---|---|
| `web.php:340-341` (LEGACY §5) | pay routes | 340=`backpaypal`, 341=`pa`; the Saman `/pay/a` route is **342** |
| `docs/analysis/adminController_uc_logic` (LEGACY §3 + §8#3) | 60UC/24h evidence | **file doesn't exist** in legacy or main tree — dangling |
| `UcStaleTest (3 tests)` (LEGACY §8#4) | test count | file has **15** tests |
| `UCController::updateDailyLimit L267` (BUSINESS_LOGIC_FULL M2) | method | L267 is a *call-site*; definition is `UCService::updateDailyLimit` L114 (cited correctly too) |

**Clean-branch citations @ `1f9d0988`** (TEST_GAP_MATRIX + BUSINESS_LOGIC_FULL): verified ~80 method→line pairs across 17 files (ListingService 143/24/177/214/277/328/377/418/444, OrderService 18/81/113, UCService 15/37/72/87/114/137, PaymentService 26/48/56/68/124/153/161/175, walletController 22/33/39/51/61/90, WalletService, AdminFinancialService 14 methods, SettlementService, BotController, BotSupportService 10 methods, LegacyInputService, SmsService, KycGatewayService, WalletControllerTest 5 tests) → **all EXACT** except the one call-site above. TEST_GAP_MATRIX test names (`test_connect_renders_saman_form_and_sets_cookies`, 5 kasr/cpu tests) match clean files; PaymentRouterTest was renamed during refactor (legacy name differs) — not a doc bug.

### 2. Invariant verdicts (§8)
| # | Verdict | Note |
|---|---|---|
| 1 | **PASS** | Reserve-at-buy/deduct-on-kasr confirmed; nuance: AccountPurchaseTest uses walletPrice=0 so wallet path covered by WalletControllerTest instead |
| 2 | **PASS** | Lazy fulfill + FA/EN; clean 377/418/81 exact |
| 3 | **PASS-nuance** | Real rule = **2×60 = 120UC/24h** (86400s, `uctimestamp`/`uc60_guest`); "60 UC/24h" understates — pinned by dangling doc ref |
| 4 | **PASS-semantics / FAIL-count** | Queue-pushed+charged/rejected untouched ✓; "(3 tests)" wrong (15) |
| 5 | **PASS-nuance** | Same-deal party phones *allowed* post-purchase; other numbers/email/card blocked |
| 6 | **PASS** | ImageHash(aHash+dHash 64-bit hex, `nx_ai_ad_imghash`)→Dedupe→Sonnet; all errors→hold |
| 7 | **PASS** | X-PGW-Key + HMAC-SHA256 over sorted raw query ✓ per partner-gateway.md; settleStore:283 ✓ |
| 8 | **PASS** | Saman redirect+cookies+verify; both trees' tests confirm |
| 9 | **PARTIAL** | `PriceBook::price` L503 = **AI price estimate** (LLM), *not rounding*; rounding = `UCService::getUcPrice` int-cast + `validateAndRoundQuantity`. Doc framing loose |
| 10 | **PASS** | entitlements.php (`active_skus_for_device/grant_purchase`→`db()`), stores bazaar/myket/play/verify, zibal.php, rates.php all exist |
| 11 | **PASS** | KYC steps exact; DmIdentity contact-based (`verifyContact`, owner check), DmState multi-step TTL 180min |
| 12 | **PASS** | WcMatch/WcAdminController/world_cup_2026Controller/WcPrediction/WcTeam/WcUserProfile/WcTeamsAndMatchesSeeder all present |

### 3. Graph/artifact claims — all reproducible from `graph.json`/`GRAPH_REPORT.md`/`manifest.json`
- 3813/8148/410/6 hyperedges, commit `e603b3c5` ✓
- God nodes 356/204/167/144/131/128/110/117/102/82 — **exact**
- Inferred flags **db 351, TgBot 159, createinput 15, adminController 12** — exact from graph.json
- 1484 inferred avg 0.85; 83 shown; 1157 nodes ≤1 (exact); hyperedges match §4.2 byte-for-byte
- manifest: 656 non-doc + 7 docs; secrets/nusoap/unzip/jdf/rubika/root-dup-tests excluded ✓

### 4. Contradictions / caveats
1. **655 code + 19 doc files** (LEGACY L3, FINDINGS §2) vs **656 + 7** in actual manifest (FINDINGS §1 admits 656+7; the "19" is never accounted for) — internal conflict.
2. Token **input 70,043** is not stored anywhere in `graphify-out` (only `output_tokens: 14949` in marker). Not independently verifiable.
3. Report metrics quoted faithfully but not reproducible naively: "129 thin" vs my 229 communities with <3 nodes; "218 isolated symbols" vs 1108 symbol nodes ≤1 (the 1157 total does reproduce). Doc is faithful to the report; the tool's own metric definitions differ.
4. PriceBook domain drift: LEGACY §3 puts it under "UC & Courses", FINDINGS §5.3 correctly under AI-brain.

**Bottom line:** No hallucinated line numbers (0 of ~100 citations mispoint to wrong code); all graph stats exact; 4 semantic nuances were fair paraphrases; real fixes needed = dangling `adminController_uc_logic` ref, 3→15 test count, web.php 341→342, and re-framing invariant #9 (rounding lives in UCService, not PriceBook).

Want me to write these corrections into the docs, or persist a handoff?
