# Subagent report `ses_f32f6ce10ffeJ9HuuUOPV6a57G`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extractor run #36 next goal (@general subagent)
- started: 2026-09-23T06:52:07Z
- messages: 57
- tokens in/out/reasoning: 368437/45832/627

---

## VERDICT: OVERRIDE — Goal 34

**Title**: Multi-language episodes are wizard-locked at 2 L1 truths — a 3rd+ file language's truth is UI-unreachable (`PipelineManager` hard-cap).

**Verbatim spec slice** (docs/verbatim.md):
- §1 "ingest **any number** of imperfect subtitle files per episode ... and converge ... on a single canonical truth"
- §10 "the entire pipeline converges **any number of imperfect subtitle files per episode** (any encoding)"
- §4.8 "perfectly-synced dual-language .srt export" (a *default capability*, not a cap on the pipeline)

**Defect class**: hard-coded assumption — the wizard assumes an episode has exactly ≤2 subtitle languages, silently skipping L1 authoring for any further language.

**Spec-vs-reality**:
- `app/Livewire/Pipeline/PipelineManager.php:84` — three-way re-entry gate: `if ($l1Languages->count() < 2 && $fileLanguages->count() >= 2 && $l1Languages->count() < $fileLanguages->count())`. The `< 2` clause hard-caps L1 authoring at **two** languages regardless of how many subtitle files exist.
- `app/Livewire/Pipeline/PipelineManager.php:77-79` — the comment admits the scope: "[Goal 23] Dual-language export needs TWO L1 truths" — a dual-export hack misused as a pipeline gate.
- `app/Livewire/Pipeline/Steps/Step2L1Truth.php:24` — L1 `language` accepts `en,fa,de,es,ar` (Goals 18–20 made `ar` first-class), so 3+ language episodes are an intended, reachable use-case.
- `app/Livewire/Pipeline/Steps/Step6Export.php:48-56` — the export step is fully language-agnostic (defaults any pair from real L1 truths); it is *not* the cap. The gate at `PipelineManager:84` is the **only** two-language ceiling in the system.
- `app/Services/Pipeline/L1TruthService.php:43-47` — building a third truth is safe/idempotent (skips if exists), so the engine is ready; only the wizard door is locked.

**Proof (two independent angles)**:
1. **Real-run Livewire probe** (temp `tests/Feature/ProbeThreeLanguageWizardTest.php`, run, then deleted): en+fa+ar `Step1Ingestion` uploads → after building L1 for `en` and `fa`, `PipelineManager::get('currentStepSlug')` returns `pipeline.steps.step-3-l2-truth` **_although no L1 truth exists for `ar`_**. Failing-first assertion fired: *"With 3 file languages and only 2 L1 truths built, the wizard must still offer Step-2 for the language without a truth."* — probe line 81. Control branch of the same probe then built `ar` truth directly through `Step2L1Truth` (succeeds, derive → step-3), proving the subsystem works and only the wizard gate blocks.
2. **Code-path argument**: every L1 build in the UI happens through `Step2L1Truth`, reachable only while the gate returns step-2; the gate stops returning step-2 at 2 truths, so a 3rd language's truth is unreachable by construction — no other path exists (`PipelineManager:84-90`).

**Root cause**: one dead clause. With only `$fileLanguages->count() >= 2` intact, single/dual-language behavior is **byte-identical** (1 file lang → advances after 1 truth; 2 file langs → re-enters until 2 truths). The fix is dropping `< 2 &&` and the stale comment at `:77-79`; 3-file episodes then loop Step-2 until `l1Languages.count() == fileLanguages.count()`.

**Failing-first test shape** (make part of the goal's test): (per probe) ingest `en.srt`/`fa.srt`/`ar.srt` → derive = step-2 → build en truth → derive = step-2 → build fa truth → **assert derive = step-2 still** (ar pending) → build ar truth → assert derive = step-3. Plus regression: single-file and dual-file episodes still advance after 1 and 2 truths respectively.

**Success criteria (PUT)**:
- With 3 file languages and 2 L1 truths built, wizard derives to step-2 (not step-3); after the 3rd truth, it advances to step-3.
- Single-language (1 or 2 same-lang files) and dual-language episodes advance exactly as today — full suite stays `229 passed / 1328 assertions` GREEN.
- Exporting a pair involving the 3rd language works through Step-6 (production `ar` L1 truth exists, `generateExport` honors `languageA/langB`).

**Proposed minimal change**: `app/Livewire/Pipeline/PipelineManager.php:84` → remove `$l1Languages->count() < 2 &&` (+ update comment `:77-79` to describe convergence-for-all-file-languages).

Relevant files: `app/Livewire/Pipeline/PipelineManager.php:69-114`, `app/Livewire/Pipeline/Steps/Step2L1Truth.php:24,48-68`, `app/Services/Pipeline/L1TruthService.php:43-47`, `app/Livewire/Pipeline/Steps/Step6Export.php:48-56`.
