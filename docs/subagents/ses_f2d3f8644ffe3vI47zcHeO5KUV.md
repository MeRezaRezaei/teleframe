# Subagent report `ses_f2d3f8644ffe3vI47zcHeO5KUV`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d3fd5f7ffeAOL333xC9u6U5I`
- title: Audit PlayerTimelineService claims (@explore subagent)
- started: 2026-09-24T09:30:24Z
- messages: 7
- tokens in/out/reasoning: 78949/3405/0

---

All claims verified. Report follows.

## 1. `bilingualTextForLine` — app/Services/Player/PlayerTimelineService.php:265-340
Line 294 verbatim:
```php
$langB = $episodeLanguages->reject(fn (string $lang): bool => $lang === $langA)->first();
```
Local vars: `$dialoguesByLang` (270), `$dialogue` (273), `$languages` (282), `$textsByLang` (284), `$bDialogues` (296), `$bTextParts` (300), `$match` (302), `$aText` (303), `$bText` (312). Returns `array{0: string|null, 1: string|null, 2: string|null, 3: string|null}` (263) = `[$langA, $textA, $langB, $textB]`. Called at 109-113 in `timeline()`: `[$langA, $textA, $langB, $textB] = $this->bilingualTextForLine($line->sentences, $dialoguesByLangIndex, $episodeLanguages);`. Fallbacks: single-lang → `[$langA, text, null, null]` (331); multi-lang → indexes 0/1 (334-339).

## 2. `timeline()` — PlayerTimelineService.php:54
`public function timeline(int $episodeId, ?int $presetId = null): array` — NO language params. Returns envelope (128-134): `episode_id, preset_id, time_factor, offset_ms, lines`. Line keys built inline (108-126, no separate buildLine method): `id, order_index, start_ms, end_ms, lang_a, text_a, lang_b, text_b, gapped`. Docblock return-shape at 52 confirms `lang_a/lang_b`.

## 3. Callers of `->timeline(`
- PlayerViewer.php:263 — `$this->timelineService->timeline($this->episode->id, $this->selectedPresetId)`
- Tests: DebugTimeline2Test.php:41; RealRunPlayerPresetSwitchHonestyTest.php:124; RealRunPlayerSeekHonestyTest.php:132,261; RealRunOrphanBandTailHonestyTest.php:166; RealRunPlayerEndOfTrackHonestyTest.php:117; RealRunPlayerRestartHonestyTest.php:123; RealRunSoundDialogueHonestyTest.php:128; RealRunPlayerPlayheadHonestyTest.php:208; PlayerGapTimelineTest.php:87,123,166; PlayerTimelineServiceTest.php:96,136,156,182,198; RealRunBilingualTimelineTest.php:98; RealRunGapScopingTest.php:96,170. All pass `($episode->id)` or `($id, $presetId)`. Fake stubs `timeline(int $episodeId, ?int $presetId = null): array` in PlayerViewerTest.php:31, PlayerUnitAuthoringTest.php:31, PlayerGrammarTest.php:33, PlayerViewerNotCorrelatedTest.php:29, PlayerGrammarBatchingTest.php:113,184.

## 4. language-B state
Case-insensitive grep — NO `languageB`/`langB`/`language_b` anywhere; only `lang_b` array keys:
- PlayerViewer.php:286 `$target = $line['lang_b'] ?? null;` (:349 same for `$targetLang`)
- player-viewer.blade.php:260 `...json_encode($line['lang_b'] ?? null)...`; :282 `@if (!empty($line['lang_b'] ?? null))`
No component state named languageB. `timeline()` called in `refreshTimeline()` (PlayerViewer.php:261-272) at :263; refresh also calls `lineAtMs` (:269) and `loadTranslations` (:271).

## 5. Distinct per-episode L1 language query
Step6Export.php:48-49:
```php
$languages = $episode->canonicalDialogues()
    ->select('language')->distinct()->orderBy('language')->pluck('language')->values();
```
(also :91-93, :157, guard `distinct()->count('language')` at :70). PlayerTimelineService.php:79-84 uses the same pattern on `CanonicalDialogue::query()` directly:
```php
$episodeLanguages = CanonicalDialogue::query()
    ->where('episode_id', $episodeId)
    ->distinct()
    ->orderBy('language')
    ->pluck('language')
    ->values();
```
No `source`/`kind` filter — `canonicalDialogues()` relationship is the canonical guard.
