# Subagent report `ses_f2d9c0ea9ffeO9t0TXkTQ14hFI`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36c6a963ffeP9VpZtEY8QmcT3`
- title: Merge CAP wave to main (@general subagent)
- started: 2026-09-24T07:49:20Z
- messages: 47
- tokens in/out/reasoning: 204854/12174/8006

---

Done. Push succeeded, remote `main` = `8721f465a2c10473f71af9326677c76bca5eccbe`.

## Merge report — cap-wave G63..G66 → origin/main

**Merge commits made** (on top of base `8a07b8b3`):
- `82e20068` merge(cap-wave): G63-CAP CSRF callback exemptions
- `9ece5cb1` merge(cap-wave): G64-CAP pgw schema parity + unique refnum guards
- `43c45185` merge(cap-wave): G65-CAP tg-album/finance reverseTrans + wallet guard + zai mask + notif wiring
- `79795c0c` merge(cap-wave): G63-CAP..G66-CAP parity fixes (csrf/pgw-schema/tg-finance/frontend) ← final cap message
- `62cd8ca1` fix(cap-wave): reconcile governance tests (follow-up, below)
- `8721f465` merge(cap-wave): integrate G68 refundBuyer before push

**Branch tips verified** before merge: g63 `4f961564`, g64 `58ac7fcb`, g65 `397e3742`, g66 `defb7830` — all matched.

**Conflicts / resolutions**
- **No git-level conflicts.** The only file touched by both a cap branch and newer main was `app/Services/ListingService.php` (G67 `requires_verification` vs g66 `AdImageHash::MAX_IMAGES`); the hunks are disjoint and `ort` auto-merged cleanly. Verified both survive (lines 34/88/375/409 + line 230).
- **Two governance-test regressions surfaced by the full suite** (not merge conflicts, but integration drift) — reconciled by extending the newer-main lane's own mechanisms, keeping both invariants:
  1. `CleanSchemaNamingTest` — G64 added `pgw_payments.ref_num/res_num`; added both to the existing `nameExceptions()` allowlist (same class as the pre-existing `bnpl_orders.ref_num` / `bnpl_charge_links.ref_num` provider-contract exceptions). Invariant "legacy names absent unless documented" preserved.
  2. `ControllerStandardsTest` — G65 added 2 byte-parity Persian payload literals to `NotificationController`; bumped baseline `9→11` and total `235→237` (verified by replicating the test tokenizer: total=237, all other files unchanged). Invariant "every literal justified at documented count" preserved.
- **Post-merge remote move:** `git push` first rejected non-fast-forward — the parallel G68 lane had pushed `c98aa4f6` to main. Integrated with `git merge --no-ff origin/main` (no rebase, no history rewrite; G68 files `AdsController.php` + `AdsRefundBuyerParityTest.php` don't overlap cap-wave). Re-pushed fast-forward.

**Tests**
- 4 cap tests: **23 passed** (Csrf 5, PgwSchema 6, CapabilityRestore 8, FrontendParity 4).
- Regression smoke (`SchemaContract|OtpAntiSpam|NxPanelCodeParity|Bnpl`): **51 passed**.
- `php -l` on all 30 changed PHP files: **all clean**.
- Full suite (final gate): **1041 passed, 4 skipped, 0 failed** (was 1039/2 failed before reconciliation).
- Post-G68 targeted re-run (cap + G68 + governance): **42 passed**.

**Final origin/main**: `8721f465a2c10473f71af9326677c76bca5eccbe` (confirmed via `git ls-remote origin main`, equals local HEAD).

**Constraints honored:** no force-push, no history rewrite, push target `origin/main` only. Worktree `/home/me/Documents/projects/pubg-sell.ir/.worktrees/merge-cap` left intact; main tree untouched (its uncommitted `world_cup_2026.blade.php` + untracked files remain the parallel lane's). `docs/` not authored by me (G68's docs commits arrived via the origin/main merge only).
