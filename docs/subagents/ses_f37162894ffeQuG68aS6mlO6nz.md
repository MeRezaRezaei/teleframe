# Subagent report `ses_f37162894ffeQuG68aS6mlO6nz`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Dev-test EN surface milestone (@general subagent)
- started: 2026-09-22T11:39:23Z
- messages: 7
- tokens in/out/reasoning: 573515/65989/46

---

## EN Search Coverage Findings (read-only, ≤200 tokens)

**Covered (hermetic, `Http::fake`):**
- Legacy `/api/law/search?lang=en` → EN store results & FA/EN isolation (EnSearchSurfaceTest.php:92,132)
- EN degradation: 1 store down → 200+degraded (:207); all EN down → 503 `search_unavailable` (:249)
- `en_title`/law_title surfacing in search response (:261)
- API v1 `/api/v1/search?lang=en` payloads (SearchEnTest.php:144); `lang=fr` rejected (:179)
- MCP search-law `lang='en'` accepted (McpSearchLangTest.php:40)
- EN index payload invariants (`en_text`, `law_index_en`) (IndexEnChunksActionTest)

**Candidate gaps:**
1. v1 EN degradation/503 path untested — LawController.php:150-160 (only legacy endpoint covered)
2. MCP search-law EN degradation/503 untested — SearchLaw.php tool
3. EN Meili store (`law_index_en`, MeilisearchStore.php:103) never exercised in a search test (tests configure only EN qdrant)

Candidates: `test_api_v1_en_search_503_when_all_en_stores_down`, `test_mcp_search_law_en_returns_degraded`, `test_en_search_hits_meili_store`.

No files changed.
