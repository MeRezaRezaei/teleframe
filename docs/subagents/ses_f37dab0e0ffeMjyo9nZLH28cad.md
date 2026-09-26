# Subagent report `ses_f37dab0e0ffeMjyo9nZLH28cad`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Next-goal extraction 2 (@general subagent)
- started: 2026-09-22T08:04:43Z
- messages: 9
- tokens in/out/reasoning: 90188/2122/1919

---

Verified against live stores and DB:

- Truth 29,808; **Qdrant 1024-d prod `law_chunks` = 30,364 (STALE)** vs dev-384 29,808 ✓ and Meili 29,808 ✓.
- The staleness is the GOAL 3/3-cont effect that never reached prod: it still holds 556 pre-swap points, i.e. the **garbled OCR budget-text of ir-150022/ir-150002** that official WebArchive text replaced in truth.
- Prod collection is the only out-of-parity store. Maps to verbatim #2(a) (prod keeps strong model) + the slipping "ready for production" goal (coverage ledger: still `in-progress`). Rebuild is local HF embedder work — NOT gateway/translation-key bound.

**GOAL 8 — Prod 1024-d serving parity rebuild (verbatim #2(a) + 2026-09-20 #2).**
Resync the production strong-model store: rebuild Qdrant `law_chunks` (1024-d, jina v5) from truth so prod serves official text, not superseded garble.
- Run embedding sidecar with jina-v5 (1024-d, `EMBEDDER_DIMENSIONS=1024`), re-push all truth chunks to `law_chunks` (idempotent upsert, points-keyed sha256 like EN stores; do NOT flush — dev stores must stay untouched), scope to `law:ingest:all --index` / the same proven 384→1024 path GOAL 1 used.
- Verify end-to-end: count `law_chunks` 30,364 → **29,808 = truth = qdrant = meili**; zero garble on a query against the budget family (`کشوور` hits 0, title returns قانون بودجه ۱۳۹۶/۱۳۹۵); dev `law_chunks_384`/`law_chunks_en_384` + Meili FA/EN untouched (29,808 / 7,081); suite green, pint clean, phpstan 0.
- Success = exact prod parity 29,808/29,808/29,808 + prod-query spot-check clean + compact SQLite (LFS ~1 GB) + commit + push (v0.11.7).

Follow-on candidates (park, do not run now): EN prod 1024-d collection (`law_chunks_en_1024`) once translation resumes; remaining titles all held per title-candidates.md.
