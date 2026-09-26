# Subagent report `ses_f2c86af72fferA0i4oUEZRk5QM`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c87561cffe1GLbA5Wcyn8SBC`
- title: Map Step-5 UI and model seam (@explore subagent)
- started: 2026-09-24T12:52:18Z
- messages: 10
- tokens in/out/reasoning: 21062/8446/0

---

All exploration complete. Here is the structured technical report.

---

# STEP-5 UI Seam + Models/Relations — Technical Report

## Path correction (important)

The audit's cited paths are wrong. Verified layout:

- The Step-5 component is **`/home/me/Documents/projects/language-learning-player/app/Livewire/Pipeline/Steps/Step5ApplicationLayer.php`** — NOT `app/Services/Pipeline/Step5ApplicationLayer.php` (that file does not exist; `app/Services/Pipeline/` contains only `AnalysisService.php`, `ApplicationLayerService.php`, `ExportService.php`, `IngestionService.php`, `L1TruthService.php`, `L2TruthService.php`).
- The blade is **`/home/me/Documents/projects/language-learning-player/resources/views/livewire/pipeline/steps/step-5-application-layer.blade.php`** (70 lines) — NOT `.../pipeline/step-5-application-layer.blade.php`.

---

## 1. `app/Livewire/Pipeline/Steps/Step5ApplicationLayer.php` (71 lines)

**Class declaration:** `Step5ApplicationLayer extends Component` (line 14). Uses `WithFileBrowser`, `WithPipelineNavigation`, `WithStatusManagement` (lines 16–18).

**Properties:**
- `public Episode $episode;` — line 20
- `public $selectedTimingFileId;` — line 22 (untyped)
- `protected $guarded`-style state lives in traits: `WithStatusManagement` adds `public bool $isLoading = false` (`#[Locked]`), `public ?string $successMessage`, `public ?string $errorMessage` (trait lines 17–20).

**The method that builds the pickable list — `render()`, lines 62–70:**

```php
62:     public function render()
63:     {
64:         $analyzedFiles = $this->episode->subtitleFiles()->whereHas('timingOffsets')->get();
65:
66:         return view('livewire.pipeline.steps.step-5-application-layer', [
67:             'analyzedFiles' => $analyzedFiles,
68:             'tracks' => $this->playableTracks,
69:         ]);
70:     }
```

