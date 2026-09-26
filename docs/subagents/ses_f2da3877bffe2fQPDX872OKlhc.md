# Subagent report `ses_f2da3877bffe2fQPDX872OKlhc`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 22) (@explore subagent)
- started: 2026-09-24T07:41:10Z
- messages: 27
- tokens in/out/reasoning: 118056/15152/671

---

**NEXT GOAL: G68 — NextPanel AdsController::refundBuyer money-parity (zero test coverage)**

**Verbatim** (`docs/verbatim/2026-09-23-final-round-mission.md:21`): *"the goal this time is the full app working the same using new codes refactored both front and back"*

**Why uncovered**: `grep -rl 'refundBuyer|ads.refund|AdsController|NextPanel\Ads' tests/` → **0 files**. Yet `routes/web.php:747` registers it live: `Route::post('/ads/refund-buyer', [AdsController::class,'refundBuyer'])->name('ads.refund')` inside the `nxpanel.auth` group (line 681). It **touches money**: reads `purchases.pricepay`, VAT fallback 6% logic (`AdsController.php:440-448`), wallet/other-method refund (`:455+`), admin `authorizePanel` gate. Nearest family tests (KasrSettlementParity, BuyWalletLegParity) cover other controllers — audit-1 rule: route-reachable + money + zero refs = goal.

**Success criteria (hermetic)**: new `AdsRefundBuyerParityTest` asserting (1) POST `route('ads.refund')` with mocked nxpanel session reaches controller (401/guarded without auth), (2) refund amount = `pricepay` when tax absent, = `pricepay - vatpricepay` when tax present, = 6% fallback when `vatpricepay` null/≥pricepay, (3) zero-price/buyer-missing → `fail()` with correct `nxpanel.ads.*` trans keys, (4) wallet branch updates user balance. No live/MySQL/secrets; full suite ≥ 1022 pass / 0 fail preserved.

**Sweep evidence (pass 22 — broad+deep)**

*1. Uncovered classes* (route-reachable, tests:0 — 24): Money verdict **→ refundBuyer goal**; Money-review-then-skip: `FinanceController` (report-only, read queries), `PartnerGwController` (PGW family already closed G46+); inert-skip: `analiz/style/threejs/mahdi/getnumbertogather/rubika` (commented/stale routes), `AiBridge/AiControlWebhook/AiController/Analytics/Bot(BotOversight)/Comment/Course/Dashboard/Moaref/Prefs/Search/Tournament` (admin panel, state-light, covered per-family not per-classname).

*2. Views (scripted)*: 94 blades, 112 `route()` refs vs **193 real routes** (booted router, not regex) → **4 missing**: `verification.resend` (auth/verify.blade never rendered — inert), `make.payment2`+`threejsuploadmodel` (routes commented — dead), `payment.process` (GET /testpay live but dev playground; Braintree facade also absent → inert).

*3. Config*: 87 distinct `config()` keys → **3 missing**: `secrets.openai_api_key`+`secrets.rapidapi_key` (TranslationService:14/44 → graceful `return $text`), `secrets.admin_telegram_id` (OrderService:256, CourseController:252, UCController:347 → null peer, logged error). Degradation-only drift, runner-up not goal.

*4. Migration*: fillable vs columns = **0 missing** (G55 refid/key1 fixed by `2026_09_24_000001`).

*5. Seeder*: covered by `SeederParityTest` (suite green); CLI dry-run blocked by env (`SQLSTATE[1045] 'test'@'localhost'` — read-only, no creds), no code drift found.
