# Subagent report `ses_f32ecacf1ffekEo1fyuDDGwVLS`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 1) (@explore subagent)
- started: 2026-09-23T07:03:10Z
- messages: 21
- tokens in/out/reasoning: 353531/36921/3108

---

Extraction pass complete. All G1–G26 [x], gate 796 green (HEAD `0587f4f5`). Drilled into report #27 + port-guide queue #7 and found a fresh, un-covered, currently-broken lane.

---

**NEXT GOAL: G27 — Rewire the G18 AI control-room UC lane off the dropped `ucs` table onto clean `uc_orders`.**

**Verbatim clause:** North-star "run the SAME app with REFACTORED codes" (north-star-1/senior-rules §"مفاهیم اصلی": refactored code must stay behavior-identical). The AI control room (Telegram admin bot) is part of the app; its UC actions must work after the L12 table swap.

**Why it's uncovered:** G18 ported `AdminActionExecutor`/`AdminGroupCommand`/`AdminLookup`/`DmFacts` byte-close, but its acceptance (byte-close proof + ART green) never exercised them against the clean schema — zero tests reference `AdminAction` (`grep -rln "AdminAction" tests/` → none). No G1–G26 remapped this lane's DB access. Senior-tester P2 #27 (`uc_orders.priceend` absent) and port-guide queue #7 ("clean ucs/uc_orders priceend") are both still open.

**Concrete defect (file:line):** `ucs` is a dead table dropped at L12 (confirmed: no `Schema::create('ucs'` in any canonical migration; `CourseUcController` guards it with `Schema::hasTable('ucs')`). Yet the G18 control room still queries it, try/catch → soft-fail, so on the clean app every UC action silently no-ops:
- `AdminActionExecutor.php:628/655/669/680` — `refund_uc` preview/exec always "سفارشِ یوسی با این شماره پیدا نشد"; claim update writes to a nonexistent table
- `AdminGroupCommand.php:273` — refund_uc always "پیدا نشد"
- `AdminLookup.php:91` — UC order lookup always empty
- `DmFacts.php:291` — "سفارشهای یوسیِ شما" section always empty

Money-movement lane (wallet refund), dead-on-arrival on the refactored app.

**Success criteria:**
1. `grep "DB::table('ucs')" app/` → zero hits (only `FinanceReport` report-mapping and the `Schema::hasTable` guard lanes remain).
2. `refund_uc` works end-to-end: resolve `Clean\UcOrder` by id (charge_status, amount_paid, user), atomic claim flip, refund via `BotPay::refundWallet`, idempotent re-run.
3. `AdminLookup`/`DmFacts` UC sections render from clean `uc_orders` with equivalent labels.
4. Hermetic tests seeding `Clean\UcOrder` prove the flow on the clean connection (RED today → GREEN), matching port-guide queue #7's priceend resolution (`amount_paid`, no live MySQL).
5. No deploy/live/operator secrets; parity preserved.

Ruled out this pass as weaker/legacy-identical or blocked: #15/#16 (byte-identical legacy routes), #18 TLS (config-gate precedent exists from G6, but less severe), #24/#25/#26/#28/#29/#30/#31/#32 (out-of-contract or ops-gated).

Read-only pass — no files modified.
