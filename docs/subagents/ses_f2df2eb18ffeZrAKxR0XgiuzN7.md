# Subagent report `ses_f2df2eb18ffeZrAKxR0XgiuzN7`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2df388aaffe7gG5iuIlwThh0k`
- title: Find eval harness + knobs (@explore subagent)
- started: 2026-09-24T06:14:27Z
- messages: 10
- tokens in/out/reasoning: 31526/4583/0

---

## FA-relevance top-1 eval harness (GOAL 18/19)

**(a) Eval entry point / commands**
- Committed gate: `php artisan test --group=relevance-eval` — `tests/Feature/RelevanceEvalTest.php:29,172` (`RelevanceEvalTest::real_corpus_relevance_meets_contract`, min_top1 0.85); prod variant `LAWSEARCH_PROD_EVAL=1 php artisan test --group=relevance-eval` — `tests/Feature/RelevanceProdEvalTest.php:33,69`.
- The GOAL 18/19 **kernel probe (30 anchors)** had NO committed harness: it ran ad hoc via a "probe-only store manager" pointing `SearchLawAction` at throwaway collections (docs/dev/relevance-eval.md:393-401, 467-477). No artisan probe command exists.

**(b) Probe set**: 30 FA anchors over 6 kernel statutes — civil-code, civil-procedure, commercial-code, labor, penal-code, penal-code-1392 (5,814 chunks → 5,551 statute-aware → 7,062 lead-in; collections `law_chunks_probe`, `law_chunks_probe2`; both deleted).

**(c) Chunking knobs tried**: plain → statute-aware (prefix + merge, short_phrase_chars=60) → +lead_in (CHUNK_LEAD_IN) → pooling floor grid {0.0,0.25,0.35,0.5} with scroll_k=8.

**(d) 86.7% config**: `lawsearch.chunking.strategy=statute-aware`, `short_phrase_chars=60`, `lead_in=false` (config/lawsearch.php:162,166,173); embedder jinaai/jina-embeddings-v5-text-small 1024-d bf16 @ `http://127.0.0.1:8082` (env:73-77), batch 24; pooling `min_score=0.0`, `scroll_k=8` (:112-113); qdrant `top_k=8` cosine (:45).

**Query-side**: `SearchLawAction.php:87` embedQuery, `:104` store topK, `:122-126` pooling. **Chunk-side**: `PersianPhraseSplitter.php:78` strategy branch; chunk knobs config/lawsearch.php:156-174.
