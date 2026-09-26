# Subagent report `ses_f3861b23fffeejKprD948aB5et`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Cross-product design doc (@general subagent)
- started: 2026-09-22T05:37:15Z
- messages: 23
- tokens in/out/reasoning: 72968/20737/0

---

Design doc delivered: `docs/research/12_cross_product_design.md` (read-only; no code touched).

**Results:** 24 sections inventoried, 34 relations mapped → **3 MISSING (R18 facts/psych→exam prioritization, R21 token economy, R24 darsname trigger), 7 STUBBED (incl. R4 book→exam first-course heuristic), 5 BROKEN (R7 question search index, R14 option-letter decode, R15 SURRENDER, R28 course↔semester, R30 telemetry attribution)**.

**Top relations:** R4 book→exam spine (no direct FK; only first-course heuristic), R14/R15 answer-integrity seams, R18 personalization of practice. Flagship flow is genuinely end-to-end today — OCR→book→exam→review→report — but two inner dots are lying: exam answers mis-decode in reports, and the physics-weighted recovery sorter (`ReviewCalculatorService::generateQueueForUser`) has zero callers. "Book token" is not a currency — verified no spend/gate model exists; the only token is the JWT seam. Backlog: 6 P0, 5 P1, 6 P2, each with owner files + a test idea; every P0 fixes wrong data first.
