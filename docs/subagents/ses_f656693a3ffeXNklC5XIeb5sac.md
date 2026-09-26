# Subagent report `ses_f656693a3ffeXNklC5XIeb5sac`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6a64619fffeJWpQvQFB6uJ3dT`
- title: Build clean-vs-live operating gap inventory (@general subagent)
- started: 2026-09-13T11:49:01Z
- messages: 72
- tokens in/out/reasoning: 267694/46495/0

---

(a) **File**: `docs/analysis/graphify/OPERATING_GAP_INVENTORY.md` (written; read-only on both checkouts, app untouched).

(b) **Summary counts** (each «LIVE present | CLEAN present | verdict»):

| Artifact | LIVE | CLEAN | Verdict |
|---|---|---|---|
| Console command files | 19 | 1 | **18 GAP** |
| Schedule closures | 5 | 4 | **1 GAP** (+ both inert via `schedule_esegregrs` typo) |
| `Route::` defs (web+nxpanel) | 375 (250+125) | 223 | **160 route URIs GAP** |
| Controllers | 89 | 54 | **45 GAP** (+1 vendored lib) |
| Services (+Bnpl 6, +Support 3) | 83 | 50 | **74 GAP** (+9) |
| Views | 184 | 98 | **87 GAP** |
| Raw `public/*.php` | 21 | 2 | **19 GAP** |
| Config files | nxpanel, temp_toggle | — | **2 GAP** |
| Env keys (sampled) | AI_CONTROL_*/AI_BRIDGE_SECRET/NXPANEL_PREFIX/EHRAZ_TOKEN/MADELINE_HEALTH_* | absent | **6 GAP** keys |
| Middleware | 15 | 12 | **3 GAP** |
| Models | 53 | 91 | **4 GAP** (wc_*) + 1 customrequest + 5 RENAMED→P3 |
| Migrations for bnpl/customrequests/nx_online/wc_* | on-live (manual DDL) | NO | **4 GAP table-groups** |
| `typa_root/` (2nd PHP app) | 7-table | absent | **GAP** |

(c) **Top-10 gaps (proof lines)**:
1. NX admin panel — 125 routes disappear: `LIVE:routes/web.php:446` (`require nxpanel.php`); no `CLEAN:routes/nxpanel.php`.
2. UC staleness/refund money path — `LIVE:app/Console/Commands/UcCancelStale.php:23`, `LIVE:app/Services/UcStale.php:19–39` (DAYS=20, START_FROM 1405/05/14), `UcStaleCancel.php:76`.
3. Regprice callback `ANY /post/request/reg/payback` (CustomRequestController::payback) — absent; provider callback 404s.
4. AI webhook/bridge — `LIVE:web.php:30,33–34`; env secrets `AI_CONTROL_HOOK_SECRET` / `AI_BRIDGE_SECRET` absent from `.env.example`.
5. Bnpl — tables with NO clean migration (`bnpl_gateways/orders/charge_links`), writes via `LIVE:app/Bnpl/BnplGateway.php:181,222,240`.
6. WC2026 — `LIVE:web.php:37–49,53–64`; models `WcMatch.php:10`, WcPrediction, WcTeam, WcUserProfile; zero DDL in repo.
7. 18 artisan commands — production cron breaks (full signature table in §1a).
8. AI ads-review engine — 55 `app/Services/Ai/*` + `AdsAiReview`/`RegpriceAiReview`/`AiPoll` commands + `config('nxpanel.log_channel')` (`AdReviewStore.php:297`).
9. Kernel second `everyMinute` `check_code(false)` dropped — `LIVE:app/Console/Kernel.php:35–42`; latent because typo `schedule_esegregrs` (`LIVE:23`,`CLEAN:23`) inerts both.
10. `typa_root/` standalone app + `public/phpqrcode/*` (18 files) + raw legacy PHP pages absent in CLEAN.

(d) **Unverified**: absolute `php artisan route:list` expansion (docker container not running; protocol confines artisan; used source-text URI diff instead) — `route:count` untouched as instructed; `typa_root` nginx deployment binding; deeper `public/` asset drops (only top-2 levels + all .php enumerated); which cron lines actually invoke the 18 commands (server-side, `/var/www` off-limits); live-DB presence of wc_*/bnpl_*/customrequests (`live_admin_pubg_schema.sql` not present in either checkout); `/Ge518Qt…/MadeLine/SendMessage` get→any semantics; BotController webhook parity (tests not run per role).

Deliverable deliberately does not claim any action/fix — it is the inventory only.
