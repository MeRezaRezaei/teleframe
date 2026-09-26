# Subagent report `ses_f385f4442ffevrbW5IcJ0B5x0k`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal after G10 (@explore subagent)
- started: 2026-09-22T05:39:54Z
- messages: 9
- tokens in/out/reasoning: 105051/12696/0

---

Verification complete. Final assessment:

- **NX panel**: not P0/P1 in senior-tester report (only wc2026 views, purged-method 500s, admin surface, middleware, secrets are flagged); D-2026-09-09 ruling = "future material"; post-09-09 deltas (icon, action-history modal, payments edit) exist in **no repo branch** → stale port would diverge from the current live app, contradicting the north star's same-app parity. Not honestly actionable.
- **paystep fee**: re-verified on legacy — 0 × `"250"` literal; the 5 `کارمزد` hits are comments + `bnplVaseteh` JS percent variable, no fixed-fee constant. The fee version lives only on the live working tree/colleague repo (external). Not a goal.
- **7 phone files**: blocked (branch absent). **Secrets**: operator-coordinated. **ucs priceend**: clean `UcStaleCancel` already refunds via `amount_paid` for `UcOrder` instances (parity/flow tests green); the cron command is absent = future cron-lane surface, not a present defect.
- **`ai.ads_img_map_dir`**: queue #8, the only item that is in-repo, non-blocked, non-operator-gated, non-future-ruled. `config/ai.php` does not exist; `AdImageHash::mapDir()` silently falls back to `MAP_DIR = '/ott/uploads/map/'` (byte-identical to legacy refs at `adminController.php:3498-3505`, `cpuController.php:98-117`, `ListingService.php:159`). Undefined key, no `.env.example` entry, no pinned test.

---

**NEXT GOAL: Define `config('ai.ads_img_map_dir')` on clean — close the silent-fallback image-map seam (port-guide queue #8 / BACKLOG Module-ports follow-up #3)**

Verbatim slice: 2026-09-22 north star — "…we should make sure we make a refactored live app that is just like the current live app … the final goal is to run the same app with refactored codes again"; standing 2026-09-21 11:15:17 "until the full refactor code clean code and other required standars are working proved by automated tests"; 2026-09-20 13:21 "the app problems should be solved".

Why un-covered by G1–G10: G4 ruled it "config follow-up"; G8/G9/G10 closed EnsureAdmin, wc2026 views, timezone — none touched this seam; it remains the top actionable queue item after the blocked/operator-gated/future-ruled items were eliminated with evidence (above).

Success criteria:
1. Add `config/ai.php` with `'ads_img_map_dir' => env('AI_ADS_IMG_MAP_DIR', '/ott/uploads/map/')`; document key in `.env.example`; behavior unchanged (default == legacy value, verified byte-identical).
2. New automated proof: `mapDir()` returns `/ott/uploads/map/` by default and honours an env override (mirror the `WcTimezoneDriftGuardTest` RED/GREEN style; keep `AdGuardParityTest` 18/18 + `AiOpsLaneParityTest` 5/5 green).
3. Full gate stays **745 passed / 4 skipped / 0 failures** (upward only); `php -l` clean.
4. Commit + push `main` (RED_LINES 2026-09-22: progress pushes authorized); mark BACKLOG follow-up (3) + guide queue #8 RESOLVED; update SESSION_STATE + CHANGELOG_AI.
