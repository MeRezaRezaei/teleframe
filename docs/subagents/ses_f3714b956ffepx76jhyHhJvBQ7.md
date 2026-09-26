# Subagent report `ses_f3714b956ffepx76jhyHhJvBQ7`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract confirm run 19 (@general subagent)
- started: 2026-09-22T11:40:57Z
- messages: 9
- tokens in/out/reasoning: 125904/9872/3985

---

Sweep complete. Verify: all §4 milestones have code EXCEPT §4.15 (rg `Plugin` in app/ = 0; `LanguageService::normalizeToCore` is a generic NFD-strip — no per-language plugin, no registry, no `PersianPlugin`/`ArabicPlugin`). §4.2's `getRankBetween` evolution API exists but has zero callers (runtime re-merge flow never demanded in §9); L2-truth services (TimingOffsetAnalyzer/L2TruthService/AnalysisService/LexoRankGenerator) have zero direct tests (§9.12 "timing/offsets") but their behavior is implemented and consumed. §9.1–9.11 all closed by Goals 5–17; 9.9 queues still non-goal (fails a/d, no test-verifiable behavior). resources/ rg-smoke of deleted methods: 0. All §10 explicit behaviors claimed (SRS/export/presets/drift/lookup/translations/grammar/player).

---

- GOAL NAME: **Language Plugin extensibility — per-language normalize/extract/populate boundary (kill the "plugin" milestone gap)**
- VERBATIM SLICE: §4.15 "V2: Language Plugin extensibility (Persian/Arabic/English)"; §2.12 "a `PersianPlugin` (etc.) supplies normalize/extract/populate; adding Arabic = one plugin, no core re-engineering"; §3 Stage 2 "Language Plugin extracts Core".
- OBJECTIVE: Realize the only §4 milestone with zero code (rg `Plugin` app/ = 0; `LanguageService.php:50-60` is one generic NFD strip). Introduce a `LanguagePlugin` contract (normalize/extract/populate), a language→plugin registry, `PersianPlugin`, and a minimal `ArabicPlugin` proving Arabic lands in one plugin file — with the core (`LanguageService`, `Atomizer`, `CanonicalBuilder`, `CueAligner`) untouched.
- SUCCESS CRITERIA:
  - Failing-first feature test: registered `ArabicPlugin` normalizes/extracts Arabic tokens correctly; **zero hunks** in Core services (git diff proves "no core re-engineering").
  - Contract + registry: unknown language → safe generic fallback (R2/R4/E2 preserved); Persian resolves to `PersianPlugin` and its normalize output is byte-identical to today (`تَرم`→`ترم`, diacritics kept for display).
  - `php artisan test` GREEN — 174/997 stay green, no regression; R1–R17 + R35–R39 assertion-identical.
  - Pint clean on wave files.
- WHY THIS ONE NEXT: Runs #11/#12 over-claimed "all §4 milestones implemented"; this is the one milestone that is provably absent (a), code-able (b), test-verifiable failing-first (c), and spec-truth via §2.12's named `PersianPlugin`/`ArabicPlugin` (d) — the last honest-behavior gap before the empty-counter can run.
