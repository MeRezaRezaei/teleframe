# Subagent report `ses_f32c17289ffeQOFnxbBk6cx1iJ`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 1) (@explore subagent)
- started: 2026-09-23T07:50:23Z
- messages: 12
- tokens in/out/reasoning: 209496/7423/3407

---

**NEXT GOAL: Rewire the G18-ported AI control-room lane off the 5 remaining dropped tables (buys/clashes/telgroups/cachelogs/sbpayments) onto canonical Clean equivalents — G27-class dead lanes, 58 unguarded refs**

**Verbatim slice:** 2026-09-22 north star — "the final goal is to run the same app with refactored codes again" (the refactored app must keep every legacy lane working on the clean 60-table schema). Same class as G27 ("G18-ported AI lane QUERIED A DROPPED TABLE"), which fixed only `ucs`.

**Why un-covered by G1–G27:** G27's criteria scoped ONLY `DB::table('ucs')` → zero (verified: satisfied). It never touched the other dropped tables. Sweep evidence (`git grep -n "DB::table('" app/Services/Ai/ | grep -v uc_orders`):
- `buys`: 21 refs (ActionExecutor 46/75/419/421/511/526/569/571/586, AdminLookup 63/79, BotContact 51/104, BotDedicated 39, BotSupport 2617, DmFacts 233, OrderFacts 45, RoleLabeler 59, AdminGroupCommand 298/304)
- `clashes`: 22 refs (AdminActionExecutor 96/99/131, AdminLookup 36, BotContact 41/112, BotSendTel 27/37/72, BotSupport 1015/1352/2618+…, DmAdEdit 75/211, DmFacts 83/247/280/500, OrderFacts 46, RoleLabeler 63)
- `telgroups`: 12 refs (BotGroupFlow 226/269, BotIngest 82, BridgeService 56, ControlRoom 803/807/818, GroupSampler 75, OrderFacts 39/57, RoleLabeler 30/45, AdminGroupCommand 104)
- `cachelogs`: 2 (DmFacts 219/319); `sbpayments`: 1 (BotPay 194)
- All 5 tables: **zero** `Schema::create` in `database/migrations/`, **zero** runtime `Schema::create`/hasTable guards → every ad/order/group lookup is `"خطای دیتابیس"`/empty on clean schema. Reachable via routed `POST /noscrf/ai/tg-hook/{secret}` → `BotSupport::handleDm`, `ai:*` commands (AiAssist/AiLabelRoles/AiPoll/…) → `AdminLookup`/`DmFacts`/`AdminGroupCommand`/`BotPay`. Tests current (21 pass: AiSupportControlRoom/AiControlRoomUcRewire/BotWebhookSecret) exercise ControlRoom/bridge/hook only — none touch these paths → dead lanes unproven, exactly G27's pre-fix state.

**Success criteria:** (1) `grep "DB::table('buys'\|'clashes'\|'telgroups'\|'cachelogs'\|'sbpayments')" app/Services/Ai/` → zero; rewritten onto Clean `Purchase`/`Listing`/`BotGroupChat`/`WalletTransaction`/`SBPayment` with `class_exists` seams where legacy-harness tests need them, byte-close output messages; (2) new hermetic RED→GREEN tests on clean schema proving ad-lookup, order-facts, group-flow, dm-facts, and refund paths resolve (pattern: AiControlRoomUcRewireTest); (3) full gate **801 passed / 4 skipped / 0 failures** upward-only (CI enforces), `php -l` clean; (4) commit + push `main`; BACKLOG/guide/SESSION_STATE/CHANGELOG_AI updated. No deploy/live/MySQL/secrets.
