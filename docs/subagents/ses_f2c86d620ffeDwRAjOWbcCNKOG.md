# Subagent report `ses_f2c86d620ffeDwRAjOWbcCNKOG`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c87561cffe1GLbA5Wcyn8SBC`
- title: Map Step-4 offset analyzer seam (@explore subagent)
- started: 2026-09-24T12:52:08Z
- messages: 11
- tokens in/out/reasoning: 174258/12482/21

---

I have everything needed. Here is the exhaustive technical report.

---

# STEP-4 SEAM Report: Offset Computation Pipeline

## 1. `app/Services/Pipeline/AnalysisService.php` (120 lines) — the orchestrator

### Entry point
- **`analyzeEpisode(Episode $episode, CanonicalTimingMaster $l2Master, string $l1Language = 'en'): void`** — lines 28-76. The only production caller is `Step4Analysis.php:77` (`$analysisService->analyzeEpisode($this->episode, $l2Master, $this->l1Language)`), where `$l2Master` is the episode's **effective** master (`Step4Analysis.php:65` → `Episode::effectiveTimingMaster()`, `Episode.php:80-86` — `'Primary'` preferred, else lowest id).

### How the timing master gets populated (the L2/reference branch)
1. **Line 30** — `$files = $episode->subtitleFiles()->get();` (all uploaded files).
2. **Line 33** — `$canonicalDialogues = $episode->canonicalDialogues()->where('language', $l1Language)->get();` — **this is the EN (analysis-language) L1 truth**, filtered by `$l1Language` only (`'en'` default).
3. **Lines 35-37** — throws if that truth is empty.
4. **Lines 44-61** — the master is populated **only when `$l2Master->timingEvents()->count() == 0`** (line 44):
   - **Lines 51-54** — reference pick: `$files->where('language', $l1Language)->sortBy('id')->first()` (deterministic, §5/Goal 25).
   - **Line 56** — `$this->processFile($referenceFile, $canonicalDialogues, $l2Master, true);` — **`$isReferenceFile = true`** is what triggers master population.
   - **Lines 58-60** — throws if no file of that language exists.
5. **Lines 63-68** — loop over the remaining files with **`$isReferenceFile = false`** (line 67), skipping the reference (lines 64-66).
6. **Lines 39, 70-75** — everything is in one `DB::beginTransaction()`/`commit()` (rollback + log on exception).

### Where the fa (non-reference) file's alignment pass happens — and what it is fed
- **Line 83** — `$alignments = $this->aligner->alignFile($file, $canonicalDialogues);` inside `processFile` (lines 78-119).
- **Critical defect for the fa file**: `$canonicalDialogues` (line 33) is the **EN truth only**. Every file — regardless of its own language — is aligned against the EN truth's hash queue. A Persian/fa file's cues hash to Persian core tokens, cannot match EN `word_sequence_hash` entries, and therefore yield **zero alignments** (this exact mechanism is documented in the RED test `RealRunNonReferenceTimingFileHonestyTest.php:31-34` — "The fa file's alignment pass is fed the EN truth").

### Offset analysis invocation and the skip condition
- **Line 88** — `if ($alignments->isEmpty() && ! $isReferenceFile)` → logs `"File {id} had no alignments, skipping Offset analysis."` (line 89).
- **Line 90** — `elseif (! $alignments->isEmpty() || $isReferenceFile)` → **line 92**: `$this->offsetAnalyzer->analyzeFileOffset($file, $l2Master, $alignments, $isReferenceFile);`
- **Net effect on the fa file**: empty EN-truth alignments + non-reference ⇒ offset analysis **skipped ⇒ no `timingOffsets` row** ⇒ later `ApplicationLayerService::BuildPlayableTrack` throws `"آفست زمانی ... محاسبه نشده"` (`ApplicationLayerService.php:65-67`), and the file is absent from Step-5's pickable list (`Step5ApplicationLayer.php:64` — `whereHas('timingOffsets')`).

