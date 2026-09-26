# Subagent report `ses_f3b91722cffeNTQUBlGZOXE8Si`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G5 senior-tester report (nested) (@general subagent)
- started: 2026-09-21T14:46:14Z
- messages: 8
- tokens in/out/reasoning: 65334/7887/0

---

Baseline: **740 passed / 4 skipped / 0 failures** (166s; phpunit alt-count 744/0).

**Top-5:**
1. **P0** — All 33 `wc2026.*` routes 500: views absent on `main` (`routes/web.php:25-58`; `git ls-tree HEAD -- resources/views` empty; exist only on `wave-m5-wc2026`).
2. **P0** — 10 routes → purged controller methods (500 `Method not found`): `connect`, `newsState`, `sendaccount(s)`, `postraisi`, `findnamekhoob`, `applyDiscount`, `promotionCallback`, `PaymentController@process`.
3. **P0** — Anonymous admin surface: `pubgdomin` is domain-filter only; `getLoginLink` leaks any user's hash+id, wallet adminchange/giftchargeall, MadeLine `After_Deal`, all CSRF-exempt (`VerifyCsrfToken.php:14-38`).
4. **P1** — `routes/web.php:484` routes missing `authuserMiddleware` class (LSP-confirmed).
5. **P1** — Login throttle dropped: dup POST `loginuser` — throttled:291 dead, unthrottled:313 wins.

**Severity totals: P0=4, P1=8, P2=10, P3=11.**

Report: `docs/project_brain/reviews/2026-09-21-senior-tester-report.md` (top-10 queue + full findings, evidence, classification; only file written). STATUS appended.
