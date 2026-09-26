# Subagent report `ses_f330d423affeOkJieeERl2HMMW`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 15 prod relevance measurement (@general subagent)
- started: 2026-09-23T06:27:35Z
- messages: 44
- tokens in/out/reasoning: 42383/40457/0

---

All gates green. Report:

**Baseline reproduction:** SKIPPED, not reproduced — the dev gate hardcodes the 384-d MiniLM sidecar (`:18085`), which is down; RED LINE forbids spawning a second embedder, so GOAL 14's recorded baseline (FA 57.1/88.1) stands as-recorded, unfresh.

**PROD measured (42 FA, jina 1024-d → `law_chunks`):**

| Surface | top-1 | top-5 |
|---|---|---|
| FA dev (MiniLM 384-d) | 57.1% (24/42) | 88.1% (37/42) |
| FA PROD (`law_chunks`) | 59.5% (25/42) | 88.1% (37/42) |
| EN dev (`law_chunks_en_384`) | 100% (10/10) | 100% (10/10) |

**Verdict: NOT met** (59.5 < 85, 88.1 < 95) → recorded honestly, threshold untouched. EN was not re-measurable live (`law_chunks_en_384` is 384-d; its embedder is down; RED LINE forbids spawn) — recorded 100% baseline stands, surface unmodified.

**Added:** selling-intro §7 (`docs/ops/selling-intro.md:105-108`) — corrected the now-disproven "needs a stronger embedder" claim (prod jina ≈ dev MiniLM); NO prod FA selling number added. Eval doc (`docs/dev/relevance-eval.md:135` PROD table, `:192` failure analysis) — prod-vs-dev table, every failing query (5 top-5 + 12 top-1, listed), re-run instructions (`:238`).

**Failure-surface (3 next-cycle facts):**
- Chunking granularity, not embedding strength: dotic regulations/آییننامه artifacts outrank statute chunks on concept queries; jina rearranges but doesn't solve (prod 59.5 ≈ dev 57.1).
- Hybrid top-k **law-grouping** option: group per-law before cross-store score merge (`SearchLawAction`), so recurring statute chunks win as a family.
- **Min-score law-pooling**: floor the merge, count per-law chunk mass in top-N, pooled rerank via `law_slug` scroll.

**Parity pre/post:** law_chunks 29,808/29,808; law_chunks_384 29,808/29,808; law_chunks_en_384 7,081/7,081; meili law_chunks 29,808, law_index_en 7,081. Embedder `/health`: `{"status":"ok","model":"jinaai/jina-embeddings-v5-text-small","loaded":true}`; verified 1024-d output.

**Gates:** `--group=relevance-eval` → 2 skipped (dev: MiniLM down; prod: flag unset) — covers dev FA+EN + prod FA; `php artisan test` full → 206 tests, 204 passed, 2 skipped, 0 failures; `pint --test` ✓; `phpstan` 0 errors.
