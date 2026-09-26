# Subagent report `ses_f5e288b89ffeMjq7i53h97x6SY`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: L11 WC lane implementer (@general subagent)
- started: 2026-09-14T21:34:06Z
- messages: 268
- tokens in/out/reasoning: 774442/189229/0

---

## L11 complete — commits `55797fee` (feat) + `9ea45505` (docs) on `wt-wc`. No push/merge. Main repo tree clean (verified).

### Files changed (16, +876/−329)
- Ported to `App\Models\Clean\*` (conn `pubg_sell_clean`): `WcAdminController`, `world_cup_2026Controller`, `CustomRequestController` (A6), `PromoService`, `hamsterkeyController`, `WcTeamsAndMatchesSeeder`; root `User::codes()` → `Clean\UserGameCode`.
- Model extensions: `WcMatch` (isLocked/stage*/validStages/jalali dts), `WcPrediction::wcMatch`, `CustomRequest` (PRICE/DEADLINE_DAYS/SS_*/TYPES).
- Tests: **NEW `WcLaneParityTest`** (5); `Wc2026ParityTest`, `CustomRequestControllerTest`, `HamsterKeyTest`, `HamsterParityTest` moved onto the CleanDataLayer harness (users shim + clean id-mirror twins). Plan `docs/project_brain/plans/2026-09-14-clean-data-layer-L11.md`.

### Gate tails (all re-verified from scratch — see R-L11-8)
- `php -l` → clean (15 files)
- CleanDataLayer **18/18** | WcLane **5/5** | Wc2026Parity **5/5 (578 assertions)** | CustomRequest **9/9** | HamsterKey **4/4** | HamsterParity **10/10**

### A6 evidence
Wallet-full + saman-hybrid tests prove the full clean path on `pubg_sell_clean`: wallet `cpu/kasr/check` txn (`deposit_pending`→`sale`, signed amounts, `balance_after`), `sb_payments` Pending→Verified, `custom_requests` row with `status=pending`, `price=500000`, `reference_number` = wallet/bank ref, and the 7-day forfeit window. Replay guard now on `reference_number` (R-L11-6).

### Deviating rulings R-L11-1..9 (recorded in plan + brain)
- **R-L11-8 (critical infra)**: `wt-wc/vendor` was a symlink into the main vendor whose `autoload_psr4.php` baked `$baseDir=…/.worktrees/wt-bot` — every PSR-4 namespace resolved to the **wt-bot worktree**, so all earlier "green" runs were executing the wrong code. Fixed: vendor copied into wt-wc + `composer dump-autoload` (`$baseDir` = wt-wc). First real run exposed real issues (seeder truncate, replay duplication, missing usernames) — all fixed and gated.
- R-L11-6: `where('RefNum')` → `where('reference_number')` in payback (sqlite silently unmatched the legacy column → duplicate orders).
- R-L11-7: bahamta gateway left to the payment lane (`bahamtaController` writes legacy `sbpayments`; `BahamtaGatewayTest` still targets it). Replaced with an in-scope gateway-decision predicate.
- R-L11-1..5, R-L11-9: controller/`game_id`/bot-writes/`logs`/test-data quirks — details in the plan doc.
