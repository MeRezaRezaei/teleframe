# Subagent report `ses_f65c408eeffeRt4M74w04ZgzNW`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Audit graph completeness (@general subagent)
- started: 2026-09-13T10:06:56Z
- messages: 18
- tokens in/out/reasoning: 57782/17366/0

---

## Graph Completeness Audit — pubg-sell.ir legacy snapshot

**Method note:** this graph's node schema puts the *path* in `source_file` (e.g. `app/Services/Ai/BotPay.php`) and the *line* in `source_location` (`L20`). All extraction/diffing below uses `source_file` (the user-supplied example script reads the wrong field). Graph: **3,813 nodes, 660 unique files**, `built_at_commit e603b3c`.

---

### (a) Missed files — on-disk business inventory (514 files) not in graph (88 files)

**Every one of the 88 is explained. Zero are accidentally dropped.**

| Group | Files | Severity | Reason |
|---|---|---|---|
| `app/` vendored libs (11) | `Number_TId.php, extractor.php, jdf.php, nusoap_client.php, unzip.php, sms2.php, sbpayment2.php, sbpayment_sep.php, shetabit_visit.php, rubika/RubikaPHP.php, rubika/crypto.php` | LOW | `b` — explicitly excluded in `.graphifyignore` §"Vendored third-party libs" |
| `app/Http` dead/branchless controllers (8) | `AdminPanelController, apitranslatelanguageController, authuser_class, hamsterkeyController, languageController, pythonController, rubikaController, threejsController` | LOW | `b` — verified: **zero live routes** (only commented `//Route::` + `use` imports in routes/web.php) |
| `app/Http/Controllers/simple_html_dom.php` (1) | | LOW | `b` — vendored 3rd-party HTML parser |
| `config/` framework noise (16) | `app, auth, broadcasting, cache, cors, database, filesystems, hashing, logging, mail, queue, sanctum, services, session, view, secrets` | LOW | `b` — standard Laravel framework configs, excluded by design; the *business* configs (`payment, paypal, payeer, nxpanel, youtube, temp_toggle`) **are** in the graph |
| `public/js` vendored frontend (18) | `jquery*.js` (10), `particles.min.js, video.min.js, duotone.min.js, duotone2.min.js, allfontawv6.min.js, courses_plugin.js, pushe-sw.js, headernew.js, wallet.js` | LOW | `b` — excluded as vendored assets |
| `tests/*.php` root duplicates (20) | `AcknowledgementTest, AiResponderTest, ControlRoomTest, PlaybookAssemblerTest, RoleResolverTest, TextStatsTest, ...` | LOW | `b` — verified **byte-identical** to `tests/Unit/Ai/*`; duplicates only |
| `tests/Browser/` Dusk skeleton (3) | `ExampleTest, Pages/HomePage, Pages/Page` (+ `DuskTestCase`) | LOW | `b` — browser test skeleton, no logic |
| `database/manual_sql/*.sql` (8), `database/manual/*.sql` (1), `typa_root/schema.sql` (1), `typa_root/migrations/*.sql` (1) | 11 SQL files | **MED** | `c` — tree-sitter has **no SQL parser**; all 11 confirmed in `stat-index.json` (indexed) but produce zero AST nodes. None gitignored. SQL is the *sole* schema source for `bnpl_gateways`, `bnpl_charge_links` and the analytics/push tables (files literally say "پروژه migrate ندارد"); 3 others have migration twins |
| gitignore-driven misses | 0 | — | `git check-ignore` over all 88 ⇒ **none** |
| dangling/symlink misses | 0 | — | see (f) below |

---

### (b) Per-top-dir node count (from graph.json, via `source_file`)

| topdir | nodes | topdir | nodes |
|---|---:|---|---:|
| app | 2403 | docs | 39 |
| tests | 507 | docker | 26 |
| resources | 298 | package.json | 26 |
| *(no source_file)* | 127 | config | 6 |
| public | 114 | routes | 5 |
| typa_root | 101 | diagnose.js / test_mcp_mysql.js | 4 / 3 |
| database | 87 | webpack.mix.js / bootstrap / server.php / docker-compose*.yml / .styleci.yml | 1–2 |
| composer.json | 60 | **TOTAL** | **3813** |

