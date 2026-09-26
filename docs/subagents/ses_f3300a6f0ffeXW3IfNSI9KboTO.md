# Subagent report `ses_f3300a6f0ffeXW3IfNSI9KboTO`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-23T06:41:21Z
- messages: 3
- tokens in/out/reasoning: 65897/467/0

---

Next goal: **GOAL 16 — Fix FA ranking via hybrid law-grouping rerank** (verbatim #2(b) good tests + #3 "proven end-to-end verified"; the product's core claim is unproven at ~60% top-1).

**Objective:** In `SearchLawAction`, merge per-store top-k results per-LAW before cross-store score merge (and add optional min-score law-pooling with pooled rerank) — implement the documented option-2/option-3 mechanisms on the EXISTING corpus; no re-embedding.

**Measurable success:** PROD surface re-measured with `LAWSEARCH_PROD_EVAL=1` (homely recorded, no isolated spawn — reuse the running :8082 jina sidecar): FA top-1 ≥ 85/95 on the same 52-query anchored set, thresholds never lowered; if thresholds can't be met honestly, record the improved number plus the new remaining failure surface. Suite ≥ 206 green, pint 0, phpstan 0, stores at truth 29,808/7,081, commit+push. Zero translations, zero new embeddings (red-line trivial).

**Why now:** Correct law = "outranks a stack of short regulations by recurring statute chunk mass" — a rank-aggregation change, independent of embedding. It's the veratim's claimed selling feature; the intro is already honest that relevance is the gap to close.
