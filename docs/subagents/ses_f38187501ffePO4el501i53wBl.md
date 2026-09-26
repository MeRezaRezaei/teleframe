# Subagent report `ses_f38187501ffePO4el501i53wBl`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 5 EN tests hardening (@general subagent)
- started: 2026-09-22T06:57:15Z
- messages: 26
- tokens in/out/reasoning: 98266/20220/0

---

Done. All gates green, app code untouched.

**New file:** `tests/Feature/EnSearchSurfaceTest.php` (5 tests, 47 assertions)

| Test | What it closes |
|---|---|
| `test_legacy_endpoint_lang_en_returns_en_store_results` | EN `/api/law/search?lang=en` returns EN-store results (lawTitle/lawSlug/enText/text, healthy qdrant), zero FA collection hits |
| `test_fa_and_en_search_hit_distinct_collections_with_distinct_content` | Cross-lang: `lang=fa` → `law_chunks_4` only (enText null), `lang=en` → `law_chunks_en_4` only; exactly one `points/search` call per collection |
| `test_en_search_still_returns_results_when_one_en_store_is_down` | Degradation: EN qdrant 500 + meili EN healthy → 200 with meili hit, `degraded=true`, `unavailableStores=['qdrant']`, no crash |
| `test_en_search_returns_503_when_all_en_stores_are_down` | Audit gap ~#36: all EN stores down → 503 `search_unavailable` |
| `test_en_title_populated_laws_surface_law_title_in_search_response` | EN title coverage: seeds `en_title` (scope=law), runs real `law:index-en` against fakes, asserts EN upsert payload carries `law_title`+`en_text`, then endpoint response includes `lawTitle` |

**Results**
- `php artisan test` — **passed: 139/139** (1040 assertions; 134 existing + 5 new)
- `./vendor/bin/pint --test tests/Feature/EnSearchSurfaceTest.php` — **passed**
- No app/Domain, app/Http, config, .env, or existing test files modified; no real translation gateway/embedder called (all HTTP faked).
