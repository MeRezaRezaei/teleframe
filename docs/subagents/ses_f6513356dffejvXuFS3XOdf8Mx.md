# Subagent report `ses_f6513356dffejvXuFS3XOdf8Mx`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Skeptical re-audit of BNPL port (@general subagent)
- started: 2026-09-13T13:20:04Z
- messages: 42
- tokens in/out/reasoning: 237818/26985/0

---

## A5 BNPL skeptic re-audit — results

| # | Check | Verdict | Evidence |
|---|---|---|---|
| 1 | Bnpl module byte-parity | **TRUE** | `diff LIVE→CLEAN` on all 6 `app/Bnpl/*` files → `BYTE-IDENTICAL`; namespace `App\Bnpl` unchanged |
| 2 | Controller parity | **TRUE** | Single hunk: `walletController::cpuadmin(...)` → `app(walletController::class)->cpuadmin(...)` (BnplChargeController.php:159) |
| 3 | Schema parity | **TRUE** | Columns/types/nullability/uniques match; `status` = `string(20) default 'pending'`, money = `BIGINT` (000083:22, 000084:18; `2026_bnpl_gateways.sql:8-50`) |
| 4 | Seed parity | **TRUE** | 4 rows digipay/snapppay/tara/torobpay, sort 1-4, enabled=false, credentials JSON match (`2026_bnpl_gateways.sql:57-61`) |
| 5 | Route parity | **TRUE** | web.php:310-312 identical to LIVE:216-220; `/charge/l/back` before `{token}`; `route:list` shows all 3 with methods |
| 6 | Functional smoke | **TRUE** | BNPL test `OK (16 tests, 40 assertions)`; full suite `OK (547 tests, 2589 assertions)` EXIT 0 |
| 7 | Break-it | **see below** | atomic claim holds; refnum guard works sequentially; no auto-enable; session snapshot identical |
| 8 | Driver HTTP structure | **TRUE** | Files byte-identical → endpoints/payload keys intact (Digipay `/oauth/token`, `/tickets/business?type=11`, `/purchases/verify/...`; tara/torobpay/snapppay base urls present) |

**Check 7 details:**
- **7a atomic claim: HOLDS.** Two concurrent `back` calls both pass `verifyCallback` (idempotent/same refnum) but the conditional UPDATE `where(id)...where('status','pending')` (L138-148) is atomic under InnoDB — loser gets `$claimed=0`, exits at L150 *before* `cpuadmin`. Single credit only.
- **7b refnum-reuse: effective sequential, theoretical simultaneous TOCTOU.** Replayed `bkey`/`token` always resolves back to the original order (BnplGateway:253-264) → original link → already paid. Guard L131-134 blocks sequential reuse; a two-link same-instant race is a check-then-act window — **identical on LIVE** (not a port regression).
- **7c auto-enable: NO.** Zero app/routes writes to `bnpl_gateways` on clean; only migration seed (all disabled). LIVE's enabling UI (`NextPanel/BnplController`) is not ported — nothing creates `enabled=1`.
- **7d session snapshot: TRUE.** `pgsl_bnpl_gw`/`pgsl_bnpl_key` + Cache `payctx:{order_key}`/`payctx:user:{id}` at BnplGateway.php:203-217, byte-identical to LIVE; `RestorePayContext` registered on clean (Kernel.php:46).

**Real break/parity risks found:**
1. `$res instanceof \Throwable` **can never fire on clean** — clean `cpuadmin` returns string `'User not found'` (walletController.php:42) or a string ref, never a Throwable. Missing-username failure path drift: LIVE says "credit failed", CLEAN says "wallet charged ✅" with no credit.
2. Cross-link refnum TOCTOU — shared with LIVE, not a regression.
3. `notifyAdmin` no-op (createinput/sendtelchange + nxpanel config absent on clean) — pre-existing cosmetic.
4. No gateway-enablement UI on clean (NX panel not ported) — DB-only enable; matches LIVE default.

Findings appended to `docs/analysis/graphify/OPERATING_GAP_INVENTORY.md` (§ A5).

**Verdict: CONFIRMED-WITH-RISKS: silent-success on missing-username credit (never-firing Throwable branch); shared cross-link refnum TOCTOU; notifyAdmin no-op; no enable-UI.**
