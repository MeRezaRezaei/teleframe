# Subagent report `ses_f2c869396ffeeCEpD4kQXIsd7D`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c87561cffe1GLbA5Wcyn8SBC`
- title: Map player/export join seam (@explore subagent)
- started: 2026-09-24T12:52:25Z
- messages: 9
- tokens in/out/reasoning: 35184/12368/0

---

# PLAYER/EXPORT SEAM — Technical Report

All paths absolute. All line numbers verified against the current working tree.

---

## 1. `app/Services/Pipeline/ApplicationLayerService.php` (98 lines, END TO END)

### Structure
- **Constructor** (lines 17-19): injects `private TrackBuilder $trackBuilder`.
- **Only one public method**: `BuildPlayableTrack(Episode $episode, SubtitleFile $timingFile): void` (line 28). Returns **`void`** — it writes `episode_lines`/`sentences` via `TrackBuilder` and commits.

### Method flow
| Step | Lines | What it does |
|---|---|---|
| Episode-scope guard | 33-35 | `if ((int) $timingFile->episode_id !== (int) $episode->id) throw` — a timing file from another episode cannot be layered on. |
| Idempotent rebuild | 38-43 | Deletes existing `episodeLines` with `based_on_file_id = $timingFile->id`, then rebuilds. |
| Alignments fetch | 47-51 | `$timingFile->cueAlignments()->with('rawSubtitleCue')->whereHas('rawSubtitleCue')`, sorted in PHP by `rawSubtitleCue.cue_number`. |
| Empty-alignments throw | 53-55 | Persian: "فایل ... هنوز آنالیز و هم‌تراز (Align) نشده است (مرحله ۴)." |
| **Offset read** | **61-63** | `$offsetMs = $timingFile->timingOffsets()->whereHas('timingMaster', fn ($q) => $q->whereKey($episode->effectiveTimingMaster()?->id))->first()?->offset_ms;` — reads the `subtitle_file_timing_offsets` row whose `timing_master_id` equals the **effective** master's id (Episode.php:80-86: `'Primary'` name wins, else lowest id). |
| **Throw guard** | **65-67** | `if ($offsetMs === null) throw new \Exception("آفست زمانی (مرحله ۴) برای فایل '{$timingFile->original_filename}' محاسبه نشده است.")` — "timing offset (step 4) not computed for file". |
| Build | 69-96 | `DB::beginTransaction()` (69); `createEpisodeLines($episode, $timingFile, $alignments->pluck('rawSubtitleCue'), (int) $offsetMs)` (73-78); empty-lines throw (80-82); `createSentences($episodeLines, $alignments)` (86-89); commit (91); catch → rollback + Persian wrapper (92-96). |

### What the guard reads from the database
- Only **`subtitle_file_timing_offsets`** (via the `SubtitleFile::timingOffsets()` HasMany, SubtitleFile.php:42-45), filtered by `timing_master_id` = effective master id. It does **not** read raw cues, `master_start`, or `CanonicalTimingEvent` rows itself — the raw cue times are read from the eager-loaded `rawSubtitleCue` on the alignments (line 48).

### Exact throw condition (non-reference file case)
The guard throws when **any** of these leaves `$offsetMs === null`:
1. No `timingOffsets` row for the file at all — the measured real-world case for the fa file: `AnalysisService` skips `analyzeFileOffset` when the EN-truth alignment pass yields zero alignments (AnalysisService.php:88-89), and/or `calculateOffset` has no common points (TimingOffsetAnalyzer.php:144-147).
2. Row exists but its `timing_master_id` is a **different** master than `effectiveTimingMaster()`.
3. `effectiveTimingMaster()` returns **null** — `whereKey(null)` becomes `where(id, '=', null)` → matches nothing → null → throw.