The pickable list is exactly `$episode->subtitleFiles()->whereHas('timingOffsets')` at **line 64** — confirmed (audit's "about line 64" is exact).

**Other constraints on the list:**
- Episode scoping only via `$this->episode->subtitleFiles()` (line 64). **No reference-file filtering anywhere** — the reference file is *not* determined in this component.
- The only other constraint is a form-validation rule, `rules()` lines 27–35: `Rule::exists('subtitle_files', 'id')->where('episode_id', $this->episode->id)` (line 32) — same-episode guard, not a list filter. Comment at lines 24–26 explicitly notes the scope "lives in rules() (attributes need constant expressions)."
- `whereHas('timingOffsets')` is the *only* "analyzed" filter; a file is pickable iff it has ≥1 `subtitle_file_timing_offsets` row.

**What each pickable item exposes to the view:** full eager `SubtitleFile` models (`->get()`, no column select) — so `id`, `original_filename`, `language`, etc. are all available. Timing-offsets *presence* is the `whereHas` gate; per-file offset values are not loaded for the select.

**Other methods:** `mount(Episode $episode)` lines 37–40; `buildTrack(ApplicationLayerService $appLayerService)` lines 42–60 (validates, `findOrFail` on selected id at line 46, calls `$appLayerService->BuildPlayableTrack(...)` at line 49, then `completeStep()` at line 58 on success). The success message (line 53) interpolates `original_filename`. **No computed property or query derives the reference file.**

---

## 2. `resources/views/livewire/pipeline/steps/step-5-application-layer.blade.php` (70 lines — read end to end)

**Reference vs non-reference display:** There is **no distinction whatsoever**. The select lists all `$analyzedFiles` identically:

```blade
20:                     <label for="timing-file" class="block text-sm font-medium text-gray-700">فایل مبنای زمان‌بندی (آنالیز شده)</label>
21:                     <select wire:model="selectedTimingFileId" id="timing-file" class="mt-1 block w-full rounded-md border-gray-300 py-2 pl-3 pr-10 text-base focus:border-indigo-500 focus:outline-none focus:ring-indigo-500 sm:text-sm" @if($analyzedFiles->isEmpty()) disabled @endif>
22:                         <option value="">
23:                         @foreach ($analyzedFiles as $file)
24:                             {{-- TODO: This should probably be $file->original_filename --}}
25:                             <option value="{{ $file->id }}">{{ $file->original_filename }} ({{ $file->language }})</option>
26:                         @endforeach
27:                     </select>
```

**Existing markers/badges/pills in this file — only one pill, and it's in the *tracks* list (not the file select):**
- Tracks list (lines 58–68): each `<li>` renders a green language pill: `<span class="text-xs font-semibold bg-green-200 text-green-700 px-2 py-1 rounded-full">{{ $file->language }}</span>` at **line 63** (house pill style: `text-xs font-semibold ... rounded-full`).
- The select options (line 25) are plain `<option>` text `"(filename) (lang)"` — **no marker**.

**Where a marker could be added:** inside the option text at **line 25** (e.g. appending ` (مرجع)` — note the failing test at §4 requires the literal string `مرجع` in the rendered HTML; an `<option>` cannot contain styled badges, so a text marker in the option label is the minimal house-style fit). The blade also lets options be disabled/annotated: line 21 shows the `@if($analyzedFiles->isEmpty()) disabled @endif` pattern for empty state.

**Translation/label helpers:** **None.** No `__()`/`@lang()`/`trans()` calls anywhere in the file; all strings are hardcoded Persian (fa) literals (e.g. lines 5, 8–9, 20, 30, 44, 46, 54, 56, 66). Confirmed repo-wide: there is **no `lang/` directory** (glob for `lang/**` returned nothing), so there are no language files for these rows.

---

## 3. `app/Models/SubtitleFile.php` (67 lines)

- **timingOffsets relation — lines 42–45:**
  ```php
  42:     public function timingOffsets(): HasMany
  43:     {
  44:         return $this->hasMany(SubtitleFileTimingOffset::class);
  45:     }
  ```
  (HasMany to `SubtitleFileTimingOffset`; imported at line 8.)
- **language column:** `$table->string('language', 10)` in migration `database/migrations/2025_10_31_140723_llp_tables.php:58`. Other columns: `episode_id` (57), `type` string(50) default `'unknown'` (59), `format` nullable (60), `original_filename` (61), `content` longText (64), `file_hash` string(64) nullable (67), `size_in_bytes` nullable (68), timestamps (69), unique `['episode_id','file_hash']` (71).
- **Reference-file marker columns:** **None.** No `is_reference`, no `is_master`, nothing — repo-wide grep for `is_reference` returns **zero matches**.
- **fillable/guarded:** `protected $guarded = [];` (line 15) — mass-assignment is unguarded; no `$fillable`, no `$casts`.
- **Scopes:** **None.**
- Other relations: `episode()` BelongsTo (17–20), `rawSubtitleCues()` (22–25), `subtitleHeaders()` (27–30), `subtitleStyles()` (32–35), `gaps()` HasMany to `SubtitleFileGap` (37–40), `binaryContent()` HasOne (47–50), `cueAlignments()` HasManyThrough → `CueAlignment` via `RawSubtitleCue` (56–66, V2-FIX-2).

---

## 4. Where 'reference' is determined / flagged (all sites)

**The reference file is determined in exactly one place — and not in any UI code:**

- **`app/Services/Pipeline/AnalysisService.php:51–56`** — the *only* real determination (§5 rule: "first L1-language file becomes the reference for L2 timing"): when the master has no timing events (`$l2Master->timingEvents()->count() == 0`, line 44), it picks `$files->where('language', $l1Language)->sortBy('id')->first()` (lines 51–54) and processes it as reference (`processFile(..., true)` line 56). Deterministic-by-id comment at lines 46–50.
- `AnalysisService.php:64` — skips re-processing the reference file in the main loop.
- `AnalysisService.php:78–93` — `processFile(..., $isReferenceFile)`; reference gets offset analysis even with zero alignments (line 90); logs ref flag at line 80.
- **`app/Services/Core/TimingOffsetAnalyzer.php`** — lines 18 (docblock), **44** (reference offset = 0), **63**, **111**, 125–135 (non-reference offset math vs the L2 Master); **line 49** has a Persian `مرجع` string in an exception: `"L2 Master (ID: ...) خالی است. ابتدا یک فایل مرجع را آنالیز کنید (مرحله ۴)."`
- `app/Services/Pipeline/AnalysisService.php:59` — Persian `مرجع` exception: `"هیچ فایل مرجع مناسبی (با زبان '{$l1Language}') ..."`.
- `app/Services/Pipeline/ExportService.php:38, 47–50, 163` — "reference file"/"reference dialogue" comments (L2 events stored relative to the reference file's first cue).
- `app/Livewire/Pipeline/Steps/Step4Analysis.php:37, 41` — comments only; `availableL1Languages()` (lines 43–57) determines the L1 candidates the reference will be drawn from (`subtitleFiles()` ordered by id, line 51–56). Step-4 also passes `$this->l1Language` to `AnalysisService` (line 77).
- `app/Services/Core/CueAligner.php:43` — comment only.
- `app/Livewire/Player/PlayerViewer.php:686, 721, 777, 1345` — "reference-language" = the L1/lang_a track concept (player-side, different meaning).
- `app/Models/Sentence.php:50` — comment only.

**UI views:** **no view flags a reference file.** `grep` for `reference|مرجع|مبنای` across `resources/views/` found only the "basis" labels: step-5 blade lines **8** (`"مبنای زمان‌بندی"`) and **20** (`"فایل مبنای زمان‌بندی"`), step-6-export.blade.php:19 (`"مبنای زمان‌بندی (L2)"`), step-4-analysis.blade.php:24 (`"مبنای L1 Truth"`), step-2-l1-truth.blade.php:9. **The string `مرجع` appears in no blade and no non-exception app code.**

**The test contract (RED today):** `tests/Feature/Pipeline/RealRunNonReferenceTimingFileHonestyTest.php:358–387` — `step_5_select_marks_the_reference_file()` asserts (a) `'en.srt'` is among pickable options (line 371) and (b) the literal `'مرجع'` appears in the Step-5 rendered HTML (lines 380–386), with the docblock at lines 39–42 stating the list is `whereHas('timingOffsets')` and the blade "renders plain options '(filename) (lang)' with NO reference marker."

---

## 5. Livewire component backing the step-5 blade

`App\Livewire\Pipeline\Steps\Step5ApplicationLayer` (see §1). File-list computation:
- The **pickable** list: `render()` line 64 (`whereHas('timingOffsets')`), passed as `$analyzedFiles` (line 67).
- The **tracks** list: `$tracks` (line 68) comes from the `WithFileBrowser` trait — `app/Livewire/Pipeline/Traits/WithFileBrowser.php:34–43`:
  ```php
  34:     #[Computed]
  35:     public function playableTracks(): Collection
  36:     {
  37:         return $this->episode->episodeLines()
  38:                     ->select('based_on_file_id')
  39:                     ->distinct()
  40:                     ->with('basedOnSubtitleFile:id,original_filename,language') // Eager load
  41:                     ->get()
  42:                     ->pluck('basedOnSubtitleFile');
  43:     }
  ```
  (Only `id, original_filename, language` are selected for track rows — note the blade comment at line 60: "$file is actually a SubtitleFile model plucked from EpisodeLine".)
- The trait also exposes `availableFiles()` (lines 21–29, all files ordered by language/filename) — *not* used by Step-5's render.

---

## 6. Migrations — `is_reference` / reference column

**None exists.** Repo-wide grep for `is_reference` → zero matches; no migration adds any reference flag to `subtitle_files`. The table schema is `database/migrations/2025_10_31_140723_llp_tables.php:55–72` (listed in §3) — columns are `id, episode_id, language, type, format, original_filename, content, file_hash, size_in_bytes, timestamps` plus `unique(['episode_id','file_hash'])`. The only other `subtitle_files`-touching migration is `2026_09_22_000002_create_correlation_exceptions_table.php` (references the table by FK only).

---

## Key implications for a minimal house-style marker

1. **No data flag exists** — the reference file is identified only *dynamically* (§5 analysis rule: first `language == l1Language` file by ascending id, only while the master is empty; `AnalysisService.php:51–56`). A view-side marker at Step-5 would currently have to re-derive "reference" (e.g. compare against the master's populated timing source / first L1-language file), since there is no persisted column and Step-5's `render()` loads only `whereHas('timingOffsets')`.
2. **The select's `option` text at blade line 25** is the only seam inside the timing-file chooser; a text marker (e.g. `{{ $file->original_filename }} ({{ $file->language }}) — مرجع`) satisfies the RED test (`'مرجع'` must appear, test lines 380–386). The existing house-style pill pattern (`text-xs font-semibold ... rounded-full`, blade line 63) exists only in the tracks <ul>, not the select.
3. **Localization:** no lang files/helpers are used for these rows — all strings are inline Persian literals, so a marker string should be inline Persian too (consistent with `مرجع` already used in exceptions at `AnalysisService.php:59` and `TimingOffsetAnalyzer.php:49`).
