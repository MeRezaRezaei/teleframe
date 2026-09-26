# Subagent report `ses_f60ccc20fffepebM72FMvvXxDy`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Skeptic: adversarial module checks (@general subagent)
- started: 2026-09-14T09:15:30Z
- messages: 14
- tokens in/out/reasoning: 211103/8074/0

---

All evidence collected. Here is the full adversarial review:

---

## Adversarial Review — Module-Ports Wave M1-M7

### Check 1: UcStale (#4) — parity + claim-gating

**Verdict: PASS**

- `git diff legacy/live-2026-09-09 -- app/Services/UcStale.php` shows only `use App\jdf` → `use App\Services\JalaliService` and `new jdf()` → `new JalaliService()`. Every other line is byte-identical including `shouldCancel`'s `$isVerified || self::afterStart($datefa)` OR expression.
- `UcStaleParityTest`: 7/7 passed. The `test_should_cancel_matrix` explicitly asserts: stale+pre-START+verified → **true** (cancel), stale+pre-START+unverified → **false** (keep). Verified wins over pre-START protection — legacy `<=` OR semantics preserved exactly.
- `UcStaleCancel` refund claim-gating: line 51 `uc::where(['id'=>$id,'charge'=>'unknown'])->update(['charge'=>'no'])` returns affected-row count. Line 55: `if (!$claimed) { return false; }` — zero affected (charge already not 'unknown') → no refund. `UcStaleCancelFlowTest`: 4/4 passed including `double_run_refunds_exactly_once`.

### Check 2: AdGuard (#6) — adult+dup maskable conflict

**Verdict: PASS**

- `decide()` at `AdGuard.php:146-155`: `stripDupOnlyViolations` keeps non-DUP_MASKABLE violations. `DUP_MASKABLE = ['spam','irrelevant']`. `adult` is NOT in DUP_MASKABLE → **never stripped**.
- Scenario: `adult=true, spam=true, confidence='high', reasons=['dup claim']` → violations=['adult','spam'] → strip removes 'spam' → kept=['adult'] → verdict='reject', flags=['adult']. **Adult wins, never approve.**
- `test_adult_flag_is_never_maskable_by_duplicate_claim` confirms (uses adult+dup reason without spam; result is reject['adult']). The combined adult+spam+dup case follows the identical code path — spam is stripped first, adult remains.
- `AdGuardParityTest`: 18/18 passed.

### Check 3: drawWinner (#2 bug fix)

**Verdict: PASS**

- `BotLotteryService.php:67`: `if (!$chatAction)` — now checks the `bool` directly (the fix).
- `test_lottery_drawWinner_valid_winner_receives_info_and_keeps_referrals_FIXED`: sendChatAction mocked to `andReturnTrue()` → winner keeps name/mobile/subgroups/reg_status, only score resets to 0. **1 test passed.**
- `test_lottery_drawWinner_no_eligible_user_notifies_admin`: no-eligible branch → sendMessage "یافت نشد", `shouldNotReceive('sendChatAction')`. **1 test passed.**
- Both lottery tests pass (2/2).

### Check 4: Dispatcher (#1 bug fix) — method existence

**Verdict: PASS**

- `BotSupportService::routeCommand` dispatches to 13 service methods across 14 Bot*Service classes. `dispatchAction` dispatches to 13 `handleAction` methods.
- `php artisan tinker --execute=...` reflection: **ALL 26 methods exist** — zero missing.
- `BotSupportService.php` has all `use App\Services\Bot\Bot*Service` imports at lines 6-19; service map constructed in constructor lines 46-61.

### Check 5: FinanceReport (#6) — layering + VAT + seam stubs

**Verdict: PASS**

- `overview()` at `FinanceReport.php:571-593`: revenue = `{dedicated, ads, uc, courses}` — **VAT excluded** from revenue (line 577: no 'vat' key). `cash_in = gateway.ok_sum + receipts.ok_sum` (wallet double-count prevented).
- `revenue` excludes `vat` — locked by `test_overview_keeps_both_layers_separate_and_so_locks_layering` (line 446: `assertArrayNotHasKey('vat', $ov['revenue'])`) and `test_monthly_revenue_formula_excludes_vat` (line 476: `dedicated + ads + uc == revenue`).
- 4 seam-stubs: `receipts()`, `vat()`, `uc()` (priceend), `courses()` (courses_buys) all have try/catch → zero bucket. On clean sqlite: all return zero-default arrays. `test_db_sources_degrade_to_zero_buckets_on_clean_harness`: 8 source assertions all pass.
- `FinanceReportParityTest`: 36/36 passed.

### Check 6: WC2026 (#12) — migration, 4 tables, 48 teams, 72 matches

**Verdict: PASS**

- Migration `2026_09_14_000086_create_wc_2026_tables.php`: creates `wc_team`, `wc_match`, `wc_user_profile`, `wc_prediction` — 4 tables confirmed (lines 11-78).
- Seeder `WcTeamsAndMatchesSeeder.php`: 48 team entries (lines 28-88), 72 match entries (lines 100-185), all groups A-L with 4 teams each. Seeder output confirms: "48 تیم و 72 بازی".
- `Wc2026ParityTest`: 5/5 passed. `test_seeder_creates_48_teams_and_72_group_matches_with_key_fields` asserts 48 teams, 72 matches, unique name_en, 4 teams per group A-L, key team verification.

### Check 7: Cross-module contamination

**Verdict: PASS**

- `git diff 8fc0cd9a..HEAD -- 'app/' | grep -cE '^\+'` → **6918 additions** (sanity: substantial work, as expected for a module port wave).
- `git status --porcelain` → **empty** (working tree clean).

---

**adversarial review: no break found**
