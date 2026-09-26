# Subagent report `ses_f32e4b3ceffeInW2SGze7PHWwx`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extractor run #37 next goal (@general subagent)
- started: 2026-09-23T07:11:53Z
- messages: 55
- tokens in/out/reasoning: 307000/40160/147

---

OVERRIDE

**Verbatim slice** (docs/verbatim.md:146):
> "no events in Primary → **Step 4 Analysis** (`AnalysisService.php:28-87`) — for each file: align … first L1-language file becomes reference building L2 `canonical_timing_events`."

**Defect class:** Row-count/driver-dependent nondeterminism in Step-4's reference-language default (the same Goal-25 bug family, now at the wizard-selection level), producing a permanently wrong L2 timing baseline on real multi-language runs.

**Spec-says vs really-happens:** §5 mandates the *first* (upload-order) L1-language file be the reference for L2 `canonical_timing_events`. On a real 3-language episode (en+fa+ar, distinct rhythms: 27s/35s/43s first cue), Step-4 mounts with `l1Language = 'ar'` — an arbitrary choice — and the primary CTA builds the master at baseline 43,000ms (ar's rhythm) instead of 27,000ms (en's). Because `AnalysisService` only builds the reference when the master is empty (AnalysisService.php:44), correcting the select and re-running leaves the baseline at 43,000 forever — the wrong rhythm is permanently baked into exports and the player timeline.

**Evidence (file:line):**
- `app/Livewire/Pipeline/Steps/Step4Analysis.php:31` — `$this->l1Language = $this->availableL1Languages->first() ?? 'en';`
- `app/Livewire/Pipeline/Steps/Step4Analysis.php:38-41` — computed `availableL1Languages()` = `select('language')->distinct()->pluck('language')` with **no orderBy**
- `app/Services/Pipeline/AnalysisService.php:44` — reference built only `if ($l2Master->timingEvents()->count() == 0)` → permanence
- `app/Services/Pipeline/AnalysisService.php:46-54` — Goal-25 comment: implicit DB order "silently choosing the WRONG timing-truth base in real multi-file runs"; fixed *within* a language via `sortBy('id')`, but the language itself is still arbitrary
- Contrast: `app/Livewire/Pipeline/Steps/Step6Export.php:49` already uses deterministic `orderBy('language')` for its default pair — Step-4 is the outlier

**Three independent verification angles (probe run today):**
1. Default is `'ar'`, not `'en'`, in both normal and reversed build order (2-lang case happens to yield `'en'` — proving it is row-count/plan-dependent, not a fixed choice)
2. Default-run master baseline = 43,000 (wrong), vs required 27,000 (first uploaded file's cue)
3. Corrected re-run leaves baseline at 43,000 — wrong reference is permanent

**Failing-first test shape (reproduced pre-fix):**
```php
// three L1 truths, en FIRST by upload order, distinct rhythms
$enId = $this->upload('en', 'en.srt', srtAt(1, 'Hello.', 25_000)); // cue 27s
$faId = $this->upload('fa', 'fa.srt', srtAt(1, 'سلام.', 33_000));  // cue 35s
$arId = $this->upload('ar', 'ar.srt', srtAt(1, 'مرحبا.', 41_000)); // cue 43s
buildTruth($enId,'en'); buildTruth($faId,'fa'); buildTruth($arId,'ar');

$step4 = Livewire::test(Step4Analysis::class, ['episode' => $this->episode]);
$this->assertSame('en', $step4->get('l1Language'));            // FAILS today: 'ar'
$master = $this->episode->canonicalTimingMasters()->create(['name' => 'Main']);
$step4->call('analyzeAllFiles')->assertHasNoErrors();
$this->assertSame(27_000, (int) $master->fresh()->baseline_ms); // FAILS today: 43000
// + reverse-build-order variant (ar/fa/en built first) + permanence variant
// ($step4->set('l1Language','en') re-run must repair or must be asserted fixed)
```

**Objective:** Make Step-4's default reference language deterministic and §5-faithful: default to the language of the episode's **first** (lowest-id / upload-order) L1 file (fallback `'en'`), with a deterministically ordered option list (mirroring `Step6Export.php:49`), so a plain wizard run derives the L2 master from the correct reference on any row count.

**Success criteria:**
- For 2-language, 3-language, and reversed build-order episodes: `mount()` default `l1Language` === language of the first uploaded file, and default-run master baseline === that file's first cue (27,000ms in the shape above)
- Wrong-default permanence scenario resolved (corrected re-run or pre-selected default both yield baseline 27,000)
- Full suite green (baseline 233 tests / 1357 assertions + new regression tests)
