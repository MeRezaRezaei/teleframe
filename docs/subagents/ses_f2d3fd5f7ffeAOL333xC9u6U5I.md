# Subagent report `ses_f2d3fd5f7ffeAOL333xC9u6U5I`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d5650e7ffe41HKr575oCSesv`
- title: Wave1b: Audit Goal-52 spec contract (@general subagent)
- started: 2026-09-24T09:30:04Z
- messages: 5
- tokens in/out/reasoning: 9471/4320/0

---

All claims verified. Here is the audited contract.

## SPEC AUDITOR CONTRACT (verified 1:1)

**(a) `timeline()` signature + all callers.** `PlayerTimelineService::timeline(int $episodeId, ?int $presetId = null): array` (PlayerTimelineService.php:54). **No language params.** Envelope: `episode_id, preset_id, time_factor, offset_ms, lines[]` each `{id,order_index,start_ms,end_ms,lang_a,text_a,lang_b,text_b,gapped}` (:128-134). Implementer adds `?string $langBOverride = null` as 3rd param — safe, all existing callers pass ≤2 args: PlayerViewer.php:263 (`timeline($this->episode->id, $this->selectedPresetId)`); tests at DebugTimeline2Test.php:41, PlayerTimelineServiceTest.php:96,136,156,182,198, PlayerGapTimelineTest.php:87,123,166, PlayerViewerTest.php:31 (fake stub), RealRun* (5 files, ~7 sites). All pass `(id[, presetId])`.

**(b) `bilingualTextForLine`** — method :265-340, called :109-113. Derivation **:294 verbatim**: `$langB = $episodeLanguages->reject(fn (string $lang): bool => $lang === $langA)->first();`. Returns `[$langA,$textA,$langB,$textB]`. The `$langBOverride` must be threaded here to skip this derivation (en 3-lang → override bans ar, picks fa).

**(c) Step6Export pair guard** (:95-102; extractor said 95-101 — off-by-one on the closing brace):
```php
foreach ([$this->languageA, $this->languageB] as $language) {
    if (! $truthLanguages->contains($language)) {
        $this->errorMessage = ...; return null;
    }
}
```
Whitelist `$truthLanguages` = :91-93 `canonicalDialogues()->select('language')->distinct()->pluck('language')->map(fn($l): string => (string)$l)`. Count guard :70, same-lang guard :79.

**(d) Blade select** — step-6-export.blade.php:45 (`languageA`, iterates `$availableLanguages`) and :57 (`languageB`, `$availableLanguages->reverse()`), both `@forelse…<option value="{{ $lang }}">{{ strtoupper($lang) }}</option>` + `@empty "زبانی یافت نشد"`, `@if($availableLanguages->isEmpty()) disabled @endif`.

**(e) L1 query** — reuse: `$episode->canonicalDialogues()->select('language')->distinct()->orderBy('language')->pluck('language')->values()` (Step6Export.php:48-49; PlayerTimelineService:79-84). No source filter needed.

**(f) 3-lang episode** — **no .srt file exists** (extractor CORRECTION): synthesized `srt('مرحبا.')` (:113-116), `upload($episode,'ar',...)` via `UploadedFile::fake()->createWithContent("ar.srt",…)` + Step1 `->set('language','ar')` (:118-127), then `buildTruth($arId,'ar')` = Step2L1Truth `->set('selectedBaseFileId',$fileId)->set('language',$language)->call('buildL1Truth')` (:129-134). Test asserts Step6 defaults ar/en (:108-110).

**(g) Corrections:** Step6Export properties at **:23-27** (not 24); pair guard ends **:102**; no on-disk ar fixture — fully in-memory fake.
