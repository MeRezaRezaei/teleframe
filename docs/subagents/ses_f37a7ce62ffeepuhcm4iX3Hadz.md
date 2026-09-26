# Subagent report `ses_f37a7ce62ffeepuhcm4iX3Hadz`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G14 P2/P3 residue cleanup (@general subagent)
- started: 2026-09-22T09:00:18Z
- messages: 117
- tokens in/out/reasoning: 395009/64413/0

---

**G14 complete — all 7 residue items resolved. Suite: 752 passed / 4 skipped / 0 failures (749 + 3 guards) @151.74s; `php -l` clean ×6; composer untouched. Tree left dirty, nothing committed/pushed.**

- **#1 logout collision — RE-RULED keep**: main `routes/web.php:484 Auth::routes()` + `:553` manual logout `->name('logout')` byte-shape identical to legacy `:349/:439`. Same collision on legacy; no fix.
- **#2 orphan .bak + 1MB snapshot — DELETED**: `git rm` both `AdminControllerSnapshotTest.php.bak` + the 1MB snapshot (was an Ignition error dump; no active test referenced them).
- **#3 dead `registercms` — FIXED + guarded**: `AuthController::loginCMSRegister()` now `redirect('/')` (legacy `loginpnlcmsregister` GET-only parity; the view never existed on either branch). Guard: `AdminParityTest::test_login_cms_register_redirects_home_not_dead_view`.
- **#4 N+1 `showData` — FIXED + guarded**: `Game::withCount(['gameCodes as active_count' => …])` replaces per-game count; `game_codes.game_id` FK parity verified. Guard: `HamsterParityTest::test_show_data_counts_only_active_codes_per_game`.
- **#5 schema drift — RE-RULED both correct, real defect fixed**: `referrals.status` int `ReferralStatus` (scopeActive/cast/ModelContractTest consume) vs `referral_logs.status` string `'active'` (legacy `moareflogs.ss='active'`, service+controller writes) — no migration. The defect was DemoSeeder writing the **int enum into the string column** (stored `"0"`) → now `'active'`. Guard: `DemoSeederParityTest::test_referral_status_types_and_values_match_their_domains` (PRAGMA type pins + value assert).
- **#6 braintree — RE-RULED keep**: IS used — public `/testpay` (web.php:405) + view render `Braintree_ClientToken::generate()`, legacy-identical, BRAINTREE_* env keys live.
- **#7 README:61 — FIXED**: "457 tests" → "749+ passed / 4 skipped / 0 failures" + live-count note.

Brain docs updated (SESSION_STATE, BACKLOG, CHANGELOG_AI, verbatim-goals G14 checked, port-guide queue #11 for the leftover deps). Deviations: none from the gate. Leftover (out of scope): ipe/smsir-php, vielhuber/stringhelper, phabel, `_dusk` routes, secrets.php defaults — queued.
