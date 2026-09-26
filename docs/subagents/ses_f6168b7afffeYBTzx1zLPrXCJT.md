# Subagent report `ses_f6168b7afffeYBTzx1zLPrXCJT`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: M3 port AdGuard (redo) (@general subagent)
- started: 2026-09-14T06:25:09Z
- messages: 71
- tokens in/out/reasoning: 562606/86916/0

---

---

**Status:** DONE  
**Commit:** `a26cdac5` on branch `wave-m3-adguard`  
**Full suite:** `OK (587 tests, 3106 assertions)` — exit 0, base was 569 → +18

---

**Verdict-handling rule proven by `AdGuardParityTest` (18/80):**

| Scenario | Expected | Key assertion |
|---|---|---|
| no_image | `hold` before any model call | `httpCalls = 0` |
| hard contact_info (rule) | `reject` with normalized Persian-digit sample | `reasons[0]` contains `09123456789` |
| soft signal (e.g. @handle) | passes to model, **not** rule-rejected | model decides |
| model `[spam]` high, no dup | `decide` → `reject` | `flags = ['spam']`, `source = 'model'` |
| model `[spam]` low/medium confidence | `hold` (auto-approves are forbidden) | never approve/reject |
| model failure (500) | `hold` with `model_failed` | never approve/reject |
| rate limited (429) | `hold` with `rate_limited = true` | never approve/reject |
| missing/unmatched ack | `hold` with `bad_output` after 2 retries | `httpCalls = 2` |
| dup-claim inside `[spam]` reason | masked → `approve` + flag `dup_claim_masked` | `DUP_MASKABLE` stripping |
| `[adult]` with dup reason | **not maskable** → `reject` with `flags = ['adult']` | adult not in `DUP_MASKABLE` |
| classifyDuplicates: stolen | needs modelSays + strong + corroborates | image-hash alone → `weak` |
| classifyDuplicates: same_seller | needs corroboration (text_sim/name/price) | uncorroborated → `same_weak` |

---

**Narrowed seams (documented in test docblock):**
- `AdImageHash::mapDir()` — reads `config('ai.ads_img_map_dir')`; tests point it at a temp fixture dir
- `AdDedupe` DB reads — fail-open on default sqlite; pure core tested via direct arrays
- `AdApply` — queue selection + DB-only `ss='no'/'del'` effects; telegram/NextPanel/UserNotify omitted (unported)
- `AdReviewStore` — narrowed to 5 methods (`ensureTable/record/decode/tries/costSince`)
- `ClaudeSubscription` — Http:: facade; AiUsage ledger not ported; model fake via ack echo
