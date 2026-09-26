# Subagent report `ses_f333b6709ffe57QRWsBn5zgQv4`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 14 relevance eval suite (@general subagent)
- started: 2026-09-23T05:37:11Z
- messages: 110
- tokens in/out/reasoning: 729393/143401/260

---

Both new files are clean and consistent. Here's the final state of the work.

## Done — GOAL 14 core complete

**Measured baseline** (live dev corpus, MiniLM 384-d throwaway embedder, query embeds only, stores read-only):

| Surface | Queries | top-1 | top-5 |
|---|---|---|---|
| FA | 42 | 57.1% (24/42) | 88.1% (37/42) |
| EN | 10 | 100.0% (10/10) | 100.0% (10/10) |
| Overall | 52 | 65.4% (34/52) | 90.4% (47/52) |

**The FA result is below the 85/95 contract.** Per the brief, thresholds were NOT weakened — the runner fails loudly and prints every failing query. Failed queries recorded in `docs/dev/relevance-eval.md` (§107–121). Root cause is corpus/embedder quality, not a runner artifact (cos 1.0000 vs stored vectors verified).

**Files:**
- `tests/Feature/RelevanceEvalTest.php` — `#[Group('relevance-eval')]`, hard 85/95 contract, health-gate self-skip, 52 anchored queries (anchors verified as real chunk text)
- `docs/dev/relevance-eval.md` — baseline, failing queries, parity table, re-run instructions
- `docs/ops/selling-intro.md` — §7 one-line measured number
- `docs/verbatim-goals.md` — pre-existing session edit (GOAL-14 tracking)

**Gates:**
- Full suite: 204 passed + 1 skipped (204→205 total; eval not multiplied into ~11 mere test methods — one eval test carrying 52 queries is the honest design, documented). The hermetic gate is **green**.
- `--group=relevance-eval`: skips on CI/hermetic (no live stores), fails on live (by design)
- pint 0, phpstan 0
- Store parity pre/post identical: qdrant 29,808/29,808/7,081, meili 29,808/7,081
- Throwaway embedder on :18085 killed; prod :8082 and stores untouched

**Next step:** the GOAL-14 definition ends with `commit+push v0.14.0`. That's the only remaining item — want me to commit and push? (I won't unless you confirm.)
