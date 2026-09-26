# Subagent report `ses_f3b8e9efeffeyzhn1ptI4RmBHN`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b91722cffeNTQUBlGZOXE8Si`
- title: Route surface audit (@general subagent)
- started: 2026-09-21T14:49:19Z
- messages: 46
- tokens in/out/reasoning: 78233/24864/0

---

Report written to `/tmp/pubg-g5/routes.md`. Top findings (of 218 routes):

**P0 — routes 500 on clean deploy of `main`:**
- All 33 `wc2026.*` routes (public + admin) → views absent on disk and in `HEAD`; gone via clean purge (`world_cup_2026Controller.php:19/42/...`, `WcAdminController.php:43/...`, `routes/web.php:25-58`). WC2026 views only ever existed in legacy commits.
- 10 routes → methods purged from controllers (e.g. `contact`→`connect`, `news`→`newsState`, `sendaccount`, `site/post`, `payment/process`, `findnamekhoob`); `grep` = zero hits.
- 4 MadeLine routes → methods commented out in-source (`MadeLine.php:113-157`).
- `routes/web.php:484` → middleware group references non-existent `authuserMiddleware` class.

**P1 — auth gaps (web-only, no `Authenticate`):** ~27 admin-capable endpoints — `post/change`, `post/getpwd`, `forgetme`, `reg/auto/panel/...`, `include/.../createcode|receiptprice`, `noscrf/...` mutators, `walletController@adminchange`, `MadeLine@SendMessage` (`Route::any`, web.php:540-554), etc. Also `loginuser` POST **unthrottled**: dup registrations (`web.php:291` vs `313`) — last-wins drops `throttle:public_post`.

**P2:** `logout` name collision (`Auth::routes()` @471 vs manual GET @557).
**P3:** `SocialLoginService.php` staged-delete has zero refs (safe); dead view `auth.dashboard.registercms` on unrouted controller.
