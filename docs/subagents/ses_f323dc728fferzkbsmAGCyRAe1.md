# Subagent report `ses_f323dc728fferzkbsmAGCyRAe1`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 1) (@explore subagent)
- started: 2026-09-23T10:14:12Z
- messages: 17
- tokens in/out/reasoning: 423740/31595/123

---

All verification is complete. The sweep evidence is conclusive — here is the extraction deliverable.

---

## Objective
Run extraction PASS 1 (fresh counter) on `/home/me/Documents/projects/pubg-sell.ir`: identify the next dynamic, verbatim-backed, not-yet-satisfied goal beyond G1–G28 (current gate **801 passed / 4 skipped / 0 failures**), or honestly return "NO OTHER GOAL" with sweep evidence. Read-only.

## Important Details

### Goal 1 — NEXT GOAL (returned): "Rewire the G18 Telegram observation/backfill lane off dropped `telgroups`/`buys`/`clashes`" (G29-class)
- **RED (provable, hermetic):**
  - `app/Console/Commands/AiBotBackfill.php:39,43` — `DB::table('telgroups')->...->pluck('idgroup')` executes **without any try/catch** → `QueryException` → `php artisan ai:bot-backfill --limit=1` **hard-crashes** on clean schema (`:73` same, unguarded).
  - `app/Console/Commands/AiPoll.php:34,41,42` → `TelegramObserver::poll()`, `TelegramIngest::poll()`, `AiDrafter::run()` — every path fail-opens to **0 groups / 0 drafts** (dead lane, silent).
- `app/Services/TelegramIngest.php:77` (`telgroups`), `:176` (`buys`), `:179` (`clashes`) — try/catch fail-open → poll always returns `['groups'=>0,'new'=>0]`; `roleMap()` unrolls to empty on clean schema.
- `app/Services/TelegramObserver.php:135,165` + `app/Services/TelegramBackfill.php:66,88,207,278` — fail-open; coderow map empty.
- `app/Services/AiDrafter.php:131,145` — `buys`; `isDedicated()` returns `true` on exception → **never any draft** on clean schema.
- **GREEN:** apply the exact, already-sanctioned mapping G28 recorded in the rewired files (`telgroups → Clean\BotGroupChat`: `idgroup→chat_id`, `coderow→code_row`, `ended 'no'→false`; `buys → Clean\Purchase`; `clashes → Clean\Listing` — see `ControlRoom.php:806,822`, `BotGroupFlow.php:227,271`, `OrderFacts.php:43`, `BridgeService.php:57`, `BotDedicated.php:96`, `AdminGroupCommand.php:107`, `RoleLabeler.php:33`, `BotIngest.php:78`, `GroupSampler.php:76`). New hermetic RED→GREEN guard tests (AiSupportControlRoomTest / AiControlRoomTablesRewireTest pattern): `ai:bot-backfill` reaches "nothing left" without crash; `ai:poll` with AI disabled exits cleanly; `grep -rn "DB::table('(telgroups|buys|clashes)')" app/` → zero. Full 801/4/0 upward-only, `php -l` clean.
- **Why not covered:** `git show --stat d4611c29` (G28) touches **only** `app/Services/Ai/*` (15 files) + tests/docs. The 8 files above (all ported in G18 commit `976101fa`) are untouched; their only canonical-table absence is proven (`database/migrations/` contains **no** `telgroups`/`buys`/`clashes` `Schema::create`). G18 criteria demanded this command set work; the north-star verbatim (2026-09-22 "run the same app with refactored codes again") makes the lane's silence a parity defect, not cosmetic.
- **Actionable now:** in-repo, hermetic, no deploy / no live / no MySQL / no secrets. Commit + push; update BACKLOG/CHANGELOG_AI/SESSION_STATE per protocol.

### Goal 2 candidate (ledger only, NOT returned): P3 — `env()` outside config (config:cache hazard, report #32 "do not skip")
Live at `walletController.php:67,99` (`WALLET_ADMIN_AUTH_KEY`), `EnsureAdmin.php:77` (`WC_ADMIN_ID`), `WcAdminController.php:26`, `MadeLineProto.php:57-61`, `AiAssist.php:77`, `AiHealthcheck.php:140`, `AiBotBackfill.php:32`, `AiPurgeDownAlerts.php:44`, `BotGroupFlow.php:64,80,330,394,442`, `AdPoster.php:181`. Not covered by any closed goal. Weaker priority than Goal 1; pick for PASS 2 if Goal 1 completes.

