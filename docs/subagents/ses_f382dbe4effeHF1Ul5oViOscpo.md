# Subagent report `ses_f382dbe4effeHF1Ul5oViOscpo`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract goal 10 from verbatim (@general subagent)
- started: 2026-09-22T06:34:00Z
- messages: 3
- tokens in/out/reasoning: 17683/1366/0

---

**GOAL NAME** — Honest LLM sentence-correlation degradation (kill the mock)

**VERBATIM SLICE** — §9.2 "LLM correlation is mocked. `mockLlmApiCall` returns fake data; real call commented out; `correlation_exceptions` table referenced in TODO but never created"; §10 "per-sentence translations (LLM-correlated EN/FA)"; §4.17 "Sentence translations… resilient, honest failure".

**OBJECTIVE** — Replace `SubtitleCorrelationService`'s fake-data mock with an honest provider+fallback design: a real provider boundary, a `correlation_exceptions` degradation table (architecture-specified), and a visible "not correlated" state — never fabricated translations. When LLM is unavailable/unconfigured, the service records an exception row, persists nothing fake, and surfaces absence honestly to the learner.

**SUCCESS CRITERIA**
- `php artisan test` GREEN — existing 122/676 stay green, no regression.
- Migration creates `correlation_exceptions` (RefreshDatabase-covered); Feature test: unavailable/unconfigured provider → exception row written, ZERO fake `sentence_translations` persisted, no throw.
- Unit: real result path still writes `sentence_translations` with source provenance (§4.17) — provider injected, no hardcoded call.
- Player translation surface renders explicit "not correlated" state (graceful empty/absent), never placeholder text; assertView/feature test.

**WHY THIS ONE NEXT** — It is the last remaining schema/mock gap on the L5 learning surface (§9 gaps #2/near-last), produces genuinely false data the learner would trust today (worst failure mode), and the architecture already specifies the degradation table. Farsi RTL and PlayerViewer N+1 are cosmetic/accepted; the mock is a correctness hazard.