### Gap analysis (per-language, orthogonal)
- **Lines 95-118** — if the file's language matches the truth language (line 104) it is gap-analyzed against that truth; otherwise it is re-aligned against **its own language's truth** (lines 107-113) purely for gap coverage — **but this own-language realignment is used only for `GapAnalyzer`, never for the offset analysis** (the offset branch at lines 88-93 already ran with the EN-truth alignments).

---

## 2. `app/Services/Core/TimingOffsetAnalyzer.php` (155 lines) — the offset engine

### Entry method
- **`analyzeFileOffset(SubtitleFile $file, CanonicalTimingMaster $l2Master, Collection $alignments, bool $isReferenceFile = false): void`** — lines 26-31.

### Flow
1. **Lines 32-36** — guard: `$alignments->isEmpty()` → log + `return` (no persistence).
2. **Line 39** — `$alignments->loadMissing('rawSubtitleCue');`.
3. **Reference branch (lines 41-44)** — calls `populateMasterEvents($l2Master, $alignments)`; `$calculatedOffset = 0`.
4. **Non-reference branch (lines 45-52)**:
   - **Line 47 — the match-key construction**: `$masterEvents = $l2Master->timingEvents()->get()->keyBy('canonical_dialogue_id');` — **the dictionary is keyed by `canonical_dialogue_id`, the EN-truth dialogue's primary key** (because the master was built from the reference file's alignments). There is **no `global_dialogue_index` anywhere in this file**.
   - **Lines 48-50** — throws if the master has no events (`"ابتدا یک فایل مرجع را آنالیز کنید"`).
   - **Line 51** — `$calculatedOffset = $this->calculateOffset($alignments, $masterEvents, (int) $l2Master->baseline_ms);`
5. **Persistence (lines 54-58)** — the service **writes the row itself** (it does not return data):
   ```php
   $file->timingOffsets()->updateOrCreate(
       ['timing_master_id' => $l2Master->id],
       ['offset_ms' => $calculatedOffset]
   );
   ```
   → table `subtitle_file_timing_offsets`, columns `(subtitle_file_id, timing_master_id, offset_ms)`; UNIQUE `(subtitle_file_id, timing_master_id)`.

### `populateMasterEvents` (lines 65-108) — builds the L2 truth
- **Line 68** — `$l2Master->timingEvents()->delete();` (idempotent rebuild).
- **Line 73** — `$firstStartMs = $alignments->sortBy('rawSubtitleCue.start_ms')->first()?->rawSubtitleCue?->start_ms ?? 0;`
- **Line 77** — `$l2Master->forceFill(['baseline_ms' => $firstStartMs])->save();` (Goal 24: persists the absolute anchor).
- **Lines 79-102** — per alignment: `start_ms_relative = rawCue->start_ms - firstStartMs` (line 86), `duration_ms = end - start` (line 87), skip `durationMs <= 0 || startMsRelative < 0` (line 90). Insert rows carry **`'canonical_dialogue_id' => $alignment->canonical_dialogue_id`** (line 96) — i.e., an **EN dialogue id**.
- **Lines 104-107** — `CanonicalTimingEvent::insert($eventsToInsert);` (bulk).

