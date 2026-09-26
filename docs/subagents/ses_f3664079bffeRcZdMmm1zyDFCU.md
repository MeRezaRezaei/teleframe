# Subagent report `ses_f3664079bffeRcZdMmm1zyDFCU`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36688cdaffelWda67OCPXjB70`
- title: Area E parity + data layer audit (@general subagent)
- started: 2026-09-22T14:53:57Z
- messages: 24
- tokens in/out/reasoning: 91953/25884/950

---

Report written to `.worktrees/sr-test-2026-09-22/docs/project_brain/reviews/raw-2026-09-22-sr-test/E-parity-datalayer.md`.

**Parity suite (real runs):** `--filter=Parity` → **366 passed / 2 skipped / 0 failures, EXIT 0, 109.86s** (46 classes). Individual: LegacyBlock 3/0, Admin 23+2skip, Hamster 11/0, SeederParity+DemoSeeder 7/0, CleanBootSmoke 1/0 — all EXIT 0 (individual filters are strict subsets of the combined run).

**Severity counts:** P0=0, P1=2, P2=4, P3=3.

**Top findings one line each:**
- P1: paystep 250-تومان mediator fee + card-to-card popup has zero refactored coverage (source external, BLOCKED).
- P1: universal `^09` phone-normalize feature (7 legacy files) unported/uncovered (sources BLOCKED).
- P2: NX admin panel (62 views/31 ctrls) uncovered — out-of-contract, owner named.
- P2: `payController`/`PaymentController` HTTP surface covered only indirectly (service-level parity).
- P2: `uc_orders.priceend` missing — future UcStale refund would be 0.
- P2: seeders not APP_ENV-gated; only DB-name guard (`admin_madeline`) protects; `WcTeamsAndMatchesSeeder` TRUNCATEs wc tables; DatabaseSeeder known-default admin password (plaintext = legacy parity).
- P3: DemoSeeder bot_offers `game` always coerces to `Pubg` (array_search vs pure enum → false → from(false)=0); P3: `youtube_access_tokens` unmapped in clean; P3: `payers`/`payeerpays` guarded no-ops not assert-locked.

**G18 note:** AI control-room/bridge is IN PROGRESS in main tree (wave 18) — recorded, not flagged. Hermeticity confirmed (per-PID sqlite + transactions, no MySQL, all HTTP stubbed via Http::fake — no live network). G13/G15/G16/G17 claims spot-checked and verified.
