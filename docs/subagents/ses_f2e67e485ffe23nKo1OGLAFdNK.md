# Subagent report `ses_f2e67e485ffe23nKo1OGLAFdNK`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 18) (@explore subagent)
- started: 2026-09-24T04:06:41Z
- messages: 35
- tokens in/out/reasoning: 98265/16205/0

---

All five planes hunted with evidence. Plane 1 empty (no TODO/placeholder code gaps; the "stub" hits are config comments and historical routes). Plane 3/4/5 show content drift but no state/money dropper. Plane 2 — the G59-sibling vein — yields a concrete money dropper.

---

**NEXT GOAL: G60 — Consume the buy discount-code (`agahi='buy'`) exactly once on successful purchase (legacy paybuyback `timeend−1`; main drops it).**

**Verbatim slice (legacy adminController.php, origin/legacy/live-2026-09-20):**
- paybuy (5496): `session(['pgsl_g57e875ges' => $takhfifform]);` after validating `ry_acc [ss=>'buy', agahi=>'buy']` + timeend>0 + account match → price discounted.
- paybuyback (6009-6021): the successful-buy callback reads the sibling key:
```php
if (session('pgsl_g57e875ges') != '') {
    $rcode = session('pgsl_g57e875ges');
    $raycode = ry_acc::where(['pwd' => strtolower($rcode), 'ss' => 'buy', 'agahi' => 'buy'])->orderBy('id', 'desc')->first();
    if ($raycode && $raycode->timeend > 0 && ($raycode->account == 'all' || $raycode->account == $cla->account)) {
        ry_acc::where(['id' => $raycode->id])->update(['timeend' => ($raycode->timeend - 1)]); // single-use counter
```

**Why uncovered:** `pgsl_g57e875ges` is in main's clear list (OrderService:70) but is never SET or READ by main — `OrderController::paybuy` passes `takhfifform` into `calculatePurchasePrice` (discount applied via `DiscountCode::valid()`), but `paybuyback`/`fulfillOrder` never burn the code. The only `increment('uses')` in all of main is the SELL leg (ListingController:287, G57 — `agahi='sell'`). `codetakhfifbuyemal` (G49) validates only, matching legacy apply-time. So a `max_uses=1` buy code stays `uses=0` forever → unlimited discount re-use (legacy: `timeend<=0` → paybuy rejects with "کد تخفیف شما به اتمام رسیده" — main silently never discounts on later uses, no error). Reachable today via `POST /post/buy/acc` (route web.php:345, form `viea.blade.php` `takhfifform`) → `/msg/buyback` (web.php:508).

**Success criteria (hermetic `BuyDiscountConsumptionParityTest`, mirroring SellDiscountParityTest):**
1. `OrderController::paybuy` persists the validated buy code into the buy session (e.g. `pgsl_g57e875ges` or canonical equivalent) so the callback consumes the SAME code that priced the order — not attacker-supplied.
2. On successful `fulfillOrder`: re-validate (idempotency + race guard, like G57's payback), then `increment('uses')` when `max_uses !== null` — legacy `timeend−1` mirror; failed callbacks and replays must not double-consume (`clearOrderSession` ordering).
3. Exhausted code: second buyer's `paybuy` with `uses >= max_uses` returns the legacy "کد تخفیف شما به اتمام رسیده" error path (today: silently no discount), and price is computed undiscounted.
4. Tests: consume-on-success, exhausted-rejected-at-start, replay-no-double-consume, code-unlimited (`max_uses=null`) untouched — full gate stays green; no live/MySQL/secrets.

Full pgsl table (buyback/regpriceback/tournament) verified: regpriceback reads `e575e8ys/jvhesrlh/refidWallet/commentdiscriptoinlaihfs/LinkAPriceWallet/LinkAWalletsingle/LinkAWallet` — all mirrored in PricingController; tournament callback has no pgsl reads. Only `g57e875ges` is set+consumed in legacy with a main orphan.
