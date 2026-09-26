# Subagent report `ses_f306c0cabffeNnAT1OLlTV7Y4c`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 1) (@explore subagent)
- started: 2026-09-23T18:42:54Z
- messages: 28
- tokens in/out/reasoning: 76596/25266/0

---

Sweep complete. The repo's own test file and TEST_GAP_MATRIX name a viable, unassigned gap. Findings summary before the goal:

- **Legacy-only app surface** (113 files) mostly maps to Clean/ counterparts (models: gateway_transaction→Clean/GatewayTransaction, pgwPartner→Clean/PgwPartner, sbpayment→Clean/SbPayment, etc.) or excluded lanes.
- **Route sweep** (237 legacy URIs vs 233 main): orphans = MadeLine webhooks (ported), `/contact`, `/news` (views already in main, no route/controller), `sendaccount` (route targets nonexistent legacy method — dead), `code/takhfif/buy/emal` (G40 CodeController territory), CPU add-ons, and **the full `/pgw/*` surface**.
- **Hardcoded price/limit sweep**: no G30-class drift (only benign API `limit` args in Telegram services).
- **Behavior drift**: loginsController 2/2 functions; buy/cart/uc-buy/courses routes present in main.

---

**NEXT GOAL: Port the PGW "درگاه اشتراکی دوستان" partner payment gateway — `PartnerGatewayController` + `/pgw/*` routes + clean signer/verifier service**

**Verbatim slice:**
- Mission (2026-09-23): "the goal this time is the full app working the same using new codes refactored both front and back."
- Colleague AI (Message 2): "همهٔ مسیرهای پول (شارژ/فروش/کارتبهکارت/بات) رو اونجا تست کنی"
- Repo's own `tests/Feature/PgwParityTest.php`: "the signer/verifier, controller (`PartnerGatewayController`) and `/pgw*` routes are NOT ported yet (TEST_GAP_MATRIX.md invariant #7)"; `docs/analysis/graphify/TEST_GAP_MATRIX.md` row #75: "no `app/Http/Controllers/PartnerGatewayController.php` ... no `/pgw*` routes in `routes/web.php`" — **SKIP/absent, not covered by any lane**, and the frozen HMAC vectors exist "so the day the real implementation lands the tests can be pointed at it unchanged."

**Why un-covered:**
- Legacy-only in `legacy/live-2026-09-20`: `app/Http/Controllers/PartnerGatewayController.php` (457 lines, 15 methods) + routes `/pgw/api/create`, `/pgw/api/status`, `/pgw/pay/{token}`, `/pgw/back` — zero `pgw` references in main's Services/Controllers/routes (verified by grep).
- Exclusion-proof: not NextPanel (public controller + web.php routes are outside G40's `NextPanel/*` lane, which only carries the panel-side `PartnerGwController`); G45 finance regression merged without it (PgwParityTest unchanged); no views → not G41; not wc2026/phone-control/sendtel/secrets/dataport.
- Ready-made: `Clean/PgwPartner|PgwPayment|PgwSettlement` models + migrations `2026_09_14_000019..21` in main; contract spec `docs/partner-gateway.md` (120 lines).

**Success criteria (hermetic, pushable):**
1. `routes/web.php` registers the 4 `/pgw` routes (route:list parity vs legacy), middleware `throttle:30,1`/`60,1` preserved.
2. Clean service implements apiCreate (validation 1,000–50,000,000 Toman, order_id ≤100 chars, X-PGW-Key partner lookup, 30-min token TTL), pay-page, back (SEP verify via `Http::fake` against the Iran proxy, P-prefixed res_num collision rule), apiStatus, HMAC-SHA256 callback signing (sorted raw keys, `pgw_sig` excluded).
3. Existing `PgwParityTest` frozen vectors (paid/tampered/failed digests) pass unchanged against the real signer.
4. New `PgwApiTest`: 401/422 branches, token expiry, status states, back success/fail → signed redirect (sqlite + Http::fake).
5. `php -l` clean; full suite green; no live/MySQL/secrets touched.
