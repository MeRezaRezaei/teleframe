# Subagent report `ses_f32ff8cf5ffebG7tm2lawNRfSS`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 16 hybrid law-grouping rerank (@general subagent)
- started: 2026-09-23T06:42:33Z
- messages: 51
- tokens in/out/reasoning: 216504/39404/479

---

**GOAL 16 done — hybrid per-LAW grouping rerank.** `SearchLawAction` now buckets each store's top-k BY `law_slug`, ranks law groups by summed top-3 member mass (best-score tiebreak), flattens back to chunks; dedup keeps the highest-scoring cross-store occurrence. Ranked by mass because the measured failure surface is precisely "a statute recurring 3-5× in top-5 losing to one marginally-higher regulation" — best-member alone can't fix that; the bounded top-3 window stops one strong chunk from being swamped by a deep weak stack. Pure read-side: zero store writes.

- **Config:** `lawsearch.search.rank_mode = grouped|plain` (default grouped) + option-3 `pooling.{min_score, scroll_k}` (off by default) with law_slug-scroll pooled rerank — `config/lawsearch.php:87-106`.
- **Hermetic delta:** +6 tests (`tests/Feature/LawRankModeTest.php`): statute-mass-vs-single-reg, plain preserved, cross-store hash dedup, default-grouped, min-score floor, scroll rerank via `law_slug` filter. 212 total (was 206): 210 pass, 0 fail, 2 group-skips.
- **PROD (jina 1024, 42 anchors, live stores):**

| Mode | top-1 | top-5 |
|---|---|---|
| plain (fresh, reproduced GOAL 15) | 59.5% (25/42) | 88.1% (37/42) |
| grouped (default) | **76.2% (32/42)** | **92.9% (39/42)** |
| delta | **+16.7pp (+7)** | **+4.8pp (+2)** |

Dev grouped-vs-plain NOT measurable: :18085 MiniLM sidecar down, RED LINE forbids spawn (dev baseline stays recorded GOAL 14).
- **Verdict: NOT met** (gate failed loudly, threshold kept). Residual grouped failures (relevance-eval.md §244-280): top-5 ×3 incl. 2 grouped regressions (قرارداد خصوصی, بودجه ۱۳۹۶ — mass herded the wrong recurrent family into top-5), and 7 top-1 misses (ترکه/معاملات تجاری/وقف lose to a 3-4× wrong family). Pooling floor is the designed lever; chunking remains the ceiling.
- **Docs:** selling-intro.md:102-115; relevance-eval.md:221-280 (tables, verdict, residual surface).
- **Parity pre/post:** 29,808 / 29,808 / 7,081 / 29,808 / 7,081 — identical.
- **Gates:** full `php artisan test` 212 (210 pass, 0 fail, 2 relevance-eval skips); `--group=relevance-eval` measured above (fails by design, below contract); pint clean; phpstan 0. Uncommitted (repo rule: no commit unless asked).
