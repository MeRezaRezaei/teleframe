# Subagent report `ses_f2df2cb3affeh9kQCsusKf4Tp2`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e084ee9ffeCecyycvNRQnGHa`
- title: Audit missing legacy controllers (@general subagent)
- started: 2026-09-24T06:14:35Z
- messages: 29
- tokens in/out/reasoning: 70001/13788/0

---

Report: `/tmp/codeg-acp/1585-6ba8c4f0/g62-analysis/section-missing-ctrl.md`

Key discovery: the 4 "controllers" are static `App\Services\Ai` classes that only *lived* in `Http/Controllers`; the live legacy copies were `app/Services/Ai/*` (imported by `AiControlWebhook`, route `/noscrf/ai/tg-hook/{secret}`, and NX `BotOversightController`). The main tree retains the same Services/Ai path, live classes, and routes — plus a new parallel rebuild `app/Services/Bot/BotSupportService.php` + `BotController` at `/bot/webhook`.

Per file (all counts are per file; 0 DROPPED — every public method maps):
- **BotSupport.php** — 19 methods: 19 MOVED (→ `app/Services/Ai/BotSupport.php`, G28-evolved + `priceIntent`; rebuilt too in Services/Bot) · 0 DROPPED · **0 MISSING**. The Http copy itself was a stale duplicate (nothing imports `App\Http\Controllers\BotSupport`).
- **AdminAction.php** — 4 methods: 4 MOVED (→ `app/Services/Ai/AdminAction.php`, byte-identical) · 0 · **0 MISSING**.
- **AdminActionExecutor.php** — 3 public methods: 3 MOVED (→ `app/Services/Ai/AdminActionExecutor.php`, G28 clean-model renames only) · 0 · **0 MISSING**.
- **ReceiptPick.php** — 7 methods: 7 MOVED (→ `app/Services/Ai/ReceiptPick.php`, byte-identical) · 0 · **0 MISSING**.

MISSING list: **none** — every legacy-reachable method has a main-tree equivalent at the same Services path and/or the new Services/Bot bot facade.
