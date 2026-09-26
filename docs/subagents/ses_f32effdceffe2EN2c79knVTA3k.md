# Subagent report `ses_f32effdceffe2EN2c79knVTA3k`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 17 pooling floor rerank (@general subagent)
- started: 2026-09-23T06:59:33Z
- messages: 65
- tokens in/out/reasoning: 289744/70211/145

---

All gates complete. Final report:

## GOAL 17 — complete, honest verdict

**Shipped** (config-gated, now ON): pooled knowledge-rerank in `SearchLawAction` — step-5 candidate drop-out under a positive floor + defensive `scroll_k` slice in `poolBuckets`; defaults `min_score=0.0` / `scroll_k=8` in `config/lawsearch.php`.

**Hermetic TDD:** 5 new tests in `LawRankModeTest` (floor gates whole law, scroll promotes below-floor statute, scroll bound vs over-return, grouped/plain neutrality) → 217 tests, 215 pass, **0 fail**, 2 skips; pinned pooling off in the two tests that assert exact call counts/surfaces (`SearchResilienceTest`, `EnSearchSurfaceTest`).

**Measurement** (authoritative `LAWSEARCH_PROD_EVAL=1 --group=relevance-eval`, 42 anchors, jina 1024-d, read-only): grouped 76.2/92.9 → grouped+pooling **76.2 / 97.6** — top-5 leg ≥95 **met** (39→41), top-1 still 76.2 (<85). Grid: floor falsified on this surface (0.40→73.8, 0.60→64.3; وقف correct chunks at 0.220, wrong families at 0.63–0.71); `scroll_k=8` is the saturation point (16/32 identical).

**Residual isolation:** 1 top-5 fail (#5 بیع از روی نمونه, corpus-chunking ceiling); 9 top-1 misses listed. Parity re-verified (29,808/29,808/7,081/29,808/7,081), stores untouched.

**Docs:** `relevance-eval.md` +GOAL 17 section (grid, verdict, residual table, gate note); `selling-intro.md` top-5 contract met — top-1 stays unquoted.

**Gate:** `php artisan test` ✅ (0 fail); `pint --test` ✅; `phpstan` ✅ 0 errors; `relevance-eval` still fails loudly on top-1 (threshold never weakened) — by design. Leftover tuning proxy on :8123 (throwaway, /tmp).
