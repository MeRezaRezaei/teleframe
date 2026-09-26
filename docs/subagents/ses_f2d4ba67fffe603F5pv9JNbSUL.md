# Subagent report `ses_f2d4ba67fffe603F5pv9JNbSUL`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Extract next mission run #3 (@general subagent)
- started: 2026-09-24T09:17:09Z
- messages: 16
- tokens in/out/reasoning: 96013/17426/0

---

**(A) — G18 — Admin "Martingale Runs" page joins the ledger family contract: schema-guard + honest unmigrated state (no-500)**

- **Verbatim slice**: "the app must be ready for production both back and front with the best practices and demo testing" (docs/verbatim-goals.md:201); secondary "so i can start taking porfit from it" (docs/verbatim.md:13).
- **Reality**: Three ledger surfaces degrade gracefully on unmigrated DB — `record()` guard (MartingaleRun.php:56), CLI (ListMartingaleRuns.php:21-24), dashboard card (MartingaleBotStatus.php:31). The admin runs page does NOT: `MartingaleRuns::render()` calls `latestRuns()` unguarded (app/Livewire/MartingaleRuns.php:19) and the filter blade runs an unguarded `distinct()->pluck('symbol')` (martingale-runs.blade.php:17) → QueryException 500 on `admin.martingale.runs` when the table is absent. Precedent test exists (MartingaleBotStatusTest.php:96 `Schema::drop` → assertOk).
- **Objective**: pre-guard `render()` (empty runs + honest "Run ledger not available — run php artisan migrate" note, no exception), skip the symbols dropdown on unmigrated; ≤3 files (component, blade, one feature test), single owner.
- **Success criteria**: Schema::drop test → page assertOk + note, no exception; seeded/empty-migrated states unchanged; demo (fixture + --live=coinex) exit 0; `--filter=Martingale` unchanged; full suite ≥105/7/5 baseline-only (0 new names); `.env`/`.env.example`/channels/flags/model/job zero-diff; no keys/orders; independent read-only verifier.
- **Mission plan**:
  - [ ] G18-W1 impl → [ ] G18-W2 independent verify.

Chosen over rejected candidates: probe (a)'s only real finding (family schema-guard inconsistency — 4-point PASS, 1 small wave). Rejected: (b) OFFLINE fallback already honest (explicit warning, source=demo), (c) both exchanges exercised live (84568 OMPFinex/83509 CoinEx), (d) demo criteria (a)-(e) self-asserted green. Files read: verbatim.md, enhanced-verbatim.md, verbatim-goals.md, swarm-ledger.md, dashboard + runs blades/views, MartingaleRuns/BotStatus/LivePriceFeed, MartingaleDemo/ListMartingaleRuns, LivePublicPriceFeed, MartingaleRun model, routes/web.php, BotStatusTest, extract-g16b-{1,2}.txt, status files.
