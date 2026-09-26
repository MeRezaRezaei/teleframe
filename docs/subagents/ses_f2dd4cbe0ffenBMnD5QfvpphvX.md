# Subagent report `ses_f2dd4cbe0ffenBMnD5QfvpphvX`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dd50807ffe41T4q4K5lwR3Lq`
- title: Child A: eval harness recon (@explore subagent)
- started: 2026-09-24T06:47:21Z
- messages: 7
- tokens in/out/reasoning: 103955/3970/0

---

Recon complete. All reads done, nothing modified. Findings:

**1. Re-embed command** — the doc has **no artisan re-embed block**; the eval doc is query-only. The re-embed entry point in code (referenced by GOAL 38's plan, which says "flip `chunking.strategy=statute-aware` … re-chunk 29,808 from truth, re-embed into live stores via the ONE existing stream") is `php artisan law:embed --refresh` (`app/Console/Commands/LawEmbedCommand.php`; guard message: "Re-run law:embed under the matching model"), plus store fan-out `php artisan law:ingest:all --index` / `law:index-en`.

**2. Eval run commands** (exact, from doc §Re-run instructions + Gates):
- DEV: `php artisan test --group=relevance-eval` (384-d MiniLM sidecar `http://127.0.0.1:18085`; skips if down)
- PROD: `LAWSEARCH_PROD_EVAL=1 php artisan test --group=relevance-eval` (jina `http://127.0.0.1:8082`, qdrant `law_chunks` 1024-d, EN not exercised)
- kernel-30 uses the **same runners** — kernel-30 is a subset of the 42, no separate command. A/B flags: `LAWSEARCH_RANK_MODE=plain` (default `grouped`), grid via `LAWSEARCH_POOL_MIN_SCORE` / `LAWSEARCH_POOL_SCROLL_K` (defaults 0.0 / 8).

**3. Anchor set paths** — no separate files. Canonical curated list: `docs/dev/relevance-eval.md`; code arrays `faQueries()` (42 FA) / `enQueries()` (10 EN) in `tests/Feature/RelevanceEvalTest.php` (kept in sync); PROD runner `tests/Feature/RelevanceProdEvalTest.php` reuses `RelevanceEvalTest::faQueries()`. Kernel-30 = the 30 FA anchors whose expected law ∈ {civil-code, civil-procedure, commercial-code, labor, penal-code, penal-code-1392} — derived, not stored.

**4. Gate thresholds** — in test: `min_top1 = 0.85`, `min_top5 = 0.95` ("top-1 ≥ 85% / top-5 ≥ 95%"). Abs counts quoted only in `docs/verbatim-goals.md` (NOT the eval doc): GOAL 19 — "needs ≥25.5 t1 AND ≥28.5 t5"; GOAL 37 PROBE-VERDICT — "Gates need ≥25.5 (85%) and ≥28.5 (95%)".

**5. Env/config** — `LAWSEARCH_PROD_EVAL=1`; `LAWSEARCH_RANK_MODE`; `LAWSEARCH_POOL_MIN_SCORE`, `LAWSEARCH_POOL_SCROLL_K`; `CHUNK_STRATEGY` (`plain|statute-aware`), `CHUNK_LEAD_IN`; test-hardcoded: `EMBEDDER` `:18085` (MiniLM, 384-d) / `:8082` (jina-v5, 1024-d), Qdrant `:6340`, Meili `localhost:7700`, truth DB `/home/me/Documents/projects/law/database/database.sqlite`. RED LINE: one stream, `OMP_NUM_THREADS≤4`, `EMBEDDER_THREADS≤4`, bf16, stores read-only.
