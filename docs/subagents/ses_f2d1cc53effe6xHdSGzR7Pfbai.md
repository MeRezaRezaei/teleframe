# Subagent report `ses_f2d1cc53effe6xHdSGzR7Pfbai`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d23eb8fffe1y6xcjzk0qMCN9`
- title: Verify public dirs live refs (@general subagent)
- started: 2026-09-24T10:08:22Z
- messages: 18
- tokens in/out/reasoning: 265213/11478/0

---

All verification complete. Final verdict:

**LIVE (parity missions)**
- `revolution/` — 1381 files tracked in legacy git; actively used: `resources/views/inc/state_slider3.blade.php:368` & `inc/callof_slider3.blade.php:368` set `jsFileLocation: "/revolution/js/"`; both included live from `welcome.blade.php:99,101`.
- `webfonts/` — live indirectly: `inc/head.blade.php:149` loads `/css/allfontawv6.min.css?id=100` (active, not commented), whose `url(../webfonts/*.woff2|ttf)` resolves to `public/webfonts/`. 29 entries tracked.
- `revolution-addons/` — same slider ecosystem; tracked.

**DEAD (untracked or orphaned, copy/preserve only)**
- `tp_5f89e07d69e42f59fb8f76706165/` — 28 files on disk (api/, panel_…/, theme_assets/) but git tracks **only the empty dir**; zero refs to `tp_5f89…|panel_1d3b1f|theme_assets` in legacy app/views/routes/config.
- `createsitemap.xml` — controller `cpuController.php:121` remains but route is commented: `routes/web.php:175` `//Route::get('/mk6315…/createsitemap', …)`; no cron/scheduler. Tracked blob stale (2023, 6.95MB).
- `favicon.ico` — 0-byte; zero `favicon` refs in views/theme_assets.
- `phpqrcode/` — zero refs in legacy app/resources/composer.json; tracked 386 files. Main has only `cache/`+`temp/` QR-frame leftovers.
- `dameti/`, `models/`, `pubg/` — empty dirs, untracked.
- `placeholder.php` source is live code (serves SVG) but **not tracked** in legacy git → add to main.

Not covered by `CAPTURE_MANIFEST.md:17–18` (documents revolution/phpqrcode only). No repo changes made (verified read-only).
