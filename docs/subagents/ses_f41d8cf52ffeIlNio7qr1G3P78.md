# Subagent report `ses_f41d8cf52ffeIlNio7qr1G3P78`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f4204ac5fffeh0R6ATVPy6LxPx`
- title: Audit backend surface gaps (4 core) (@general subagent)
- started: 2026-09-20T09:30:34Z
- messages: 28
- tokens in/out/reasoning: 76904/21149/0

---

Audit done. Report: `docs/research/07_surface_gap_audit.md`.

**Table summary:** All 4 core surfaces are real-persisted + web-routed + HTTP-test-proven (16 tests, 88 asrt green on the core seam set; full suite 63 passed/346 asrt/0 fail). Verified live: route:list lines, 18/18 migrations Ran, real `user_facts`/`user_ai_profiles` tables (dev DB cold at 0 rows; row-writes proven by in-DB `assertDatabaseHas` in tests). Supporting seams (exam.report decode, summaries.copy, lab study-note, exam.scoring) also green. None of the 4 core surfaces depend on the exam loop — only `lab.*`, `exam.*`, `practice.*`, and the MissionControl report do.

**Top 5 gaps ranked:**
1. `AiProfileController@edit/update` unrouted — no UI to set API key/models, so the whole AI layer is un-enable-able from the product; no HTTP test.
2. AI chat response path: web `send()` unrouted, `apiSend` (jwt) untested; LLM exchange creds-gated.
3. CLI `facts:extract`/`score:*` crash on profile-less users (no null-guard, unlike the web path).
4. Dead legacy `ExamEngineService` + `ReviewSessionGenerator` reference non-existent models/tables (`Session`, `questions`, `series_id`).
5. `GenerateCourseAiReport` (MissionControl download) has zero tests.

Also: no cron/scheduling; practice-exam TODOs are cosmetic (manual ownership checks exist). Creds-gated pieces classified, not faked. (LSP errors flagged are pre-existing dynamic-prop false positives; `User::aiProfile()` exists.)
