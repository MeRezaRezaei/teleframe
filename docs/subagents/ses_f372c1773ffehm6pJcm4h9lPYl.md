# Subagent report `ses_f372c1773ffehm6pJcm4h9lPYl`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Final sweep two leftovers (@general subagent)
- started: 2026-09-22T11:15:25Z
- messages: 45
- tokens in/out/reasoning: 150146/33307/854

---

FINAL SWEEP appended to both decision docs. Summary:

**1. LLM-factory consistency — RULED-FALSE.** `use OpenAI;` resolves to the root vendor `OpenAI\OpenAI`, and `OpenAI::factory()->withApiKey($profile->api_key)->make()` *is* `OpenAI::client($profile->api_key)` — the exact construction the seam decision names. Profile-key only (Seam B); the decision doc's "undefined factory()" finding is false (live probe returns `OpenAI\Factory`). Added only an additive PSR-18 marker seam `withHttpClient()` + pinning test. `PromptBuilder.php:19-45`, `MemoryBuilder.php:19-75`, `ApiKeySeamTest.php:80`.

**2. Unrouted legacy bulk translate — REMOVED.** Dead 4-step flow (`convertPdfToHtml`/`indexHtmlContent`/`replaceTextInHtml`/`translatePdf`) had no route and contradicted the render-only ruling; `translateTextWithAi` kept. `PdfTranslationController.php:84`, `PdfTranslationHttpTest.php:123`.

Suite: **430 passed / 4 skipped / 2842 assertions** (baseline 428/4/2823); pint clean; leftover: **zero**.
