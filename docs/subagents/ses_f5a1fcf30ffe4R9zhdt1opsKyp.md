# Subagent report `ses_f5a1fcf30ffe4R9zhdt1opsKyp`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: AI intelligence layer dive (@general subagent)
- started: 2026-09-15T16:22:08Z
- messages: 47
- tokens in/out/reasoning: 479127/42340/0

---

Report written to `/tmp/opencode/reports/03_ai_layer.md` (567 lines).

Here's the compact summary:

**AI Layer Overview — HAND_OF_THE_KING**

**Two LLM Providers:**
- **OpenAI** (openai-php/laravel ^0.11.0) — all text generation, scoring, chat
- **Gemini** (raw HTTP, gemini-2.0-flash) — OCR, exam image extraction, graph JSXGraph rendering

**BookAIService** is the central engine (1069 lines, 18 methods). Uses `gpt-4.1-nano` default via `env('BOOK_OPEN_AI_MODEL')`. `selectModelBasedOnLength()` is computed but never used (dead code).

**Pipeline:** PDF→images(pdftoppm)→Gemini OCR→clean→summarize→teach→review→memory trick. All sequential with `sleep(10-25)` for rate limiting. No queue jobs, no streaming, no temperature params.

**47+ commands** mapped. Key flows: 5-step page pipeline, section/book aggregation, iterative chapter/multi-section summaries, 5-layer psychology scoring, 3-step fact extraction, exam OCR+answer matching.

**Chat feature** (`ChatController@apiSend`) injects full 5-layer psychological persona (character, values, motivations, emotions, identity) into system prompt. Per-user API keys via `UserAiProfile`.

**16 bugs/gaps found:**
1. `auth()->user()->profile` → null (`User` has `aiProfile()`, not `profile()`) — breaks scoring + chat
2. `MemoryBuilder::send($user)` — ArgumentCountError (no params declared)
3. `book:review-all` calls wrong command name
4. `CleanBookOcrPageCommand` passes Model to string param
5. `book:season-summary-one` calls nonexistent method
6. `selectModelBasedOnLength()` dead code in 6+ methods
7. Broken model imports (Auth→Psychology, missing Summary namespace)
8. No jobs/queue (all sync), no streaming, no structured output
9. Cost estimation missing gpt-4.1-nano
10. Duplicate AiSession models, duplicate content/summary namespace imports
11. External prompt files (manual/) not wired to app code
12. `ai` command is a stub, `geminiCommand` is hardcoded test
