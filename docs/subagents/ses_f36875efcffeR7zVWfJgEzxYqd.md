# Subagent report `ses_f36875efcffeR7zVWfJgEzxYqd`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract confirm run 20 (@general subagent)
- started: 2026-09-22T14:15:21Z
- messages: 10
- tokens in/out/reasoning: 121027/5676/1721

---

**Sweep complete.** §4.15 is the only real clause still half-realized — FALSIFIED with greps:

- `Step1Ingestion.php:26`/`Step2L1Truth.php:24`/`Step6Export.php:23` still validate `in:en,fa,de,es` → an Arabic SRT is rejected at the door; `ArabicPlugin` is unreachable in the real app (only directly-instantiated in tests).
- `normalizeForLanguage` has **zero app consumers** — `AtomizerService:137`, `CanonicalBuilder:95`, `CueAligner:118` all call generic `normalizeToCore`; the plugin registry's normalize is never consulted by the pipeline (registering Arabic changes nothing — the plugin machinery is bypassed).
- detect() Arabic-ambiguity guard (`LanguageService:35-52`) has **zero direct tests**; the end-to-end "null → file hint `ar` → atoms language `ar`" path is asserted nowhere.

extract/populate verdict: contract+test-only, `populate` explicitly future-stored — legitimately not a gap. §9.12 leftover (TimingOffsetAnalyzer/L2TruthService zero direct tests) = coverage-only, fails (a). 4.6 IMDb fails a/c/d. All other §4 clauses + §9.1–9.11 claimed.

---

**GOAL 19** — Arabic plugin end-to-end through the real pipeline
**Verbatim slice:** §4.15 "Language Plugin extensibility (Persian/Arabic/English)"; §2.12 "adding Arabic = one plugin"; §9.10 "Hardcoded language set en/fa/de/es in step validations."
**Objective:** Make the Goal-18 plugin boundary real, not decorative: the atomizer routes core normalization through the registry for registered languages (`fa`/`ar` → plugin; else generic fallback, byte-identity), Step-1/6 accept `ar`, and the detect guard is honored + proven end-to-end.
**Success criteria:**
- `php artisan test` GREEN — 186/1044 stay green, Persian `تَرم`→`ترم` snapshot byte-identical; zero hunks to the generic normalize algorithm itself.
- Feature test (real ingestion path, `ar` hint): Arabic tokens → `detect()` returns null via guard → every atom persisted `language='ar'` (currently untested; if the detector fires `fa` above 0.40 the test FAILS the goal and we tune within guard semantics).
- `Step1Ingestion` accepts a real `ar` `.srt` upload (mimes srt, ≤1MB) — pipeline-reachable, not just service-direct.
- `rg`: AtomizerService consumes `pluginFor`/registry; assert the registered-plugin route is exercised (not bypassed) for at least one real pass.
- Pint clean.
**WHY THIS ONE NEXT:** §4.15 is the last half-realized milestone — the plugin exists but is unreachable (validation) and unconsumed (pipeline bypasses the registry), and the guard is implemented behavior with zero verification; the "no core re-engineering" claim is only half-true. Mirrors the proven unconsumed-writer pattern (run #15); satisfies (a)(b)(c)(d).
