# Subagent report `ses_f41d8b102ffeYp5LiDBOZnrJGq`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f4204ac5fffeh0R6ATVPy6LxPx`
- title: Audit test-coverage truthfulness (@general subagent)
- started: 2026-09-20T09:30:42Z
- messages: 30
- tokens in/out/reasoning: 39475/18066/0

---

Audit complete. Output: `docs/research/08_test_coverage_audit.md` (only file written; git status shows pre-existing `.opencode/`/`routes/web.php` churn from prior agents, untouched).

**Proven real (DB-backed, `RefreshDatabase` + `assertDatabaseHas`):** Facts ingestion → real chat rows → real `user_facts` rows rendered; Ingested-contents viewer (real persist path + cross-user 404 detail); Psychology-from-chats (real chats → real rows in all 5 score tables); ExamEngine/PsychologyScoring/StudyNote/ReportDecode (real gym loop, zero stubs); AiProfile, AiChat, Summary, GameLayer, Jalali, Misc seams. **Stub-flagged:** `IngestionHttpTest.php:41-53` and `PsychologyFromChatsHttpTest.php:52-64` mock `MemoryBuilder->send()` (the external LLM exchange only; all persist assertions are real); `MiscHttpSeamsTest.php:93,105` config-only key. No `Http::fake`, no env-key reads, no live network anywhere.

**Skips:** exactly 4, all Jetstream config boilerplate (`--display-skipped` quoted); zero core-surface skips.

**Scenario gaps (4 core surfaces):** cross-user isolation on `facts.index`/`psychology.index` unasserted; re-ingest/re-evaluate idempotency unasserted; LLM-failure branch (`ingestion_failed`) unasserted; and `ExtractFactsCommand` (`facts:extract`) — the historically-broken seam — has **no test at all**.

**Top 5 tests to add:** 1) `ExtractFactsCommand` CLI scenarios; 2) index cross-user isolation; 3) re-ingest/re-evaluate no-duplicate counts; 4) send()-throws failure path; 5) validation (unknown `ai_model_id`, malformed `lab.interact`).
