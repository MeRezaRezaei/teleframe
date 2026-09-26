# Subagent report `ses_f385b9f48ffeUGN9WDTKJ87EEl`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G11 ai.ads_img_map_dir config (@general subagent)
- started: 2026-09-22T05:43:53Z
- messages: 19
- tokens in/out/reasoning: 78229/7951/0

---

Full suite: **746 passed / 4 skipped / 0 failures** (up from 745, upward only). Tree left dirty, nothing committed.

**Files**
- `config/ai.php` (new) — `'ads_img_map_dir' => env('AI_ADS_IMG_MAP_DIR', '/ott/uploads/map/')`, madeline-style comment header.
- `.env.example` — added `AI_ADS_IMG_MAP_DIR=` under a short comment.
- `tests/Feature/AiOpsLaneParityTest.php` — new test `test_map_dir_config_seam_default_and_override`; added `Config` import.
- `app/Services/Ai/AdImageHash.php` — unchanged: `mapDir()` already consumed `config('ai.ads_img_map_dir', self::MAP_DIR)` (AdImageHash.php:36).

**Test asserts**: default `config('ai.ads_img_map_dir')` === `/ott/uploads/map/` (byte-identical legacy literal, verified on `legacy/live-2026-09-09` at adminController.php:3498–3505, cpuController.php:98–117, ListingService.php:159), `AdImageHash::mapDir()` returns it; then `Config::set` override `/tmp/override-map/` is honoured, restored in `finally`.

**Verification**
- `php -l` clean on all changed/dependency PHP files.
- Filter `AdGuardParityTest|AiOpsLaneParityTest`: **24 passed** (AdGuard 18/18, AiOps 6/6).
- Full suite: **746 passed / 4 skipped / 0 failures** (162.88s).

No deviations.
