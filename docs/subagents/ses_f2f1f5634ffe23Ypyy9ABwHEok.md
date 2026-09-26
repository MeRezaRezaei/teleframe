# Subagent report `ses_f2f1f5634ffe23Ypyy9ABwHEok`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 14) (@explore subagent)
- started: 2026-09-24T00:46:19Z
- messages: 25
- tokens in/out/reasoning: 106813/16500/0

---

All five planes investigated. Findings:

- **Plane 1 (/price history)**: both main and `.worktrees/g41-frontend` blades still read `regprices` with a `Schema::hasTable` fallback → empty list on clean. The blade is **G41-owned** (identical section in the running lane) — proposing it would collide. Rejected.
- **Plane 2 (buy-flow)**: gap found, not owned by either running lane.
- **Planes 3-4-5**: claim flow has clean GameCode models, no removed public leg found; SettlementService call sites all mirror legacy semantics (G54 done); no loose `DB::table(` writes in buy/price paths.

**NEXT GOAL: G56 — restore the wallet payment leg in the account-buy flow (OrderController reserve + settle + race ordering)**

Verbatim (legacy adminController.php):
- `if (!$bnplRow && Auth::check() && ($reg->paywithwallet || Auth::user()->cache < 0)) { ... $ref = walletController::reserve($paykasr, $text5 . $rowacc); session(['pgsl_refidWallet' => $ref]); }` (paybuy)
- `$userIdForWallet = (int)session('pgsl_buy_user_id', ...)`, `walletController::belongsToUser($refidWallet, (int)$userIdForWallet, true)`, `refStatus ... (int)$r['price'] !== (int)$PriceWallet`, `kasr($refidWallet)`, `buy::where('RefNum',...)` → «این تراکنش کیف پول قبلاً استفاده شده است» (paybuyback)
- Already-sold check **before** any money movement: `if ($cla->ss == 'yes') { ... $sb->reverseTrans($pricepay); }` then final dedupe «این تراکنش قبلاً ثبت شده است»

Evidence (main): `OrderController.php:66` — `// Wallet handling (omitted for brevity but should be here)` then `$paykasr = 0;` hardcoded; `paybuy` never reads `paywithwallet`/`cache<0`, never writes `pgsl_refidWallet`/`pgsl_buy_user_id`/`pgsl_LinkAWallet`; `paybuyback` = `verifyPaymentCallbackFull` (HMAC+gateway only) + `fulfillOrder` — **no kasr anywhere**; sold-check throws *after* verification (legacy checks before and refunds). `walletController.php` (main) lacks `reserve`/`belongsToUser`/`refStatus` (legacy lines 170/364/382). All sibling money flows (UC, Course, CustomRequest, Pricing, sendtel) reserve+kasr; buy alone doesn't. The buy form posts `paywithwallet` (main `resources/views/inc/paystep.blade.php:147`), so a wallet checkout is silently charged full at the gateway and debt (`cache<0`) never collected.

Why uncovered: prior sweeps counted methods/routes and fixed kasr's sign semantics (G54, service level); no pass checked that the buy **caller** invokes the wallet leg at all. g40's OrderController is byte-identical (diff exit 0) — lane hasn't claimed it.

Success criteria (hermetic feature test, clean DB): (1) `POST /post/buy/acc` with `paywithwallet=1` debits wallet via `cpu()` reserve (`pgsl_refidWallet` set), splits `paykasr`/gateway remainder, gateway-only `pricepay` in sig incl. paykasr; full-coverage → wallet-only redirect `/msg/buyback` with `pgsl_LinkAWalletsingle=buy1878787874r`; (2) callback settles via `kasr` after `belongsToUser`+`refStatus` amount-match; wallet refid and `reference_number` deduped (no double row); (3) already-sold listing → error before money movement, no second purchase row; (4) `fulfillOrder` unchanged + Purchase/Listing status preserved.