### `calculateOffset` (lines 114-154) — matching logic (the hinge)
- **Lines 119-142** — loop over `$alignments`:
  - **Line 120** — `$rawCue = $alignment->rawSubtitleCue;`
  - **Line 121 — the exact 'get' by key**: `$masterEvent = $masterEvents->get($alignment->canonical_dialogue_id);` — an **exact key lookup on `canonical_dialogue_id`**. The key source is `CueAlignment.canonical_dialogue_id` (the alignment row's FK). A fa-file alignment pointing at a **fa dialogue id** will never hit a master event keyed by the **en dialogue id** — even when the two dialogues share the same `global_dialogue_index`.
  - **Line 126** — `if ($rawCue && $masterEvent)` — both sides required.
  - **Line 136 — the Goal-25 formula**: `$offsets[] = ($masterEvent->start_ms_relative + $baselineMs) - $rawCue->start_ms;` (maps THIS file's raw start onto the master/video timebase).
  - **Lines 139-141** — stop after `self::OFFSET_SAMPLE_POINTS = 5` samples (const at **line 14**).
- **Default/zero return path — lines 144-148**: `if (empty($offsets))` → log `'Could not find any common alignment points to calculate offset.'` → **`return 0;`** (line 147). This is the silent-failure path the fa file currently falls into — except the fa file never even reaches `calculateOffset` because `analyzeFileOffset`'s caller skips it entirely (`AnalysisService.php:88-89`).
- **Lines 150-153** — `$averageOffset = array_sum($offsets) / count($offsets); return (int) round($averageOffset);`

---

## 3. `CueAligner.php` and `TrackBuilder.php`

### `CueAligner::alignFile` (`app/Services/Core/CueAligner.php:31-98`)
- **Line 33** — `$file->cueAlignments()->delete();` (idempotent).
- **Lines 35-37** — raw cues filtered `whereIn('determined_type', ['dialogue', 'caption_hi'])`.
- **Lines 55-58** — builds a **per-`word_sequence_hash` QUEUE** of dialogue ids from `$canonicalDialogues->sortBy('id')` (Goal 33: repeated cue text → distinct dialogues, one-per-cue consumption via `array_shift`).
- **Lines 67-91** — per cue: hash raw text via `generateV2HashFromRawText` (lines 68-71), `$matchId = array_shift($l1Queue[$rawCueHash])` (line 79), and insert alignment arrays with `match_type => 'word_sequence_exact'` (lines 83-89); bulk `CueAlignment::insert` (line 94); returns the rows (line 97).
- Hash (lines 103-156) mirrors `CanonicalBuilder`: strip_tags → tokenize → `langService->sanitize` → filter punc/sound → `normalizeToCore` + `mb_strtolower` (line 142, V2-FIX-6) → **`hash('sha256', implode(' ', $wordSequenceForHash))` (line 155)**. Same-language `word_sequence_hash` is the only match signal; there is no index-based matching.

### `TrackBuilder` (`app/Services/Core/TrackBuilder.php`)
- **`createEpisodeLines(Episode $episode, SubtitleFile $timingFile, Collection $rawCues, int $offsetMs): Collection`** — lines 25-82.
- **Line 28** — deletes prior lines with the same `based_on_file_id`.
- **Lines 37-38 — the exact master_start_ms assignment site**:
  ```php
  $masterStartMs = $rawCue->start_ms + $offsetMs;   // line 37
  $masterEndMs = $rawCue->end_ms + $offsetMs;       // line 38
  ```
- **Lines 41-45** — skip cues where `masterStartMs < 0 || masterEndMs <= masterStartMs`.
- **Lines 48-56** — bulk rows: `episode_id`, `based_on_file_id`, `line_number => rawCue->cue_number`, `master_start_ms`, `master_end_ms`.
- **Line 60** — maps `cue_number → raw_cue_id` (temp bridge); **lines 71-81** — re-reads created lines, attaches `$line->temp_raw_cue_id`.
- Inputs consumed: the **already-aligned** raw cues (caller passes `$alignments->pluck('rawSubtitleCue')`, `ApplicationLayerService.php:76`) and the **offset** read from `timingOffsets` (`ApplicationLayerService.php:61-63`, whereHas effective master) — cast `(int)` at line 77.
- **`createSentences(Collection $episodeLines, Collection $alignments): void`** — lines 96-134: `$alignmentMap = $alignments->pluck('canonical_dialogue_id', 'raw_cue_id')` (line 99), per-line lookup (line 108), inserts `sentences` rows (lines 118-124), then `writeSentenceStructures` (lines 142-174) writes one `sentence_structures` row per word.

### `CueAligner` summary
Pure matcher: maps raw cues → canonical dialogues via the shared `word_sequence_hash` within a **single language's** truth set; also owns the V2 hash pipeline. No timing logic.

---

## 4. Models (all `protected $guarded = []`; no explicit `$table`, no `$fillable`, no casts)

### `app/Models/CanonicalDialogue.php`
- `$guarded = []` (line 16). Table `canonical_dialogues`.
- Relations (exact bodies):
  - `episode(): BelongsTo` → `belongsTo(Episode::class)` (lines 20-23).
  - `wordSequence(): HasMany` → `hasMany(DialogueWordSequence::class, 'canonical_dialogue_id')->orderBy('order_in_sequence')` (lines 25-30).
  - `punctuationSequence(): HasMany` → `hasMany(DialoguePunctuationSequence::class)->orderBy('order_in_sequence')` (lines 32-36).
  - `soundSequence(): HasMany` → `hasMany(DialogueSoundSequence::class)->orderBy('order_in_sequence')` (lines 38-42).
  - `alignments(): HasMany` → `hasMany(CueAlignment::class)` (lines 44-47).
  - `sentences(): HasMany` → `hasMany(Sentence::class)` (lines 49-52).
  - **`timingEvent(): HasOne` → `hasOne(CanonicalTimingEvent::class)` (lines 54-57)** — note it's the inverse of `CanonicalTimingEvent::canonicalDialogue`.
  - `annotations(): HasMany` → `hasMany(DialogueUnitAnnotation::class)` (lines 59-62).
- Lines 71-231: `reconstructFullText()` + helpers (text reconstruction, not a relation).

### `app/Models/CanonicalTimingMaster.php`
- `$guarded = []` (line 15). Table `canonical_timing_masters`.
- `episode(): BelongsTo` → `belongsTo(Episode::class)` (lines 20-23).
- **`timingEvents(): HasMany` → `hasMany(CanonicalTimingEvent::class, 'timing_master_id')` (lines 28-31)** — the FK name is given explicitly. The master's local key is the default `id`.

### `app/Models/CanonicalTimingEvent.php`
- `$guarded = []` (line 13). Table `canonical_timing_events`.
- `timingMaster(): BelongsTo` → `belongsTo(CanonicalTimingMaster::class, 'timing_master_id')` (lines 18-21) — explicit FK again.
- **`canonicalDialogue(): BelongsTo` → `belongsTo(CanonicalDialogue::class)` (lines 26-29)** — default FK `canonical_dialogue_id`. This is the relation through which the export reaches `global_dialogue_index`.

### `app/Models/SubtitleFileTimingOffset.php`
- `$guarded = []` (line 13). Table `subtitle_file_timing_offsets`.
- `subtitleFile(): BelongsTo` → `belongsTo(SubtitleFile::class)` (lines 18-21) — default FK `subtitle_file_id`.
- `timingMaster(): BelongsTo` → `belongsTo(CanonicalTimingMaster::class, 'timing_master_id')` (lines 26-29) — explicit FK.

### `app/Models/CueAlignment.php`
- `$guarded = []` (line 13). Table `cue_alignments`.
- `rawSubtitleCue(): BelongsTo` → `belongsTo(RawSubtitleCue::class, 'raw_cue_id')` (lines 18-21) — explicit FK on the final model.
- `canonicalDialogue(): BelongsTo` → `belongsTo(CanonicalDialogue::class)` (lines 26-29) — default FK `canonical_dialogue_id`.

### Related models that matter to the seam
- `SubtitleFile.php` — `timingOffsets(): HasMany` → `hasMany(SubtitleFileTimingOffset::class)` (lines 42-45); `cueAlignments(): HasManyThrough` → raw cues → CueAlignment with explicit keys `subtitle_file_id` / `raw_cue_id` (lines 56-66); `rawSubtitleCues()` (lines 22-25).
- `Episode.php` — `subtitleFiles()`, `canonicalDialogues()`, `canonicalTimingMasters()` (lines 48-67); `effectiveTimingMaster()` (lines 80-86).

---

## 5. Schema (from `database/migrations/2025_10_31_140723_llp_tables.php` + baseline migration)

### `canonical_dialogues` (lines 157-171)
| column | type |
|---|---|
| id | `$table->id()` |
| episode_id | foreignId → `episodes`, cascade |
| language | `string(10)` |
| global_dialogue_index | `string(255)` **`utf8mb4_bin`** collation, indexed (line 162) |
| dialogue_type | enum `['dialogue','singing','sound_event']` default `dialogue` (line 165) |
| word_sequence_hash | `string(64)` indexed (line 167) |
| timestamps | |

**UNIQUE (`episode_id`, `language`, `global_dialogue_index`) named `cd_ep_lang_idx_uniq`** (line 170). This is the constraint that makes `global_dialogue_index` the *shared cross-language positional key*: for each language there is at most one dialogue per index per episode.

### `canonical_timing_masters` (lines 229-235)
| column | type |
|---|---|
| id | `$table->id()` |
| episode_id | foreignId → `episodes`, cascade |
| name | `string` default `'Primary'` (line 232) |
| baseline_ms | added later: `unsignedInteger` default `0` after `name` — `2026_09_22_000001_add_baseline_ms_to_canonical_timing_masters_table.php:17` |
| timestamps | |

**UNIQUE (`episode_id`, `name`)** (line 234).

### `canonical_timing_events` (lines 237-246)
| column | type |
|---|---|
| id | `$table->id()` |
| timing_master_id | foreignId → `canonical_timing_masters`, cascade |
| canonical_dialogue_id | foreignId → `canonical_dialogues`, cascade |
| start_ms_relative | `unsignedBigInteger` |
| duration_ms | `unsignedBigInteger` |
| timestamps | |

**UNIQUE (`timing_master_id`, `canonical_dialogue_id`) named `cte_master_dialogue_uniq`** (line 244); index on `canonical_dialogue_id` (line 245). This UNIQUE is the one the Goal-33 duplicate-dialogue crash was about (`CueAligner.php:43-54` comment).

### `subtitle_file_timing_offsets` (lines 271-278)
| column | type |
|---|---|
| id | `$table->id()` |
| subtitle_file_id | foreignId → `subtitle_files`, cascade |
| timing_master_id | foreignId → `canonical_timing_masters`, cascade |
| offset_ms | `integer` (signed — offsets may be negative) |
| timestamps | |

**UNIQUE (`subtitle_file_id`, `timing_master_id`) named `sfto_file_master_uniq`** (line 277). No language column; the offset is per file + per master.

### Supporting tables
- `subtitle_files` (lines 55-72): `episode_id`, `language string(10)`, `type`, `format`, `original_filename`, `content longText`, `file_hash string(64)`; UNIQUE (`episode_id`, `file_hash`) line 71.
- `raw_subtitle_cues` (lines 106-116): `subtitle_file_id`, `cue_number unsignedInteger nullable`, `start_ms unsignedBigInteger`, `end_ms unsignedBigInteger`, `text_content`, `determined_type enum[dialogue,caption_hi,meta,unknown]`; index (`subtitle_file_id`, `start_ms`) line 115.
- `cue_alignments` (lines 251-258): `raw_cue_id`, `canonical_dialogue_id`, `match_type enum[word_sequence_exact,word_sequence_normalized,manual]`; **UNIQUE (`raw_cue_id`, `canonical_dialogue_id`) `ca_raw_cue_dialogue_uniq`** line 257.
- `episode_lines` (lines 283-291): `episode_id`, `based_on_file_id` → `subtitle_files` cascade, `line_number integer`, `master_start_ms unsignedBigInteger`, `master_end_ms unsignedBigInteger` (stored already-offset, absolute).

---

## 6. All `global_dialogue_index` join/write sites in `app/`

The key finding for the fix: **no code in `app/` currently joins `canonical_dialogues` to timing events by `global_dialogue_index` inside the offset path.** The join exists only in the downstream consumers and truth writers:

- **`app/Services/Pipeline/ExportService.php`** — the canonical join the fix is expected to mirror:
  - line 50: eager-loads `canonicalDialogue:id,global_dialogue_index,episode_id` on timing events;
  - lines 63-72 and 74-83: per-language truth maps `->keyBy('global_dialogue_index')`;
  - line 102: `$eventIndexes = $events->pluck('canonicalDialogue.global_dialogue_index');`
  - line 125: `$globalIndex = $event->canonicalDialogue->global_dialogue_index;`
  - lines 128-129: `$dialogueA = $langAMap->get($globalIndex); $dialogueB = $langBMap->get($globalIndex);` — the en↔fa pair is resolved **by index, not by id**.
- **`app/Services/Player/PlayerTimelineService.php`**:
  - lines 97-101: `$dialoguesByLangIndex` = dialogues `groupBy('language')` then `keyBy(fn ($d) => (string) $d->global_dialogue_index)`;
  - line 313: `$match = $bDialogues->get((string) $dialogue->global_dialogue_index);` — cross-language B-slot resolution by index.
  - lines 210-216 / 220-221: gap checks via `global_dialogue_index` pluck on sentence dialogues.
- **`app/Services/Core/GapAnalyzer.php`** — line 57 sorts by index; line 83 writes `start_global_dialogue_index` from `$dialogue->global_dialogue_index` (gaps are index-keyed, cross-language by design).
- **`app/Services/Core/CanonicalBuilder.php`** — line 335: `'global_dialogue_index' => $globalDialogueIndex` (truth writer; this is where each language's dialogue gets its positional index).
- **NOT present in**: `TimingOffsetAnalyzer.php`, `CueAligner.php`, `TrackBuilder.php`, `AnalysisService.php`, `CanonicalTimingMaster.php`, `CanonicalTimingEvent.php` — none reference `global_dialogue_index`.

The RED contract already written for this seam is `tests/Feature/Pipeline/RealRunNonReferenceTimingFileHonestyTest.php`:
- Lines 28-57: documents the current failure chain (`AnalysisService.php:51-56` reference build, `:83` EN-truth fa alignment, `:88-89` skip; `ApplicationLayerService.php:61-67` throw; `Step5ApplicationLayer.php:64` pick list) and the **required fix contract**: "Step 4 must record a `timingOffsets` row for the fa file (its 749 own-language alignments against the 714-event master, **joined by the `global_dialogue_index` the export and player already use**)".
- Lines 211-220: `masterStartByGlobalIndex()` — the master event per `global_dialogue_index` (the join the test asserts against); lines 285-307: every fa track line must land at the master's re-anchored start per index; lines 393-434: the reference (en) track remains byte-identical.

---

## Synthesis: where the fix must hinge

1. **The fa alignment pass is fed the wrong truth.** `AnalysisService.php:33` loads only the `$l1Language` truth; `processFile` (line 83) aligns *every* file against it. The honest per-language realignment already exists in the codebase for gaps (`AnalysisService.php:107-113`, `CueAligner::alignFile` with the file's own-language dialogues) but is **not** wired into the offset branch.
2. **The offset match key is id-based, single-language.** `TimingOffsetAnalyzer.php:47` keys master events by `canonical_dialogue_id` (EN ids); line 121 does an exact `->get()` on the alignment's `canonical_dialogue_id`. Even after a correct fa own-language alignment pass, fa dialogue ids would **not** match EN ids — the join must be resolved through `global_dialogue_index` (via `canonicalDialogue->global_dialogue_index`, exactly as `ExportService.php:125-129` and `PlayerTimelineService.php:313` already do), and `fast forward`—the persistence site is `TimingOffsetAnalyzer.php:54-58` (`updateOrCreate` on `subtitle_file_timing_offsets`, columns `timing_master_id` + `offset_ms`).
3. **The skip condition is the gate.** `AnalysisService.php:88-89` skips offset analysis whenever a non-reference file's (EN-truth) alignments are empty — which is precisely the fa file's guaranteed state. The fix must feed own-language alignments into `analyzeFileOffset` and/or remove the empty-alignment skip (`TimingOffsetAnalyzer.php:32-36` has its own empty guard that would return 0 instead of skipping).
4. **`TrackBuilder.php:37` is the consumer contract:** `master_start_ms = rawCue.start_ms + offset_ms`; the stored offset must therefore satisfy `offset = (event.start_ms_relative + baseline_ms) − rawCue.start_ms` per shared `global_dialogue_index` — the Goal-25 formula already at `TimingOffsetAnalyzer.php:136`, currently unreachable for fa because of points 1-2.
