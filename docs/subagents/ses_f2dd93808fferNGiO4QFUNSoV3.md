# Subagent report `ses_f2dd93808fferNGiO4QFUNSoV3`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 21) (@explore subagent)
- started: 2026-09-24T06:42:32Z
- messages: 27
- tokens in/out/reasoning: 181566/38576/0

---

Plane 1 (cron) and plane 2 (gift/moaref) are closed as honest empties (legacy scheduler dead via misspelled `schedule_esegregrs`; no external cron; login-gift credit commented-out on legacy; `giftchargeall` uncalled; moaref fully ported via `ReferralService`). Plane 3 produced a confirmed, verbatim-backed goal:

---

**NEXT GOAL: G67 — Coupon-code operator surface parity: NextPanel codes CRUD is broken (dead-on-arrival sell/buy codes, dropped taeedie→admin-verification flag, legacy-column list blade)**

**Verbatim evidence** (legacy `origin/legacy/live-2026-09-20` = source of truth):

- Legacy `NextPanel/CodeController::store` (the port's source): sell → `$code->ss = 'ybm'` + `taeedie='yes'` when verifiable (agahi defaults `'sell'`); buy → `$code->ss = 'buy'; $code->agahi = 'buy'; $code->darsad = ...percent`.
- Main `app/Http/Controllers/NextPanel/CodeController.php` drift: sell codes never set `agahi` (NULL) → rejected by the only seller validator, `ListingService::validateDiscountCode` (`->where('agahi','sell')`, line 110); buy codes get `status = STATUS_BUY` (=2) → rejected by every buyer consumer, `OrderService::validateBuyDiscountCode` (`->where('status', 0)`, line 107-108), `PublicController:198`, `DiscountCode::valid()` (line 55).
- `verifiable` no-ops: lines 50-53 set `STATUS_SELL` (=1) in both branches; only other reference is `CodeStoreRequest:15`.
- `taeedie` behavior lost: legacy `adminController:5308` `$cmt->ss = $taeedie ? 'ntverify' : 'mlgh'`; finalize `:2917-2918` `ntverify → 'notverify'` = the admin-approval queue (main's own `AiController:386`, `AdPoster`, `AdApply` map `notverify → ListingStatus::Pending`). Clean `discount_codes` migration `000057` has no `verified`/`taeedie` column; plan `docs/project_brain/plans/2026-09-11-p3-6-controller-cutover.md:19` specified `taeedie→verified`, never implemented.
- Broken list: `resources/views/nxpanel/codes/index.blade.php:73-92` prints legacy columns (`pwd/time/timeend/ss/darsad/taeedie`) against clean models → empty cells / always `—`; route group live (web.php:785-787); `Admin\DiscountController::manageDiscountCode` ported only the buy branch — legacy sell/ybm + `checktaeedi` branch (adminController:2545-2552) unported, no `auth/dashboard/createcode` blade on main.
- No test exercises `CodeController::store`: `DiscountCodeCleanTest`/`BuyDiscountConsumptionParityTest` create rows directly, bypassing the panel loop — why this drifted (G40 port had zero coverage).

**Success criteria** (hermetic, no live/MySQL/secrets):
1. Panel-created sell code (kind=sell) passes `ListingService::validateDiscountCode`.
2. Panel-created buy code passes `OrderService::validateBuyDiscountCode` + `DiscountCode::valid()` (status consistent with G49 `ss='buy'→0`).
3. `verified`/taeedie column restored; `verifiable=yes` sell code + fee-waived listing settles into the admin-verify queue (`Pending`), not auto-Active.
4. `nxpanel/codes` index renders clean columns; index filter (`status != 0`) no longer hides active buy codes; legacy-column sort removed.
5. Round-trip tests: panel store → validate → consume per kind; full suite stays ≥1016 passed / 4 skipped / 0 failed.
