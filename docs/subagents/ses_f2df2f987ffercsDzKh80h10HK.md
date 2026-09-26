# Subagent report `ses_f2df2f987ffercsDzKh80h10HK`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2df388aaffe7gG5iuIlwThh0k`
- title: Reconstruct GOAL18/19 gates (@explore subagent)
- started: 2026-09-24T06:14:24Z
- messages: 5
- tokens in/out/reasoning: 78831/2690/0

---

Verified facts (all quoted from `/home/me/Documents/projects/law/docs/`):

**Gate criteria (verbatim from relevance-eval.md:107-108, 569):** "The contract (top-1 ≥ 85%, top-5 ≥ 95%)" — "Keep thresholds at 85/95". GOAL 19 (verbatim-goals.md:56): "needs ≥25.5 t1 AND ≥28.5 t5" (both gates on 30 anchors); thresholds "NEVER weakened".

**Probe set:** the 30-anchor "kernel" — "the 30 af-lang anchors whose expected law is one of the 6 statutes" (relevance-eval.md:400-401); statutes: civil-code, civil-procedure, commercial-code, labor, penal-code, penal-code-1392 (GOAL 18). Path: relevance-eval.md (summary), runner tests/Feature/RelevanceEvalTest.php. Full set = 52 queries (42 FA + 10 EN), corpus 29,808.

**Config behind kernel 86.7% (GOAL 18, relevance-eval.md:386-415):** statute-aware strategy in PersianPhraseSplitter — `"ماده N؛"` identity prefix + short-phrase merge — re-chunk of the 6 statutes from truth rows (5,814→5,551 chunks), embedded into ONE throwaway 1024-d collection (`law_chunks_probe`), batch 24, single bf16 :8082 stream, grouped + pooling min_score=0.0/scroll_k=8. Result: "top-1 20/30 (66.7%) → **26/30 (86.7%)**", top-5 "29/30 (96.7%) → 28/30 (93.3%)" — gate MET for top-1, NOT met for top-5.

No "FIRST-AUTHOR" string exists in docs (grep verified); "FA" = the Persian (lang=fa) surface.
