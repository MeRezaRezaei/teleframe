# Subagent report `ses_f388277ddffeB9a9M4uLqJ36h3`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Audit tests quality (@general subagent)
- started: 2026-09-22T05:01:27Z
- messages: 37
- tokens in/out/reasoning: 72678/20186/0

---

Suite run + 14-file read complete; report written to `docs/research/11e_tests_audit.md`.

**Verdict: the tests really prove the behavior.** Clean run: `Tests: 4 skipped, 356 passed (1797 assertions)` (log line 516; skipped = Jetstream `Features::api()` boilerplate, 3 API tests + 1 registration-negative test, all "support is not enabled"). Assertion style is behavior-first (`assertDatabaseHas`/`assertJsonPath`/`assertInertia`/blade `assertSee`), OpenAI/`MemoryBuilder` fakes carry prompt-marker + arity pins + call-count asserts, and isolation is clean (`RefreshDatabase` + cache flush + index cleanup).

Key points:
- **No Major findings.** Two vacuous scaffolds (`ExampleTest` × 2), 3 under-asserting spots (weak `invalid_session_type`, `assertOk`-only batch-upload create, live-Meili `SearchHttpTest` inside the main suite against the "Infra* only" convention), plus layered frontend-seam duplication — all Minor.
- **LSP candidate ruled FALSE POSITIVE:** `AdminExamCrudHttpTest:61-64` — `User::factory()->create()` inferred as `Collection|Model`; runtime is a `User` implementing `Authenticatable`, test is green. Same pattern just confirmed live at `PreExamGuideGenerationTest.php:371-372`. Fix on the static-analysis side, not the tests.
- **G10 surface is meaningful** — 374 lines pinning generation, regeneration, failed-row state, guards, and prompt markers via 11 `assertLastPromptContains` checks.
