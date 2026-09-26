# Subagent report `ses_f3c9b6e60ffe0kAdfKVTnxR54k`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d351893ffe2007VxoePBbGV5`
- title: Wire broken AiController memory seam (@general subagent)
- started: 2026-09-21T09:55:43Z
- messages: 19
- tokens in/out/reasoning: 116449/18478/182

---

Done. All green.

**Summary**

- **Fix (a)**: kept `memory()`. `MemoryBuilder::user()` already existed (app/Services/Ai/Builders/MemoryBuilder.php:67-74), so no builder edit was needed. `AiController::ask()` now chains `system()->user($request->input('question'))->send()`; `dump()` replaced with clean `{answer: content}` JSON (AiController.php:62-64). Added `question` validation + try/catch that returns a 422 `completion_failed` JSON on provider errors (never a 500).
- **Gate**: `providerConfigured()` (AiController.php:69-75) mirrors FactsController/PsychologyProfile semantics — `aiProfile !== null && api_key && memoryModel !== null` → else clean 422 `{provider:'provider_unconfigured', message:'AI provider is not configured. Add an API key to your AI profile first.'}`.
- **Routes** (routes/web.php:62-64, authed group, beside psychology): `GET /ai` → ai.index, `POST /ai/ask` → ai.ask.
- **Intercept**: copied IngestionHttpTest's pattern — builders use global `OpenAI::factory()->make()` (autoload_files, not the facade), so `OpenAI::fake()` can't reach them; the test `$this->mock(MemoryBuilder::class)` with `system`/`user`/`send`. The mock's `send` runs the real `ApiCallLoggerService` against the fake `CreateResponse`, so the `api_calls` row assertion is real.
- **Tests** (AiMemoryAskHttpTest, 4 tests / 9 assertions): index 200 exact JSON; guest → 302 login; no-profile → 422 provider_unconfigured; profiled + mocked seam → 200 `{answer}` matching fake content + real `api_calls` row (chatcmpl-123, prompt/response text).
- **Full suite tail**: `4 skipped, 265 passed (1334 assertions)` — no regressions (Ingestion 3, PdfTranslation 5, AiChat 5, AiChatWebSend 4 all green); only the 2 owned files + new test touched.