### Candidates swept / ruled (evidence)
- #15 `setarchiveuc/18EknSq297X66St13e0n` anonymous bulk-archive (`routes/web.php:235-249`, literal token in URI) — **legacy-identical** (live has the same); precedence #14 ruled blocked. Recorded as operator security-surface, not a goal.
- #18 `Http::withoutVerifying()` — `PaymentService.php:144,199` (G17-rewritten, intentional for blue-pay), `SmsService.php:157`, `KycGatewayService.php` (documents unifying legacy transports), `translate*Controller.php` (faithful CURLOPT_SSL_VERIFYHOST-off port). Legacy-compat/deliberate → ruled.
- #19 migrate-guard only blocks `admin_madeline` (`AppServiceProvider.php:44-60`) — deliberate operator-gated RED LINE → ruled.
- #22 unbounded `->get()` — **0 matches** in `app/Http/Controllers/` and `app/Services/` → already swept/covered.
- #24 `/opt/courses` hardcode (`CourseController.php:48`) — out-of-contract (server artifact) → recorded.
- #28 seeder gating — **no `TRUNCATE`/`APP_ENV` matches** in `database/seeders/` → covered.
- #30 no `schedule()` in `Console/Kernel.php` — deploy-artifact (operator cron) → ruled.
- VerifyCsrfToken — only 1 exemption left (MadeLine webhook, tokenized via config) → covered.
- #31 (CI composer audit/route:list) and #26 (controller-level `/pay` parity tests) — **not re-verified this pass**; noted pending.

## Work State
### Completed
- Read `docs/verbatim.md`, `docs/verbatim-goals.md` (incl. lines 175+), `LEGACY_TO_CLEAN_PORT_GUIDE.md`, `BACKLOG.md`; verbatim 09-03/09-04/09-16 (partial).
- Located the 09-22 senior-tester report (main tree lacks it) at `.worktrees/sr-test-2026-09-22/docs/project_brain/reviews/2026-09-22-senior-tester-report.md`; baseline therein 753/4/0 @ f1a30d95 vs current 801/4/0.
- Verified git state: `main` @ `d4611c29` (G28), one uncommitted `M docs/verbatim-report.md`.
- Confirmed canonical 60-table list; `telgroups`/`buys`/`clashes`/`nx_ai_observed` absent.
- Proven: G28 scope (`app/Services/Ai/` only); leftover dropped-table refs in the 8 sibling G18 files; `ai:bot-backfill` crash path (unguarded) vs fail-open dead lanes elsewhere; G28-style mapping comments available as the mechanical fix map.
- Swept #15/#18/#19/#22/#24/#28/#30/#31-class candidates per above.

### Active
- None — extraction complete. (PASS 2 should verify #26/#31 and, if Goal 1 ships, pick up the P3 `env()` candidate.)

### Blocked
- None.

## Next Move
1. Confirm the goal with the operator the way this cycle requires: "**G29: Rewire G18 Telegram observation lane (`TelegramIngest`, `TelegramObserver`, `TelegramBackfill`, `AiDrafter`, `AiAssist`, `AiBotBackfill`, `AiPoll`, `AiBackfill`) off dropped `telgroups`/`buys`/`clashes` onto `Clean\BotGroupChat`/`Clean\Purchase`/`Clean\Listing`** (G28 fix map; grep-zero; hermetic RED→GREEN; 801/4/0)."
2. If unacceptable, fall back to the P3 `env()`-outside-config hardening (Goal 2 ledger) — else Pass 2 must keep sweeping.

## Relevant Files
- `docs/project_brain/BACKLOG.md`, `docs/verbatim-goals.md`, `docs/verbatim/2026-09-03…md`, `2026-09-04…md`, `2026-09-16…md`, `docs/project_brain/LEGACY_TO_CLEAN_PORT_GUIDE.md` — verbatim/ledger sources; G1–G28 rules; north star.
- `.worktrees/sr-test-2026-09-22/docs/project_brain/reviews/2026-09-22-senior-tester-report.md` — remaining findings map (#15–#32).
- `app/Console/Commands/AiBotBackfill.php` (crash), `AiPoll.php`, `AiBackfill.php`, `AiAssist.php` — ai:* commands with dropped-table refs.
- `app/Services/TelegramIngest.php`, `TelegramObserver.php`, `TelegramBackfill.php`, `AiDrafter.php` — dead-lane services.
- `app/Services/Ai/` (ControlRoom, BotGroupFlow, OrderFacts, BotDedicated, RoleLabeler, BridgeService, BotIngest, AdminGroupCommand, GroupSampler) — G28 rewired (mapping comments = fix map).
- `database/migrations/` — canonical 60 tables (no `telgroups`/`buys`/`clashes`).
- `app/Http/Controllers/walletController.php:67,99`, `app/Http/Middleware/EnsureAdmin.php:77`, `app/Http/Controllers/WcAdminController.php:26`, `routes/web.php:235-249` — P3/recorded candidates.
- `tests/Feature/AiControlRoomTablesRewireTest.php`, `AiControlRoomTablesRewireTestB.php`, `AiSupportControlRoomTest.php` — guard-test patterns to clone.