(127 `(no_file)` nodes = hyperedge/community/method artifacts; `composer.json`×60 / `package.json`×26 = dependency-module nodes, not coverage.)

Internal coverage sanity: `app/Models` 53/53, `app/Services` 83/83, `app/Console` 20/20, `app/Bnpl` 6/6, `app/MadeLine` 1/1, `app/old_Jobs` 1/1, `app/Http` 99/108 (the 9 missing = the dead controllers + simple_html_dom, all deliberate).

**Strongest check:** of the 674 files graphify indexed, only **14** produced no nodes — and **all 14 are non-code** (11 SQL + `particlesjs-config.json`, `centrifugo/config.json`, `artisan` stub). **Zero code files (.php/.js/.css/.vue/.blade) were indexed but produced no nodes.**

---

### (c) Direct answers to specific questions

| Question | Answer |
|---|---|
| Did `typa_root` get into the graph? | **YES** — 39 files / 101 nodes: `lib/*` (db, jwt, sign, zibal, entitlements, stores/*), `public/api/v1/**` (pay/*, catalog, redeem, verify, themes…), `public/panel_1d3b…/**` (13 files), `tools/generate_keys.php`, `config.php` |
| Did `database/manual_sql/*.sql` (pgw_tables, bnpl, customrequests, analytics) get in? | **NO** — all 11 `.sql` indexed but unparseable (no tree-sitter SQL). Schema-guide gap only; consuming PHP is fully in graph |
| Did `public/js` app scripts get in? | **YES** — `sell.js`, `buy.js`, `push2026.js` all in graph, plus `sellen/buyen/sell2026/uc1/uc2/login_hamster/photoupload2026/…` |
| Did `config/*.php` get in? | **PARTIAL by design** — 6/22 in graph (the business ones: `payment, paypal, payeer, nxpanel, youtube, temp_toggle`); 16 standard-framework configs excluded intentionally |
| Did tests get in? | **MOSTLY** — 52 in graph (`tests/Unit`, `tests/Feature`, helpers); only root-level byte-identical duplicates + Dusk skeleton excluded |

---

### (d) Graph files present but absent on disk

**0.** All 234 graph-only paths verified to exist on disk. (They were simply outside my 514-file business inventory — `resources/` views, `docker/`, `docs/`, root tool scripts.) **No dangling/deleted nodes in the graph.**

---

### (e) Verdict

**The graph is COMPLETE for executable business-logic code.** Every code file graphify touched produced nodes; the 88 on-disk misses decompose to 77 deliberate, verified `.graphifyignore` exclusions (vendored libs, zero-route controllers, standard framework configs, vendored frontend assets, byte-identical duplicate tests) and 0 gitignore/dangling/symlink losses.

**Concrete gaps (highest severity first):**
1. **MED — 11 SQL schema files** are not in the graph (tree-sitter parser gap, not a filter). All are DDL/index/config-rows, not executable logic. `2026_bnpl_gateways.sql`, `2026_bnpl_charge_links.sql`, `2026_analytics_push.sql` are the *only* schema source for those tables (no migration twin) — the app code consuming them (`app/Bnpl/*`, analytics services) **is** captured, so the logic graph is intact; the schema *contract* is missing.
2. **LOW — dead controllers / vendored libs / dup tests / framework configs** excluded by boundary. If you want the graph to answer "does `hamsterkeyController` exist anywhere," it's invisible — but it has no routes and no behavior.
3. **Note:** `public/tp_5f89e07d69e42f59fb8f76706165 → /var/www/pubg-sell.ir/typa_root/public` is a **dangling symlink** (target outside worktree). No content lost — `typa_root` was crawled directly — but this symlink fools naive crawlers (this one didn't chase it).

If the ground truth is "every business-logic-bearing file," the graph passes with one MED caveat: the 11 SQL files should be represented (as schema nodes or an explicit document) if you want the data-layer contract covered. Nothing else is missing.