### Behavior IF a timingOffsets row EXISTS for the non-reference file
- Guard passes: `$offsetMs` is the row's `offset_ms` (raw DB string, cast to int at line 77).
- That stored value is `(masterEvent.start_ms_relative + baseline_ms) - rawCue.start_ms` (TimingOffsetAnalyzer.php:136), so `TrackBuilder` computes `line.master_start_ms = rawCue.start_ms + offset = masterEvent.rel + baseline` — **the line lands exactly on the master/video timebase**, identical to what the export emits. So with a row present, the non-reference build succeeds and is master-synced by construction.
- Caveat: this only holds if the offset was computed against *matching canonical dialogue ids*; `TimingOffsetAnalyzer::calculateOffset` matches by `canonical_dialogue_id` (TimingOffsetAnalyzer.php:47, 121), which is exactly why a cross-language (fa) file gets zero matches — its own-language `CanonicalDialogue` rows have different ids from the EN-truth event rows. The RED test contract (RealRunNonReferenceTimingFileHonestyTest.php:46-50) requires the offset be derived via the `global_dialogue_index` join instead.

---

## 2. `app/Services/Pipeline/ExportService.php` (253 lines, END TO END)

### Structure
- **Constructor** (14-16): `private SrtExporter $exporter`.
- **Public entry**: `GenerateDualLanguageSrt(CanonicalTimingMaster $timingMaster, string $langA, string $langB, ?SubtitlePreset $preset = null): string` (line 31). Returns SRT string.

### Data sources — it is **master-only**
- **Never touches** `episode_lines`, `master_start_ms`, `timingOffsets`, or raw cue times. Its time base is exclusively `CanonicalTimingEvent` (relative) + `CanonicalTimingMaster.baseline_ms`.
- Preset transform read at 35-36: `$timeFactor = $preset?->time_factor ?? 1.0`, `$offsetMs = $preset?->offset_ms ?? 0.0` (identity when no preset).
- Baseline re-anchor at 43: `$baselineMs = (int) ($timingMaster->baseline_ms ?? 0)`. Comment at 38-42 explains L2 events are stored relative to the reference file's first cue and re-anchored here so the export shares the player's absolute `master_start_ms` timeline; 0 for fixture-created masters.

### The `global_dialogue_index` join (audit cites lines 50/72/83)
- Line 50: `timingEvents()->with('canonicalDialogue:id,global_dialogue_index,episode_id')` — eager loads the reference dialogue.
- Lines 63-72 (langA) / 74-83 (langB): `CanonicalDialogue::where('episode_id', $episodeId)->where('language', $lang)->with([...])->get()->keyBy('global_dialogue_index')` — **the join maps**, both maps keyed by the lexical index.
- Line 60: episode scoping from `$events->first()->canonicalDialogue->episode_id`.
- Line 125: `$globalIndex = $event->canonicalDialogue->global_dialogue_index;`; lines 128-129: `$dialogueA = $langAMap->get($globalIndex);` / `$dialogueB = $langBMap->get($globalIndex);`.
- Type/band honesty guard: 140-148 (B is a translation only when `dialogue_type` matches and B is not a pure bracket band while A is a real line).
- Missing-text resolution: 154-159 via `resolveMissingText` (245-252); gap-aware markers from `gapCoverageForLanguage` (199-214) / `gapCoversIndex` (221-238).

### Timing math (lines 164-169)
- `$masterStartMs = (int) $event->start_ms_relative + $baselineMs;` (164)
- `$masterEndMs = (int) $event->start_ms_relative + (int) $event->duration_ms + $baselineMs;` (165)
- Output: `round(ms * timeFactor + offsetMs)` (168-169).
- SRT assembly via `$this->exporter->formatAsSrt($srtData)` (177).

**Summary**: export iterates the master's events, joins L1 texts by `global_dialogue_index`, and derives all times from `start_ms_relative + baseline`. `master_start_ms` appears only in a comment (line 41). **It is master-only; timingOffsets are never read here.** Empty-events throw at 55-57; truth-less language fabrication guard at 102-121.

---

## 3. `app/Services/Player/PlayerTimelineService.php` (352 lines)

