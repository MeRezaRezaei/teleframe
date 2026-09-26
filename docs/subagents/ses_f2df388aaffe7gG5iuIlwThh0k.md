# Subagent report `ses_f2df388aaffe7gG5iuIlwThh0k`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 37 FA relevance probe (@general subagent)
- started: 2026-09-24T06:13:47Z
- messages: 36
- tokens in/out/reasoning: 411780/93765/295

---

GOAL 37 probe complete. Summary:

**Resource budget (RED-LINE):** RAM 61Gi/20Gi available — headroom OK. Disk 42G free (90%) — bounded. Embedding: reused the **single** live llama.cpp stream (:8002, `--parallel 1`); no new embedder/ML process started. A stateless relay in /tmp translated the app's `/embed` contract → `:8002 /v1/embeddings` (≈0 CPU, killed after). One PHP worker, sequential. Time: 15s + 6×~30s grid — far under the 15-min timebox. Re-checked during and after: unchanged.

**Gates + probe set:** contract top-1 ≥85% (≥25.5/30), top-5 ≥95% (≥28.5/30) on the 30-anchor FA kernel (6 statutes), live `law_chunks` 1024-d.

**Result (real `SearchLawAction` pipeline, live stores, read-only):**
| Lever | Top-1 | Top-5 |
|---|---|---|
| grouped, 0.0/8 (prod) | 22/30 (73.3%) | 28/30 (93.3%) |
| grouped, 0.0/0 | **23/30 (76.7%)** | 28/30 (93.3%) |
| plain, 0.0/8 | 15/30 (50.0%) | 25/30 (83.3%) |
| grouped, 0.0/16, 0.25/8, 0.35/8 | 22/30 | 28/30 |

**Verdict: NOT MET.** Query-side levers falsified honestly (best 76.7% top-1). The only config that ever cleared the top-1 gate (GOAL 18 chunk-side statute-aware: 86.7%/93.3%) needs a corpus re-embed (store writes, ~55 min) — explicitly out of scope this wave. Corpus job stays parked.

**Zero writes verified:** qdrant law_chunks/384/en384 = 29808/29808/7081, meili = 29808/7081 (identical to baseline). Changed files: `docs/verbatim-goals.md` (GOAL 37 row + PROBE-VERDICT). Relay/probe live in `/tmp` only.