### Key sections
- **`resolveTransform` (22-37)**: preset affine transform `t' = round(t * time_factor + offset_ms)`; identity `[1.0, 0.0, null]` when `presetId === null` (24-26) or preset missing/foreign (32-34).
- **`timeline()` (54-136)**.
  - **Line fetch (58-69)**: `EpisodeLine::where('episode_id', $episodeId)->with([...full text graph...])->orderBy('master_start_ms')->get()` — the player **plays the stored `episode_lines` verbatim** (audit lines ~58-69). A-side text is whatever language the line's own sentences carry (one sentence per line per Goal 26).
  - **B-side via `global_dialogue_index` (audit ~100 and ~313)**:
    - Lines 79-84: `$episodeLanguages` — episode's distinct L1 languages in code order (Step-6 default).
    - Lines 86-95: `$episodeDialogues` — all episode dialogues with text graph.
    - Lines 97-101: `$dialoguesByLangIndex = $episodeDialogues->groupBy('language')->map(fn($group) => $group->keyBy(fn($d) => (string) $d->global_dialogue_index))` — **the export-style join key**.
    - Line **313** (`bilingualTextForLine`): `$match = $bDialogues->get((string) $dialogue->global_dialogue_index);` — per A-line index lookup for the B text; type/band check 324-328; B chosen at 303-305 (override wins only if it is one of the episode's real truths).
  - **Time output (119-120)**: `start_ms = round($line->master_start_ms * timeFactor + offsetMs)`, `end_ms = round($line->master_end_ms * timeFactor + offsetMs)` — both sides of the timeline share the **same** `master_start_ms`/`master_end_ms` (there is no per-language timing; B is text-only).
- **`lineAtMs()` (143-159)**: same transform on `master_start_ms`/`master_end_ms` (152-153), sorted by `master_start_ms` (150). Used by the player's active-line resolution.
- **Gap logic (175-238)**: `gapRangesForEpisode` (one query, joined per file, 177-187); `lineIsGapped` scoped to `based_on_file_id` (202-238).
- **`isPureBandText`** (245-248) and **`bilingualTextForLine`** (267-351) — full detail above.

### Raw cues / offsets in the player
- **None.** `PlayerTimelineService` never reads `RawSubtitleCue`, `CueAlignment`, or `TimingOffset`. All timing comes from `episode_lines.master_start_ms`/`master_end_ms` (which were already offset-adjusted at build time by `TrackBuilder`), plus the preset transform. The only other `master_start_ms` consumer in the player surface is `PlayerViewer.php:565,567` — calibration anchors read `EpisodeLine.master_start_ms` directly (see section 7).

---

## 4. `app/Services/Core/TrackBuilder.php` (175 lines, END TO END)

### Constructor inputs — none (no constructor; class instantiated via container with defaults).
`TrackBuilder` is a plain class; `ApplicationLayerService` receives it via DI (ApplicationLayerService.php:17-19).

### `createEpisodeLines(Episode, SubtitleFile, Collection $rawCues, int $offsetMs): Collection` (line 25)
- Deletes the file's existing track (line 28).
- **`master_start_ms` assignment — exact lines 36-38**:
  - `$masterStartMs = $rawCue->start_ms + $offsetMs;` (**line 37**)
  - `$masterEndMs = $rawCue->end_ms + $offsetMs;` (**line 38**)
  - Raw cue start + offset is the **entire** combination: there is no other timing input.
  - Written to the bulk array at **lines 52-53** (`'master_start_ms' => $masterStartMs`, `'master_end_ms' => $masterEndMs`).
- **Invalid-timing guard (41-45)**: skips cues where `$masterStartMs < 0 || $masterEndMs <= $masterStartMs` — `Log::warning` + `continue` (silent *drop*, not a throw).
- Bulk insert (68), refetch ordered by `line_number` (71-74), `temp_raw_cue_id` attach (77-81), filtering out lines whose cue_number is not in the map (81).

### Missing-offset behavior
- `TrackBuilder` itself **never queries `timingOffsets`** — the offset arrives as the typed `int $offsetMs` argument. All missing-offset handling is upstream:
  - **Throw path**: `ApplicationLayerService.php:65-67` (no row / wrong master / no master).
  - **Silent-wrong-time path**: `TimingOffsetAnalyzer::calculateOffset` returns `0` with only a `Log::warning` when no common alignment points exist (TimingOffsetAnalyzer.php:144-147) — the row is still written (updateOrCreate at 55-58), so a subsequent build would produce lines at **raw+0**, i.e. off-master by the whole cross-language drift, with no error. Also note `calculateOffset` can average as few as 1 sample (the `OFFSET_SAMPLE_POINTS = 5` break at 139-141 only early-exits; there is no minimum-count guard before averaging at 151-153).
  - **Second silent-drop path**: `createSentences` (96-134) skips any line without an alignment at 110-115 (warning only) — a built track can silently have fewer lines than cues.
  - `writeSentenceStructures` (142-174): delete-and-reinsert of `sentence_structures` per sentence; empty word-sequence is skipped (157-159).

---

## 5. Grep `app/` for `timingOffsets` / `TimingOffset` — every usage site

### App code (production consumers)
| File | Line | Usage |
|---|---|---|
| `app/Models/SubtitleFileTimingOffset.php` | 9 | `class SubtitleFileTimingOffset extends Model` (table implied `subtitle_file_timing_offsets`; `$guarded = []` at 13; `subtitleFile()` 18-21; `timingMaster()` 26-29). |
| `app/Models/SubtitleFile.php` | 42-45 | `timingOffsets(): HasMany` relation (hasMany `SubtitleFileTimingOffset`). |
| `app/Services/Pipeline/ApplicationLayerService.php` | 61-63 | **Read** — the offset lookup gated by `effectiveTimingMaster()` id; null-then-throw at 65-67. |
| `app/Livewire/Pipeline/Steps/Step4Analysis.php` | 94 | **Read for display** — `$file->offset = $file->timingOffsets()->whereHas('timingMaster', fn($q) => $q->whereKey($effectiveMasterId))->first()?->offset_ms;` rendered by `step-4-analysis.blade.php:88` (`{{ $file->offset ?? 'N/A' }}`). Same `whereKey` pattern as the service guard. |
| `app/Livewire/Pipeline/Steps/Step5ApplicationLayer.php` | 25 | Comment documenting the scoping rule. |
| `app/Livewire/Pipeline/Steps/Step5ApplicationLayer.php` | 64 | **Read (existence filter)** — the Step-5 pickable timing-file list: `$this->episode->subtitleFiles()->whereHas('timingOffsets')->get()`. A file with NO row is not even selectable. |
| `app/Services/Pipeline/AnalysisService.php` | 9, 21 | Imports/injects `TimingOffsetAnalyzer` (the **writer** driver). |
| `app/Services/Pipeline/L2TruthService.php` | 13 | Comment only ("populated by TimingOffsetAnalyzer"). |
| `app/Services/Core/CueAligner.php` | 48 | Comment only (references `TimingOffsetAnalyzer::populateMasterEvents`). |
| `app/Services/Core/TimingOffsetAnalyzer.php` | 11 | Class definition (the **only writer** of rows). |
| `app/Services/Core/TimingOffsetAnalyzer.php` | 33 | Warning when a file has no alignments (analysis skipped). |
| `app/Services/Core/TimingOffsetAnalyzer.php` | 55-58 | **Write** — `$file->timingOffsets()->updateOrCreate(['timing_master_id' => $l2Master->id], ['offset_ms' => $calculatedOffset])`. Ref file → 0 (line 44); non-ref → `(event.rel + baseline) - rawStart` (line 136). |
| `app/Services/Core/TimingOffsetAnalyzer.php` | 145 | Warning when no common alignment points → returns 0 (147). |

### Out-of-app consumers worth knowing for the fix (read-only context)
- `resources/views/livewire/pipeline/steps/step-4-analysis.blade.php:88` — renders `$file->offset` (set in Step4Analysis.php:94).
- `resources/views/livewire/pipeline/steps/step-5-application-layer.blade.php:21-27` — select over `$analyzedFiles` with `(filename) (lang)` options, **no reference-file marker** (RED contract 3 in the honesty test).
- `resources/views/livewire/player/player-viewer.blade.php:70` — UI text only (`t′ = t·time_factor + offset_ms`), no DB reads.
- Tests: `tests/Feature/Pipeline/RealRunExportTimebaseTest.php:160` (reads a row), `tests/Feature/Pipeline/TimingMasterNameIndependenceTest.php:146` (creates a row), `tests/Feature/Pipeline/RealRunNonReferenceTimingFileHonestyTest.php:34,39,46,254-272` (documents the missing-row RED state).
- `tests/Feature/Pipeline/Step4ReferenceLanguageTest.php` exists (per your section 6 note: skipped, not app code).

### Consumers of the underlying data that do NOT touch `timingOffsets`
- `app/Livewire/Pipeline/PipelineManager.php:104-107` — step derivation via `effectiveTimingMaster()` + `timingEvents()->count()` (indirect only).
- `app/Services/Pipeline/ExportService.php`, `app/Services/Player/PlayerTimelineService.php`, `app/Livewire/Player/PlayerViewer.php:565,567`, `app/Services/SubtitlePresetService.php:74-81,197-206` — all read `master_start_ms` on `episode_lines` (the offset's downstream product), never the offset rows.

---

## 6. Step4ReferenceLanguageTest — skipped per instructions
`tests/Feature/Pipeline/Step4ReferenceLanguageTest.php` exists but was not read (explicitly not needed).

---

## 7. Cross-cutting summary for the fix design

- **The guard that throws**: `ApplicationLayerService.php:65-67` — `$offsetMs === null` after the `timingOffsets()->whereHas('timingMaster', ...)` read at 61-63.
- **Why it throws for the non-reference file today**: `AnalysisService` only runs offset analysis on alignments against the analysis-language truth (AnalysisService.php:83, 88-93); a fa file fed the EN truth yields zero alignments → offset analysis skipped → **no `subtitle_file_timing_offsets` row** → Step-5's `whereHas('timingOffsets')` list (Step5ApplicationLayer.php:64) also hides the file → dead end, confirmed by `RealRunNonReferenceTimingFileHonestyTest.php:254-272`.
- **If a row DOES exist** (e.g. created by a fix that computes the cross-language offset via the `global_dialogue_index` join): `BuildPlayableTrack` succeeds and `TrackBuilder` lines land at `rawStart + offset = masterEvent.rel + baseline_ms` — exactly the export/player master timebase (per-line equality asserted in the test at lines 300-306).
- **The `global_dialogue_index` join is the shared key** among export (ExportService.php:72, 83, 125-129), player (PlayerTimelineService.php:97-101, 313), and gap logic (PlayerTimelineService.php:210-216, ExportService.php:209). `TimingOffsetAnalyzer::calculateOffset` is currently the **only** cross-surface piece that joins by `canonical_dialogue_id` instead (TimingOffsetAnalyzer.php:47, 121) — the seam a cross-language offset fix must change.
- **`master_start_ms` is assigned in exactly one place**: `TrackBuilder.php:37` (and `master_end_ms` at 38), i.e. `rawCue->start_ms + offsetMs`. Every downstream time consumer — player timeline (PlayerTimelineService.php:119-120, 152-153), calibration (PlayerViewer.php:565-567), presets (SubtitlePresetService.php:80-81, 203-206), export baseline reasoning (ExportService.php:164-169 with `baseline_ms`) — is downstream of that one assignment.
- **Silent-wrong-time hazard to keep in mind**: `TimingOffsetAnalyzer.php:144-147` returns `0` (with only a warning) when no common points are found but a row is still written; and `TrackBuilder.php:41-45` silently drops invalid-after-offset cues. Neither path throws.
